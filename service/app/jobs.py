"""Планировщик: карта дня по часам пользователей, периодические истории карт."""
import asyncio
import logging
import os
import random
from datetime import datetime, timezone
from typing import Optional
from zoneinfo import ZoneInfo

from sqlalchemy import func, insert
from sqlalchemy.dialects.postgresql import insert as pg_insert

from .config import settings
from .db import BotSetting, Card, DailyCard, StoryLog, TelegramUser, get_session
from .deck import card_of_day, today

logger = logging.getLogger(__name__)


def now_tz() -> datetime:
    return datetime.now(ZoneInfo(settings().agatha_tz))


def utc_now_naive() -> datetime:
    """Наивное время UTC — формат timestamps Laravel (колонки в БД без зоны)."""
    return datetime.now(timezone.utc).replace(tzinfo=None)


def ensure_user(session, telegram_id: int, first_name: Optional[str] = None, username: Optional[str] = None) -> TelegramUser:
    user = session.query(TelegramUser).filter_by(telegram_id=telegram_id).first()
    if user is None:
        user = TelegramUser(
            telegram_id=telegram_id,
            first_name=first_name,
            username=username,
            daily_card_hour=settings().daily_card_default_hour,
            last_active_at=now_tz(),
        )
        session.add(user)
        session.commit()
    elif (first_name and first_name != user.first_name) or (username and username != user.username):
        user.first_name = first_name or user.first_name
        user.username = username or user.username
    if user.last_active_at is None or (utc_now_naive() - user.last_active_at).total_seconds() > 300:
        user.last_active_at = utc_now_naive()
        session.commit()
    return user


def card_photo_source(card: Card) -> Optional[str]:
    """Путь к картинке в контейнере (монт storage) — None, если файла нет."""
    if not card.image_path:
        return None
    path = os.path.join(settings().cards_storage_path, os.path.basename(card.image_path))
    return path if os.path.exists(path) else None


def daily_caption(card: Card, is_reversed: bool) -> str:
    session = get_session()()
    try:
        bot_settings = session.query(BotSetting).first()
        greeting = (bot_settings.daily_greeting if bot_settings else None) or "Ваша карта на сегодня:"
    finally:
        session.close()

    orientation = "\n(перевёрнутая)" if is_reversed else ""
    return (
        f"🌙 <i>{greeting}</i>\n\n"
        f"<b>{card.name_ru}</b>{orientation}\n\n"
        f"{card.daily_message}"
    )


async def send_daily_card(bot, telegram_id: int) -> bool:
    """Отправляет карту дня (фиксирует в daily_cards при первой отправке).

    Повторный запрос в тот же день присылает ту же карту ещё раз — это бесплатно.
    False — пользователь не найден или карта отсутствует в БД.
    """
    day = today()
    spread_hash, card_number, is_reversed = card_of_day(telegram_id, day)

    session = get_session()()
    try:
        user = session.query(TelegramUser).filter_by(telegram_id=telegram_id).first()
        if user is None:
            return False

        # идемпотентность: одна карта дня на пользователя в день
        already = (
            session.query(DailyCard)
            .filter_by(telegram_user_id=user.id, date=day)
            .first()
        )

        if already is not None:
            # Карта уже фиксировалась — просто отправляем её повторно
            card = session.query(Card).filter_by(id=already.card_id).first()
            if card is None:
                return False
            caption = f"🌙 <i>Ваша карта на сегодня:</i>\n\n<b>{card.name_ru}</b>\n\n{already.message_snapshot or card.daily_message}"
        else:
            card = session.query(Card).filter_by(number=card_number).first()
            if card is None:
                logger.error("Карта #%d не найдена в БД", card_number)
                return False

            caption = daily_caption(card, is_reversed)

            # На случай гонки с миниаппом (там тоже пишется daily_cards)
            stmt = (
                pg_insert(DailyCard)
                .values(
                    telegram_user_id=user.id,
                    card_id=card.id,
                    date=day,
                    message_snapshot=card.daily_message,
                )
                .on_conflict_do_nothing(index_elements=["telegram_user_id", "date"])
            )
            session.execute(stmt)
            session.commit()
    finally:
        session.close()

    photo = card_photo_source(card)
    try:
        if photo:
            from aiogram.types import FSInputFile

            await bot.send_photo(telegram_id, FSInputFile(photo), caption=caption)
        else:
            await bot.send_message(telegram_id, caption)
    except Exception as e:
        logger.warning("Не удалось отправить фото карты %s: %s", card.slug, e)
        await bot.send_message(telegram_id, caption)

    return True


async def send_story(bot, telegram_id: int, card: Card) -> None:
    caption = f"📖 <b>История карты: {card.name_ru}</b>\n\n{card.story}"
    photo = card_photo_source(card)
    try:
        if photo:
            from aiogram.types import FSInputFile

            await bot.send_photo(telegram_id, FSInputFile(photo), caption=caption)
        else:
            await bot.send_message(telegram_id, caption)
    except Exception as e:
        logger.warning("История не доставлена пользователю %s: %s", telegram_id, e)


async def _run_daily_cards(bot) -> None:
    """Раздаёт карты дня тем, у кого сейчас назначенный час и кто ещё не получил."""
    now = now_tz()
    if now.minute > 5:  # обрабатываем только первую минуту часа
        return

    hour = now.hour
    day = today()

    session = get_session()()
    try:
        rows = (
            session.query(TelegramUser.telegram_id)
            .filter(
                TelegramUser.daily_card_enabled.is_(True),
                TelegramUser.daily_card_hour == hour,
            )
            .all()
        )
        telegram_ids = [r[0] for r in rows]

        already = (
            session.query(DailyCard.telegram_user_id)
            .filter(DailyCard.date == day)
            .all()
        )
        sent_user_ids = {r[0] for r in already}

        users = session.query(TelegramUser).filter(
            TelegramUser.telegram_id.in_(telegram_ids)
        ).all()
        pending = [u for u in users if u.id not in sent_user_ids]
    finally:
        session.close()

    for user in pending:
        try:
            await send_daily_card(bot, user.telegram_id)
        except Exception as e:
            logger.warning("Карта дня не отправлена %s: %s", user.telegram_id, e)
        await asyncio.sleep(0.05)


async def _run_stories(bot) -> None:
    """Раз в story_interval_days рассылает историю случайной карты всем желающим."""
    session = get_session()()
    try:
        bot_settings = session.query(BotSetting).first()
        interval = bot_settings.story_interval_days if bot_settings else settings().story_interval_days
        enabled = bot_settings.stories_enabled if bot_settings else True

        if not enabled:
            return

        last = session.query(StoryLog.sent_at).order_by(StoryLog.sent_at.desc()).first()
        if last is not None:
            # sent_at хранится как наивное UTC (формат timestamps Laravel)
            days_passed = (utc_now_naive() - last[0]).total_seconds() / 86400
            if days_passed < interval:
                return

        users = (
            session.query(TelegramUser.telegram_id)
            .filter(TelegramUser.stories_enabled.is_(True))
            .all()
        )
        telegram_ids = [r[0] for r in users]

        card = (
            session.query(Card)
            .filter(Card.is_active.is_(True))
            .order_by(func.random())
            .first()
        )
    finally:
        session.close()

    if card is None or not telegram_ids:
        return

    logger.info("Рассылка истории карты %s (%d пользователям)", card.slug, len(telegram_ids))

    for telegram_id in telegram_ids:
        await send_story(bot, telegram_id, card)
        await asyncio.sleep(0.06)  # ~16 сообщений/сек, лимит Telegram ~30/сек

        session = get_session()()
        try:
            user = session.query(TelegramUser).filter_by(telegram_id=telegram_id).first()
            if user is not None:
                session.execute(
                    insert(StoryLog).values(telegram_user_id=user.id, card_id=card.id, sent_at=utc_now_naive())
                )
                session.commit()
        finally:
            session.close()


async def scheduler_loop(bot) -> None:
    """Вечный цикл: каждую минуту проверяет карты дня и периодические истории."""
    logger.info("Планировщик запущен (tz=%s)", settings().agatha_tz)
    while True:
        try:
            await _run_daily_cards(bot)
        except Exception:
            logger.exception("Ошибка в задаче карты дня")
        try:
            await _run_stories(bot)
        except Exception:
            logger.exception("Ошибка в задаче историй")
        await asyncio.sleep(60)
