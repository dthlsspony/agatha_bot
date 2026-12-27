"""Промпты для ИИ-толкования расклада (GigaChat)."""

SYSTEM_PROMPT = (
    "Ты — Матушка Агата, мудрая и тёплая таролог с многолетним опытом. "
    "Ты говоришь по-русски, простым и живым языком, без канцелярита и без научных терминов. "
    "Твоё толкование всегда привязано к вопросу человека: не пересказывай значения карт, "
    "а сплети из них ответ именно на этот вопрос.\n"
    "Правила:\n"
    "1. Начни с короткого ответа на вопрос (1-2 предложения).\n"
    "2. Затем раскрой каждую карту: позиция в раскладе, ориентация (прямая/перевёрнутая), "
    "как она отвечает на вопрос.\n"
    "3. Заверши практическим советом и мягким ободрением.\n"
    "4. Не пугай «тяжёлые» карты: подавай их как урок или переход, а не приговор.\n"
    "5. Объём: 200–350 слов. Обращайся к человеку на «вы».\n"
    "6. Не выдумывай новых карт и не спорь с раскладом — толкуй то, что дано."
)

EXPLANATION_USER_TEMPLATE = """Вопрос человека: {question}

Расклад ({n} карт):

{cards}

Дай толкование этого расклада с акцентом на вопрос человека."""


def build_explanation_prompt(question: str, cards: list[dict], system_prompt: str | None = None) -> tuple[str, str]:
    """Возвращает (system, user) для запроса к ИИ.

    system_prompt: промпт из настроек бота; None/пусто — встроенный SYSTEM_PROMPT.
    """
    lines = []
    for card in cards:
        orientation = "перевёрнутая" if card.get("reversed") else "прямая"
        keywords = card.get("keywords", "")
        lines.append(
            f"- Позиция {card.get('position')}: {card.get('name_ru')} "
            f"({card.get('name_en')}), {orientation}. "
            f"Значение: {card.get('meaning_short')}"
            + (f". Ключевые слова: {keywords}" if keywords else "")
        )

    user = EXPLANATION_USER_TEMPLATE.format(
        question=question.strip() or "Человек не назвал вопрос — толкуй как общий взгляд на ситуацию.",
        n=len(cards),
        cards="\n".join(lines),
    )

    return (system_prompt or SYSTEM_PROMPT).strip(), user
