"""Конфигурация Python-сервиса из переменных окружения."""
import os
from functools import lru_cache


class Settings:
    database_url: str = os.getenv(
        "DATABASE_URL", "postgresql+psycopg://agatha:secret@db:5432/agatha"
    )
    telegram_bot_token: str = os.getenv("TELEGRAM_BOT_TOKEN", "")
    internal_api_token: str = os.getenv("INTERNAL_API_TOKEN", "change-me-internal")

    # GigaChat (Сбер): credentials — base64 client_id:client_secret
    gigachat_credentials: str = os.getenv("GIGACHAT_CREDENTIALS", "")
    gigachat_scope: str = os.getenv("GIGACHAT_SCOPE", "GIGACHAT_API_PERS")
    gigachat_model: str = os.getenv("GIGACHAT_MODEL", "GigaChat")
    # GigaPlatform AI Studio (api.giga.chat) — новый адрес GigaChat API с 26.11.2026
    gigachat_base_url: str = os.getenv("GIGACHAT_BASE_URL", "https://api.giga.chat/api/v1")
    gigachat_auth_url: str = os.getenv("GIGACHAT_AUTH_URL", "https://api.giga.chat/api/v1/oauth")
    # Self-signed сертификаты Сбера: по умолчанию проверка выключена
    gigachat_verify_ssl: bool = os.getenv("GIGACHAT_VERIFY_SSL", "false").lower() in (
        "1", "true", "yes",
    )

    agatha_tz: str = os.getenv("AGATHA_TZ", "Europe/Moscow")
    miniapp_url: str = os.getenv("MINIAPP_URL", "/miniapp/")
    daily_card_default_hour: int = int(os.getenv("DAILY_CARD_DEFAULT_HOUR", "9"))
    story_interval_days: int = int(os.getenv("STORY_INTERVAL_DAYS", "3"))
    explanation_price_stars: int = int(os.getenv("EXPLANATION_PRICE_STARS", "25"))

    # Путь к картинкам карт внутри контейнера (для FSInputFile)
    cards_storage_path: str = os.getenv("CARDS_STORAGE_PATH", "/srv/storage/cards")
    app_url: str = os.getenv("APP_URL", "http://localhost:8080")


@lru_cache
def settings() -> Settings:
    return Settings()
