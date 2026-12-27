"""Internal API Python-сервиса (только для Laravel, защищено X-Internal-Token)."""
import logging
from contextlib import asynccontextmanager
from typing import Annotated, List

from fastapi import Depends, FastAPI, Header, HTTPException
from pydantic import BaseModel, Field

from . import deck
from .ai import AIUnavailableError, explain_spread
from .config import settings
from .db import BotSetting, Card, get_session
from .telegram_api import InvoiceError, create_invoice_link

logger = logging.getLogger(__name__)


@asynccontextmanager
async def lifespan(app: FastAPI):
    logging.basicConfig(level=logging.INFO)
    yield


app = FastAPI(title="Agatha internal service", lifespan=lifespan)


def require_token(
    x_internal_token: Annotated[str | None, Header(alias="X-Internal-Token")] = None,
    authorization: Annotated[str | None, Header()] = None,
):
    """Laravel Http::withToken() присылает Bearer, заголовок-дубль для удобства отладки."""
    token = settings().internal_api_token
    supplied = None
    if authorization and authorization.lower().startswith("bearer "):
        supplied = authorization[7:]
    elif x_internal_token:
        supplied = x_internal_token

    if not token or supplied != token:
        raise HTTPException(status_code=401, detail="invalid internal token")


class ReadingRequest(BaseModel):
    telegram_id: int
    type: int = Field(ge=3, le=5)
    question: str = ""


class CardOfDayRequest(BaseModel):
    telegram_id: int


class ExplanationCard(BaseModel):
    position: int
    name_ru: str
    name_en: str = ""
    reversed: bool = False
    meaning_short: str
    keywords: str = ""


class ExplanationRequest(BaseModel):
    question: str = ""
    cards: List[ExplanationCard]


class InvoiceRequest(BaseModel):
    telegram_id: int
    price_stars: int = Field(ge=1)
    payload: str


def _card_payload(card: Card, position: int, is_reversed: bool) -> dict:
    return {
        "position": position,
        "number": card.number,
        "slug": card.slug,
        "name_ru": card.name_ru,
        "name_en": card.name_en,
        "arcana": card.arcana,
        "reversed": is_reversed,
        "meaning_short": card.reversed_short if is_reversed else card.upright_short,
        "daily_message": card.daily_message,
        "image_path": card.image_path,
    }


def _load_cards_by_numbers(session, numbers: list[int]) -> dict[int, Card]:
    cards = session.query(Card).filter(Card.number.in_(numbers)).all()
    return {card.number: card for card in cards}


@app.get("/health")
def health():
    return {"ok": True}


@app.post("/internal/reading", dependencies=[Depends(require_token)])
def reading(body: ReadingRequest):
    """Детерминированный расклад: seed = пользователь + день + тип + вопрос."""
    day = deck.today()
    spread_hash, spread = deck.reading_spread(body.telegram_id, day, body.type, body.question)

    session = get_session()()
    try:
        cards_map = _load_cards_by_numbers(session, [n for n, _ in spread])
        cards = [
            _card_payload(cards_map[number], index + 1, is_reversed)
            for index, (number, is_reversed) in enumerate(spread)
            if number in cards_map
        ]
    finally:
        session.close()

    if len(cards) != body.type:
        raise HTTPException(status_code=502, detail="cards table incomplete")

    return {"date": day.isoformat(), "hash": spread_hash, "type": body.type, "cards": cards}


@app.post("/internal/card-of-day", dependencies=[Depends(require_token)])
def card_of_day(body: CardOfDayRequest):
    day = deck.today()
    spread_hash, card_number, is_reversed = deck.card_of_day(body.telegram_id, day)

    session = get_session()()
    try:
        cards_map = _load_cards_by_numbers(session, [card_number])
        card = cards_map.get(card_number)
        if card is None:
            raise HTTPException(status_code=502, detail="cards table incomplete")
        payload = _card_payload(card, 0, is_reversed)
    finally:
        session.close()

    return {"date": day.isoformat(), "hash": spread_hash, "card": payload}


@app.post("/internal/explanation", dependencies=[Depends(require_token)])
def explanation(body: ExplanationRequest):
    """Платное ИИ-толкование (GigaChat). Бросает 502 при недоступности ИИ.

    Системный промпт берётся из bot_settings.system_prompt (админка);
    пусто/NULL — встроенный SYSTEM_PROMPT.
    """
    if not body.cards:
        raise HTTPException(status_code=422, detail="cards required")

    session = get_session()()
    try:
        bot_settings = session.query(BotSetting).first()
        system_prompt = bot_settings.system_prompt if bot_settings else None
    finally:
        session.close()

    try:
        text = explain_spread(
            body.question,
            [card.model_dump() for card in body.cards],
            system_prompt=system_prompt,
        )
    except AIUnavailableError as e:
        logger.error("AI error: %s", e)
        raise HTTPException(status_code=502, detail=str(e)) from e
    except Exception as e:
        # Любая другая ошибка (сеть, SSL, модель) — с понятным текстом наверх
        logger.exception("AI generation failed")
        raise HTTPException(status_code=502, detail=f"AI generation failed: {e}") from e

    return {"explanation": text}


@app.post("/internal/invoice-link", dependencies=[Depends(require_token)])
async def invoice_link(body: InvoiceRequest):
    try:
        url = await create_invoice_link(body.telegram_id, body.price_stars, body.payload)
    except InvoiceError as e:
        logger.error("Invoice error: %s", e)
        raise HTTPException(status_code=502, detail=str(e))

    return {"invoice_url": url}
