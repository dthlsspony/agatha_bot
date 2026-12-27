"""SQLAlchemy-модели, зеркалящие миграции Laravel (общая БД Postgres).

Схему ведёт Laravel — здесь только те поля, что нужны Python-сервису.
"""
from datetime import datetime
from typing import Optional

from sqlalchemy import BigInteger, Boolean, Date, DateTime, ForeignKey, Integer, SmallInteger, String, Text, create_engine
from sqlalchemy.orm import DeclarativeBase, Mapped, mapped_column, sessionmaker

from .config import settings


class Base(DeclarativeBase):
    pass


class TelegramUser(Base):
    __tablename__ = "telegram_users"

    id: Mapped[int] = mapped_column(BigInteger, primary_key=True)
    telegram_id: Mapped[int] = mapped_column(BigInteger, unique=True)
    username: Mapped[Optional[str]] = mapped_column(String, nullable=True)
    first_name: Mapped[Optional[str]] = mapped_column(String, nullable=True)
    daily_card_enabled: Mapped[bool] = mapped_column(Boolean, default=True)
    daily_card_hour: Mapped[int] = mapped_column(SmallInteger, default=9)
    stories_enabled: Mapped[bool] = mapped_column(Boolean, default=True)
    explanations_balance: Mapped[int] = mapped_column(Integer, default=0)
    last_active_at: Mapped[Optional[datetime]] = mapped_column(DateTime, nullable=True)


class Card(Base):
    __tablename__ = "cards"

    id: Mapped[int] = mapped_column(Integer, primary_key=True)
    number: Mapped[int] = mapped_column(SmallInteger, unique=True)  # 1..78
    slug: Mapped[str] = mapped_column(String, unique=True)
    name_ru: Mapped[str] = mapped_column(String)
    name_en: Mapped[str] = mapped_column(String)
    arcana: Mapped[str] = mapped_column(String)
    rank: Mapped[Optional[str]] = mapped_column(String, nullable=True)
    image_path: Mapped[Optional[str]] = mapped_column(String, nullable=True)
    upright_short: Mapped[str] = mapped_column(Text)
    reversed_short: Mapped[str] = mapped_column(Text)
    daily_message: Mapped[str] = mapped_column(Text)
    story: Mapped[str] = mapped_column(Text)
    keywords: Mapped[str] = mapped_column(String)
    is_active: Mapped[bool] = mapped_column(Boolean, default=True)


class Reading(Base):
    __tablename__ = "readings"

    id: Mapped[int] = mapped_column(Integer, primary_key=True)
    telegram_user_id: Mapped[int] = mapped_column(ForeignKey("telegram_users.id"))
    type: Mapped[int] = mapped_column(SmallInteger)
    question: Mapped[Optional[str]] = mapped_column(Text, nullable=True)
    hash: Mapped[str] = mapped_column(String(64))
    explanation_text: Mapped[Optional[str]] = mapped_column(Text, nullable=True)
    created_at: Mapped[Optional[datetime]] = mapped_column(DateTime, nullable=True)


class ReadingCard(Base):
    __tablename__ = "reading_cards"

    id: Mapped[int] = mapped_column(Integer, primary_key=True)
    reading_id: Mapped[int] = mapped_column(ForeignKey("readings.id"))
    card_id: Mapped[int] = mapped_column(ForeignKey("cards.id"))
    position: Mapped[int] = mapped_column(SmallInteger)
    reversed: Mapped[bool] = mapped_column(Boolean)
    meaning_snapshot: Mapped[str] = mapped_column(Text)


class DailyCard(Base):
    __tablename__ = "daily_cards"

    id: Mapped[int] = mapped_column(Integer, primary_key=True)
    telegram_user_id: Mapped[int] = mapped_column(ForeignKey("telegram_users.id"))
    card_id: Mapped[int] = mapped_column(ForeignKey("cards.id"))
    date: Mapped[datetime] = mapped_column(Date)
    message_snapshot: Mapped[Optional[str]] = mapped_column(Text, nullable=True)


class Payment(Base):
    __tablename__ = "payments"

    id: Mapped[int] = mapped_column(Integer, primary_key=True)
    telegram_user_id: Mapped[int] = mapped_column(ForeignKey("telegram_users.id"))
    provider: Mapped[str] = mapped_column(String, default="telegram_stars")
    telegram_payment_charge_id: Mapped[Optional[str]] = mapped_column(String, nullable=True)
    invoice_payload: Mapped[Optional[str]] = mapped_column(String, nullable=True)
    amount: Mapped[int] = mapped_column(Integer)
    status: Mapped[str] = mapped_column(String, default="pending")
    paid_at: Mapped[Optional[datetime]] = mapped_column(DateTime, nullable=True)


class StoryLog(Base):
    __tablename__ = "stories_log"

    id: Mapped[int] = mapped_column(Integer, primary_key=True)
    telegram_user_id: Mapped[int] = mapped_column(ForeignKey("telegram_users.id"))
    card_id: Mapped[int] = mapped_column(ForeignKey("cards.id"))
    sent_at: Mapped[datetime] = mapped_column(DateTime)


class BotSetting(Base):
    __tablename__ = "bot_settings"

    id: Mapped[int] = mapped_column(Integer, primary_key=True)
    price_explanation_stars: Mapped[int] = mapped_column(Integer, default=25)
    story_interval_days: Mapped[int] = mapped_column(SmallInteger, default=3)
    stories_enabled: Mapped[bool] = mapped_column(Boolean, default=True)
    daily_card_default_hour: Mapped[int] = mapped_column(SmallInteger, default=9)
    daily_greeting: Mapped[Optional[str]] = mapped_column(Text, nullable=True)
    system_prompt: Mapped[Optional[str]] = mapped_column(Text, nullable=True)


_engine = None


def get_engine():
    global _engine
    if _engine is None:
        _engine = create_engine(settings().database_url, pool_pre_ping=True, pool_size=5)
    return _engine


def get_session():
    return sessionmaker(bind=get_engine(), expire_on_commit=False)
