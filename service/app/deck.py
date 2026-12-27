"""Детерминированная колода: sha256(telegram_id:дата:purpose) -> порядок и перевёрнутость.

Спецификация:
- хэш берётся по дню (без времени) -> один пользователь в один день получает
  стабильную колоду для одного и того же purpose;
- purpose = "reading3" / "reading5" / "daily" -> расклады на 3 и 5 карт считаются
  от разных колод и всегда различаются, даже при одинаковом вопросе;
- карта дня = первая карта колоды "daily".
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


def seed_for(telegram_id: int, day: date, purpose: str) -> int:
    raw = f"{telegram_id}:{day.isoformat()}:{purpose}".encode("utf-8")
    digest = hashlib.sha256(raw).digest()
    return int.from_bytes(digest[:8], "big")


def deck_for(telegram_id: int, day: date, purpose: str) -> List[Tuple[int, bool]]:
    """Возвращает (порядок, перевёрнутость) для первых N карт.

    Каждый элемент: (card_number 1..78, is_reversed).
    """
    rng = random.Random(seed_for(telegram_id, day, purpose))

    deck = list(range(1, DECK_SIZE + 1))
    rng.shuffle(deck)

    rotations = [rng.random() < 0.5 for _ in range(DECK_SIZE)]

    return list(zip(deck, rotations))


def reading_spread(telegram_id: int, day: date, reading_type: int) -> Tuple[str, List[Tuple[int, bool]]]:
    """Расклад на 3 или 5 карт. Возвращает (hash, [(card_number, reversed), ...])."""
    purpose = purpose_for_type(reading_type)
    spread = deck_for(telegram_id, day, purpose)[:reading_type]

    raw = f"{telegram_id}:{day.isoformat()}:{purpose}".encode("utf-8")
    card_hash = hashlib.sha256(raw).hexdigest()

    return card_hash, spread


def card_of_day(telegram_id: int, day: date) -> Tuple[str, int, bool]:
    """Карта дня: (hash, card_number, reversed)."""
    deck = deck_for(telegram_id, day, PURPOSE_DAILY)
    raw = f"{telegram_id}:{day.isoformat()}:{PURPOSE_DAILY}".encode("utf-8")
    card_hash = hashlib.sha256(raw).hexdigest()

    card_number, is_reversed = deck[0]
    return card_hash, card_number, is_reversed
