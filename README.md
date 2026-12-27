# Матушка Агата — Telegram-бот Таро с миниаппом

Расклады на 3 и 5 карт (детерминированные по дню), карта дня, истории карт,
платные ИИ-объяснения (GigaChat), админка с аналитикой (Laravel + Filament 4).

## Стек

| Часть | Технология | Папка |
|---|---|---|
| Админка, аналитика, API миниаппа | Laravel 13 + Filament 4 | `backend/` |
| Движок раскладов, ИИ, бот | Python 3.12, FastAPI, aiogram 3, GigaChat | `service/` |
| Миниапп | Vue 3 + Vite + Tailwind 4 | `miniapp/` |
| Реверс-прокси, раздача статики | Caddy | `docker/caddy/` |
| БД | Postgres 16 (схему ведут миграции Laravel) | — |

## Запуск

```bash
bash scripts/gen-env.sh     # создаст .env со случайными паролями; впишите TELEGRAM_BOT_TOKEN и GIGACHAT_CREDENTIALS
docker compose up -d --build
```

Открыть:
- Админка: http://localhost:8080/admin (логин из `ADMIN_EMAIL`/`ADMIN_PASSWORD`)
- Миниапп: http://localhost:8080/miniapp/
- Изображения карт: http://localhost:8080/storage/cards/

После первого запуска скачайте колоду Rider–Waite (78 карт, public domain):

```bash
docker compose exec app php artisan agatha:download-card-images
```

Миграции и сидеры (78 карт + админ) применяются автоматически при старте контейнера `app`.

## Пересборка миниаппа

```bash
docker compose --profile build run --rm miniapp-build
# или локально:
cd miniapp && npm install && npm run build -- --outDir ../backend/public/miniapp --emptyOutDir
```

## Локальная разработка миниаппа

```bash
cd backend && php artisan agatha:test-initdata   # печатает валидный initData
# в браузере на http://localhost:5173 (npm run dev в miniapp/):
localStorage.setItem('testInitData', '<из вывода команды>')
```

Vite dev-сервер проксирует `/api` и `/storage` на http://localhost:8080.

## Как это работает

### Детерминированная колода
`sha256("{telegram_id}:{дата до дня}:{purpose}")` → seed → перетасовка 78 карт
(Fisher–Yates) + флаги перевёрнутости. `purpose` = `reading3` / `reading5` / `daily`:

- расклады на 3 и на 5 карт считаются от **разных** колод (разный purpose) —
  всегда различаются, даже при одинаковом вопросе;
- повторный запрос того же типа в тот же день даёт те же карты;
- карта дня — первая карта отдельной колоды `daily`.

### Аналитика (логирование)
Полная цепочка пишется в БД: `telegram_users` (кто) → `readings.question` (что спросил)
→ `reading_cards` (какой расклад выпал) → `readings.explanation_text` (что ответил ИИ),
плюс `payments` (★) и `daily_cards`/`stories_log` (рассылки). Дашборд Filament строит
DAU, расклады/день, выручку и конверсию по этим таблицам.

### Платные объяснения (Telegram Stars)
Миниапп → Laravel создаёт pending-платёж → Python (`createInvoiceLink`, currency XTR)
возвращает ссылку → `Telegram.openInvoice` → бот ловит `successful_payment` → платёж
`paid`, +1 к балансу → миниапп повторно запрашивает объяснение (списание атомарное,
при сбое ИИ — возврат списания). Повторное чтение уже купленного объяснения бесплатно.

## Рассылки (python-bot)

- **Карта дня** — каждый пользователь выбирает час (по умолчанию 09:00 Europe/Moscow);
  планировщик отправляет картинку + посыл дня, фиксирует в `daily_cards`.
- **Истории карт** — раз в `story_interval_days` (настройка в админке) случайная карта
  рассылается всем с включёнными историями, лог пишется в `stories_log`.
- Отписка: `/settings` в боте.

## Настройки GigaChat

1. Создайте проект в [GigaChat API](https://giga.chat), получите `client_id` и `client_secret`.
2. В `.env`: `GIGACHAT_CREDENTIALS` = base64(`client_id:client_secret`)
   (или используйте ключ SDK-формата), `GIGACHAT_SCOPE` = `GIGACHAT_API_PERS`/`GIGACHAT_API_BIZ`.
3. `GIGACHAT_VERIFY_SSL=true` — если установлен русский доверенный корневой сертификат
   (по умолчанию проверка отключена, т.к. сертификаты Сбера не в стандартном бандле).

## Прод

На сервере уже стоит Caddy — он проксирует домен на порты контейнеров
(`HTTP_PORT`, `/miniapp/`, `/api/`, `/admin/`). Для webhook вместо polling:
создайте `setWebhook` на `https://домен/bot-hook` и замените `start_polling`
на обработку апдейтов (роут FastAPI/Laravel) — точка расширения есть в `app/bot.py`.
