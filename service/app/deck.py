"""Детерминированная колода: sha256(seed-строки) -> порядок и перевёрнутость.

Спецификация:
- расклад: seed = "telegram_id:дата:purpose:вопрос (нормализованный)" ->
  тот же вопрос в тот же день — те же карты; другой вопрос — другой расклад;
- purpose = "reading3" / "reading5" / "daily" -> расклады на 3 и 5 карт считаются
  от разных колод и всегда различаются;
- карта дня: seed = "telegram_id:дата:daily" (вопрос не участвует) -> одна карта
  в день, первая из колоды.
"""
import hashlib
import random
from datetime import date, datetime
from typing import List, Tuple
from zoneinfo import ZoneInfo

from .config import settings

PURPOSE_READING3 = "reading3"
PURPOSE_READING5 = "reading5"
PURPOSE_DAILY = "daily"

DECK_SIZE = 78


def today() -> date:
    """Текущая дата в часовом поясе проекта (день «до дня»)."""
    tz = ZoneInfo(settings().agatha_tz)
    return datetime.now(tz).date()


def purpose_for_type(reading_type: int) -> str:
    return PURPOSE_READING5 if reading_type == 5 else PURPOSE_READING3


def normalize_question(question: str) -> str:
    """Нормализация вопроса для хэша: нижний регистр, свёрнутые пробелы."""
    return " ".join(question.lower().split())


def deck_for_raw(raw: str) -> List[Tuple[int, bool]]:
    """Перемешанная колода из seed-строки. Каждый элемент: (card 1..78, is_reversed)."""
    digest = hashlib.sha256(raw.encode("utf-8")).digest()
    rng = random.Random(int.from_bytes(digest[:8], "big"))

    deck = list(range(1, DECK_SIZE + 1))
    rng.shuffle(deck)

    rotations = [rng.random() < 0.5 for _ in range(DECK_SIZE)]

    return list(zip(deck, rotations))


def deck_for(telegram_id: int, day: date, purpose: str) -> List[Tuple[int, bool]]:
    raw = f"{telegram_id}:{day.isoformat()}:{purpose}"
    return deck_for_raw(raw)


def reading_spread(
    telegram_id: int,
    day: date,
    reading_type: int,
    question: str = "",
) -> Tuple[str, List[Tuple[int, bool]]]:
    """Расклад на 3 или 5 карт. Возвращает (hash, [(card_number, reversed), ...])."""
    purpose = purpose_for_type(reading_type)
    raw = f"{telegram_id}:{day.isoformat()}:{purpose}:{normalize_question(question)}"
    spread = deck_for_raw(raw)[:reading_type]

    card_hash = hashlib.sha256(raw.encode("utf-8")).hexdigest()

    return card_hash, spread


def card_of_day(telegram_id: int, day: date) -> Tuple[str, int, bool]:
    """Карта дня: (hash, card_number, reversed)."""
    deck = deck_for(telegram_id, day, PURPOSE_DAILY)
    raw = f"{telegram_id}:{day.isoformat()}:{PURPOSE_DAILY}".encode("utf-8")
    card_hash = hashlib.sha256(raw).hexdigest()

    card_number, is_reversed = deck[0]
    return card_hash, card_number, is_reversed
