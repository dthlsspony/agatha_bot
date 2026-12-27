"""GigaChat-клиент для платных «объяснений» расклада."""
import logging
from typing import Optional

from .config import settings
from .prompts import build_explanation_prompt

logger = logging.getLogger(__name__)

_client = None


class AIUnavailableError(RuntimeError):
    """GigaChat не настроен или недоступен."""


def _get_client():
    global _client
    if _client is not None:
        return _client

    credentials = settings().gigachat_credentials
    if not credentials:
        raise AIUnavailableError(
            "GIGACHAT_CREDENTIALS не задан — объяснения недоступны"
        )

    # Ленивый импорт: пакет нужен только когда объяснения реально используются
    from gigachat import GigaChat

    _client = GigaChat(
        credentials=credentials,
        scope=settings().gigachat_scope,
        verify_ssl_certs=settings().gigachat_verify_ssl,
        model=settings().gigachat_model,
        # GigaPlatform AI Studio (api.giga.chat) — новый адрес API с 26.11.2026
        base_url=settings().gigachat_base_url,
        auth_url=settings().gigachat_auth_url,
    )
    return _client


def explain_spread(question: str, cards: list[dict], system_prompt: Optional[str] = None) -> str:
    """Толкование расклада с акцентом на вопрос. Бросает AIUnavailableError при сбое.

    system_prompt: промпт из настроек бота (админка); None/пусто — встроенный.
    """
    system, user = build_explanation_prompt(question, cards, system_prompt)

    client = _get_client()

    payload = {
        "messages": [
            {"role": "system", "content": system},
            {"role": "user", "content": user},
        ],
        "temperature": 0.8,
        "max_tokens": 1200,
    }

    logger.info("Запрос объяснения в GigaChat: %d карт", len(cards))
    response = client.chat(payload)
    text = (response.choices[0].message.content or "").strip() if response.choices else ""

    if not text:
        raise AIUnavailableError("GigaChat вернул пустой ответ")

    return text
