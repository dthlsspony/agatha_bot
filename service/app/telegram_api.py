"""Прямые вызовы Telegram Bot API (для ссылок на инвойс Stars)."""
import logging
from typing import Optional

import httpx

from .config import settings

logger = logging.getLogger(__name__)

API_BASE = "https://api.telegram.org"


class InvoiceError(RuntimeError):
    pass


async def create_invoice_link(
    telegram_id: int,
    price_stars: int,
    payload: str,
    title: str = "Объяснение расклада",
    description: str = "Матушка Агата растолкует ваш расклад с акцентом на вопрос",
) -> str:
    """Создаёт инвойс Telegram Stars (currency XTR) и возвращает ссылку."""
    token = settings().telegram_bot_token
    if not token:
        raise InvoiceError("TELEGRAM_BOT_TOKEN не задан")

    async with httpx.AsyncClient(timeout=30) as client:
        response = await client.post(
            f"{API_BASE}/bot{token}/createInvoiceLink",
            json={
                "title": title,
                "description": description,
                "payload": payload,
                "currency": "XTR",
                "prices": [{"label": "Объяснение расклада", "amount": price_stars}],
            },
        )
        data = response.json()

    if not data.get("ok"):
        logger.error("createInvoiceLink failed: %s", data)
        raise InvoiceError(f"createInvoiceLink failed: {data.get('description', 'unknown')}")

    link: Optional[str] = data.get("result")
    if not link:
        raise InvoiceError("createInvoiceLink вернул пустой результат")

    return link
