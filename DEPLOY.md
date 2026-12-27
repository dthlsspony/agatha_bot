# Протокол развёртывания на проде — «Матушка Агата»

Адресат: администратор, который разворачивает проект на сервере с Linux.

## 1. Требования к серверу

- Docker и Docker Compose.
- Установленный Caddy с доменом и сертификатом HTTPS.
- Открытые порты 80 и 443.
- Токен бота от @BotFather и ключ проекта GigaChat.

## 2. Подготовка настроек

1. Скопируйте проект на сервер: `git clone git@github.com:dthlsspony/agatha_bot.git`.
2. Перейдите в каталог проекта: `cd agatha_bot`.
3. Создайте файл настроек со случайными паролями: `bash scripts/gen-env.sh`.
4. Откройте `.env` и впишите `TELEGRAM_BOT_TOKEN` и `GIGACHAT_CREDENTIALS`.
5. Проверьте `GIGACHAT_SCOPE`: `GIGACHAT_API_PERS` или `GIGACHAT_API_BIZ`.
6. Установите `APP_URL=https://ваш-домен` и `MINIAPP_URL=https://ваш-домен/miniapp/`.
7. При необходимости поменяйте `ADMIN_EMAIL`. Пароль админки скрипт создал сам.

Скрипт заполняет сам: `APP_KEY`, `POSTGRES_PASSWORD`, `INTERNAL_API_TOKEN`, `ADMIN_PASSWORD`. Он же устанавливает `APP_ENV=production` и `APP_DEBUG=false`.

Для перезаписи существующего `.env` используйте `bash scripts/gen-env.sh --force`.

Обязательные переменные для ручной вставки:

| Переменная | Значение |
|---|---|
| `TELEGRAM_BOT_TOKEN` | токен от @BotFather |
| `GIGACHAT_CREDENTIALS` | ключ GigaChat, base64 `client_id:client_secret` |

Необязательные переменные: `GIGACHAT_SCOPE` (по умолчанию `GIGACHAT_API_PERS`), `HTTP_PORT` (по умолчанию 8080), `AGATHA_TZ`, `DAILY_CARD_DEFAULT_HOUR`, `STORY_INTERVAL_DAYS`, `EXPLANATION_PRICE_STARS`.

`MINIAPP_URL` обязан начинаться с `https://`. Иначе Telegram не покажет кнопку миниаппа.

## 3. Развёртывание

1. Соберите образы: `docker compose build`.
2. Извлеките ассеты Filament из образа на хост — Caddy и php отдают статику из `backend/public`. Флаг `--entrypoint tar` обязателен: образ ждёт базу перед стартом команды:

```
docker run --rm --entrypoint tar agatha-app:latest -C /var/www/public -cf - . | tar -C ~/agatha_bot/backend/public -xf -
```

3. Запустите сервисы: `docker compose up -d`.
4. Дождитесь окончания миграций: `docker compose logs -f app`. Признак готовности — запись «fpm is running».
5. Соберите миниапп: `docker compose --profile build run --rm miniapp-build`.
6. Скачайте изображения карт: `docker compose exec app php artisan agatha:download-card-images`.
7. Проверьте вход в админку: `https://ваш-домен/admin`. Логин — `ADMIN_EMAIL`, пароль — `ADMIN_PASSWORD`.

## 4. Настройка вашего Caddy

1. Добавьте в основной Caddyfile блок с доменом проекта:

```
tarot.example.com {
    reverse_proxy 127.0.0.1:8080
}
```

2. Перезагрузите Caddy: `systemctl reload caddy`.

Caddy получит сертификат HTTPS автоматически. Порт 8100 (`python-api`) держите закрытым снаружи. Laravel обращается к нему внутри сети Docker.

## 5. Проверка после развёртывания

Проверьте коды ответов командами:

```
curl -s -o /dev/null -w "%{http_code}\n" https://ваш-домен/up
curl -s -o /dev/null -w "%{http_code}\n" https://ваш-домен/admin/login
curl -s -o /dev/null -w "%{http_code}\n" https://ваш-домен/miniapp/
curl -s -o /dev/null -w "%{http_code}\n" https://ваш-домен/storage/cards/the-fool.png
```

Для каждого адреса ожидается код 200.

1. Отправьте боту `/start`. Бот ответит приветствием.
2. Нажмите «Карта дня». Придёт карта с изображением и посылом.
3. Откройте миниапп кнопкой «Расклад» и выполните расклад на 3 карты.

## 6. Обновление версии

1. Получите новый код: `git pull`.
2. Пересоберите образы: `docker compose build`.
3. Обновите ассеты Filament на хосте — они публикуются при сборке и меняются с обновлением Filament:

```
docker run --rm --entrypoint tar agatha-app:latest -C /var/www/public -cf - . | tar -C ~/agatha_bot/backend/public -xf -
```

4. Перезапустите сервисы: `docker compose up -d`.
5. Если изменился каталог `miniapp/`, соберите миниапп: `docker compose --profile build run --rm miniapp-build`.
6. Миграции применяются автоматически при старте контейнера `app`.
7. Проверьте сервис по разделу 5.

## 7. Резервное копирование и восстановление

1. Создайте копию базы: `docker compose exec db pg_dump -U agatha agatha > backup-$(date +%F).sql`.
2. Скопируйте каталог изображений: `backend/storage/app/public/cards`.
3. Храните копии вне сервера.

Восстановление базы: `cat backup-2026-12-27.sql | docker compose exec -T db psql -U agatha agatha`.

## 8. Логи и типовые проблемы

Логи: `docker compose logs -f app`, `docker compose logs -f python-bot`, `docker compose logs -f python-api`.

| Проблема | Действие |
|---|---|
| Бот не отвечает | Проверьте `TELEGRAM_BOT_TOKEN` и лог `python-bot`. Без токена бот пишет «бот спит» |
| Объяснение завершается ошибкой | Проверьте `GIGACHAT_CREDENTIALS`. При сбое ИИ сервис возвращает списание на баланс |
| Изображения карт отдают 404 | Выполните `docker compose exec app php artisan agatha:download-card-images` |
| Кнопка миниаппа не открывается | Проверьте, что `MINIAPP_URL` начинается с `https://` |
| Ошибка соединения с базой | Проверьте `POSTGRES_PASSWORD` в `.env` и статус `docker compose ps db` |
