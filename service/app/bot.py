"""Telegram-бот «Матушка Агата» (aiogram 3): меню, карта дня, настройки, Stars-платежи.

Запуск: python -m app.bot  (long polling + планировщик в фоне)
"""
import asyncio
import logging
from datetime import datetime
from zoneinfo import ZoneInfo

from aiogram import Bot, Dispatcher, F, Router
from aiogram.client.default import DefaultBotProperties
from aiogram.enums import ParseMode
from aiogram.filters import Command, CommandStart
from aiogram.types import (
    CallbackQuery,
    KeyboardButton,
    Message,
    PreCheckoutQuery,
    ReplyKeyboardMarkup,
    WebAppInfo,
)

from .config import settings
from .db import Payment, TelegramUser, get_session
from .jobs import ensure_user, now_tz, scheduler_loop, send_daily_card

logger = logging.getLogger(__name__)

router = Router()

WELCOME = (
    "✨ <b>Здравствуйте! Я Матушка Агата.</b>\n\n"
    "Карты расскажут о вашем дне, откроют скрытое в вопросах "
    "и подскажут верную дорогу.\n\n"
    "🔮 <b>Расклад</b> — три или пять карт на ваш вопрос "
    "(с платным объяснением от меня)\n"
    "☀️ <b>Карта дня</b> — посыл на утро, пришлю сама в назначенный час\n"
    "📖 <b>Истории карт</b> — время от времени буду делиться историями\n\n"
    "Карты не решают за вас — они лишь подсвечивают путь. 🕯"
)

SETTINGS_TEXT = (
    "⚙️ <b>Настройки</b>\n\n"
    "Карта дня: <b>{daily}</b> (в {hour:02d}:00)\n"
    "Истории карт: <b>{stories}</b>\n\n"
    "Переключайте кнопками ниже."
)

BUTTON_CARD = "☀️ Карта дня"
BUTTON_SPREAD = "🔮 Расклад"
BUTTON_SETTINGS = "⚙️ Настройки"


def main_keyboard(miniapp_url: str) -> ReplyKeyboardMarkup:
    rows = [[KeyboardButton(text=BUTTON_CARD)]]
    if miniapp_url.startswith("https://"):
        rows.append([KeyboardButton(text=BUTTON_SPREAD, web_app=WebAppInfo(url=miniapp_url))])
    rows.append([KeyboardButton(text=BUTTON_SETTINGS)])
    return ReplyKeyboardMarkup(keyboard=rows, resize_keyboard=True)


def settings_keyboard() -> ReplyKeyboardMarkup:
    return ReplyKeyboardMarkup(
        keyboard=[[BUTTON_CARD, BUTTON_SETTINGS]],
        resize_keyboard=True,
    )


def _current_user(message: Message) -> TelegramUser:
    session = get_session()()
    try:
        return ensure_user(session, message.from_user.id, message.from_user.first_name, message.from_user.username)
    finally:
        session.close()


@router.message(CommandStart())
async def cmd_start(message: Message) -> None:
    _current_user(message)
    await message.answer(WELCOME, reply_markup=main_keyboard(settings().miniapp_url))


@router.message(Command("help"))
async def cmd_help(message: Message) -> None:
    await message.answer(
        "Команды:\n"
        "/start — приветствие и меню\n"
        "/card — карта дня прямо сейчас\n"
        "/settings — настройки рассылок\n"
        "/myid — ваш Telegram ID",
        reply_markup=main_keyboard(settings().miniapp_url),
    )


@router.message(Command("card"))
async def cmd_card(message: Message) -> None:
    user = _current_user(message)
    bot = message.bot
    sent = await send_daily_card(bot, user.telegram_id)
    if not sent:
        await message.answer(
            "☀️ Ваша карта дня уже отправлена сегодня. Завтра колода будет новой!",
            reply_markup=main_keyboard(settings().miniapp_url),
        )


@router.message(Command("myid"))
async def cmd_myid(message: Message) -> None:
    await message.answer(f"Ваш Telegram ID: <code>{message.from_user.id}</code>")


@router.message(Command("settings"))
async def cmd_settings(message: Message) -> None:
    await _show_settings(message)


async def _show_settings(message: Message) -> None:
    session = get_session()()
    try:
        user = session.query(TelegramUser).filter_by(telegram_id=message.from_user.id).first()
    finally:
        session.close()

    if user is None:
        user = _current_user(message)

    text = SETTINGS_TEXT.format(
        daily="включена ✅" if user.daily_card_enabled else "выключена ❌",
        hour=user.daily_card_hour,
        stories="включены ✅" if user.stories_enabled else "выключены ❌",
    )
    await message.answer(
        text,
        reply_markup=_settings_inline_keyboard(user.daily_card_enabled, user.stories_enabled),
    )


def _settings_inline_keyboard(daily_on: bool, stories_on: bool):
    from aiogram.types import InlineKeyboardButton, InlineKeyboardMarkup

    return InlineKeyboardMarkup(
        inline_keyboard=[
            [
                InlineKeyboardButton(
                    text="☀️ Карта дня: " + ("выкл ❌" if daily_on else "вкл ✅"),
                    callback_data="toggle_daily",
                ),
            ],
            [
                InlineKeyboardButton(
                    text="📖 Истории: " + ("выкл ❌" if stories_on else "вкл ✅"),
                    callback_data="toggle_stories",
                ),
            ],
        ]
    )


@router.callback_query(F.data.in_({"toggle_daily", "toggle_stories"}))
async def toggle_setting(callback: CallbackQuery) -> None:
    session = get_session()()
    try:
        user = ensure_user(session, callback.from_user.id, callback.from_user.first_name, callback.from_user.username)
        user = session.merge(user)
        if callback.data == "toggle_daily":
            user.daily_card_enabled = not user.daily_card_enabled
        else:
            user.stories_enabled = not user.stories_enabled
        session.commit()
        daily_on, stories_on = user.daily_card_enabled, user.stories_enabled
    finally:
        session.close()

    await callback.message.edit_reply_markup(
        reply_markup=_settings_inline_keyboard(daily_on, stories_on)
    )
    await callback.answer("Готово")


@router.message(F.text == BUTTON_CARD)
async def btn_card(message: Message) -> None:
    await cmd_card(message)


@router.message(F.text == BUTTON_SETTINGS)
async def btn_settings(message: Message) -> None:
    await _show_settings(message)


# ==== Telegram Stars (XTR) ====

@router.pre_checkout_query()
async def pre_checkout(query: PreCheckoutQuery, bot: Bot) -> None:
    # Пропускаем все инвойсы: деньги придут, баланс начислится в successful_payment
    await bot.answer_pre_checkout_query(query.id, ok=True)


@router.message(F.successful_payment)
async def on_successful_payment(message: Message) -> None:
    sp = message.successful_payment
    logger.info("Оплата %s ★ от %s (payload=%s)", sp.total_amount, message.from_user.id, sp.invoice_payload)

    session = get_session()()
    try:
        user = ensure_user(session, message.from_user.id, message.from_user.first_name, message.from_user.username)
        user = session.merge(user)

        payment = session.query(Payment).filter_by(invoice_payload=sp.invoice_payload).first()
        if payment is None:
            # Платёж создан вне Laravel (напрямую через бота) — фиксируем и его
            payment = Payment(
                telegram_user_id=user.id,
                provider="telegram_stars",
                invoice_payload=sp.invoice_payload,
                amount=sp.total_amount,
                status=Payment.STATUS_PENDING,
            )
            session.add(payment)

        if payment.status == Payment.STATUS_PENDING:
            payment.status = Payment.STATUS_PAID
            payment.paid_at = now_tz()
            payment.telegram_payment_charge_id = sp.telegram_payment_charge_id
            user.explanations_balance = (user.explanations_balance or 0) + 1
            session.commit()
            session.refresh(user)
    finally:
        session.close()

    await message.answer(
        "✨ <b>Оплата получена!</b>\n\n"
        "Объяснение уже в миниаппе — откройте ваш расклад, "
        "и я растолкую его с акцентом на ваш вопрос. 🔮"
    )


async def main() -> None:
    logging.basicConfig(level=logging.INFO, format="%(asctime)s %(name)s %(levelname)s %(message)s")

    cfg = settings()
    if not cfg.telegram_bot_token:
        logger.error("TELEGRAM_BOT_TOKEN не задан — бот спит. Добавьте токен в .env и перезапустите: docker compose restart python-bot")
        await asyncio.Event().wait()  # не крутим рестарты контейнера
        return

    bot = Bot(token=cfg.telegram_bot_token, default=DefaultBotProperties(parse_mode=ParseMode.HTML))
    dp = Dispatcher()
    dp.include_router(router)

    asyncio.create_task(scheduler_loop(bot))

    logger.info("Бот запущен (long polling)")
    await dp.start_polling(bot)


if __name__ == "__main__":
    asyncio.run(main())
