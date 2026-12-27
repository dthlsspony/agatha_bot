#!/usr/bin/env bash
# Генерирует .env для развёртывания: случайные пароли и APP_KEY.
# Токены Telegram и GigaChat остаются пустыми — впишите их вручную.
# Использование: bash scripts/gen-env.sh [--force]
set -euo pipefail

FORCE=0
[ "${1:-}" = "--force" ] && FORCE=1

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
EXAMPLE="$SCRIPT_DIR/../.env.example"
TARGET=".env"

if [ ! -f "$EXAMPLE" ]; then
  echo "Не найден шаблон: $EXAMPLE" >&2
  exit 1
fi

if [ -f "$TARGET" ] && [ "$FORCE" -eq 0 ]; then
  echo "$TARGET уже существует. Для перезаписи: bash scripts/gen-env.sh --force" >&2
  exit 1
fi

hex() { openssl rand -hex "$1"; }

# Установить ключ=значение: заменить строку, если есть, иначе добавить в конец
set_env_value() {
  if grep -q "^$2=" "$1"; then
    sed -i "s|^$2=.*|$2=$3|" "$1"
  else
    printf '%s=%s\n' "$2" "$3" >> "$1"
  fi
}

APP_KEY="base64:$(openssl rand -base64 32 | tr -d '\n')"
POSTGRES_PASSWORD=$(hex 24)
INTERNAL_API_TOKEN=$(hex 24)
ADMIN_PASSWORD=$(hex 16)

sed \
  -e "s|^APP_KEY=.*|APP_KEY=${APP_KEY}|" \
  -e "s|^POSTGRES_PASSWORD=.*|POSTGRES_PASSWORD=${POSTGRES_PASSWORD}|" \
  -e "s|^INTERNAL_API_TOKEN=.*|INTERNAL_API_TOKEN=${INTERNAL_API_TOKEN}|" \
  -e "s|^ADMIN_PASSWORD=.*|ADMIN_PASSWORD=${ADMIN_PASSWORD}|" \
  -e "s|^TELEGRAM_BOT_TOKEN=.*|TELEGRAM_BOT_TOKEN=|" \
  -e "s|^GIGACHAT_CREDENTIALS=.*|GIGACHAT_CREDENTIALS=|" \
  "$EXAMPLE" > "$TARGET"

set_env_value "$TARGET" "APP_ENV" "production"
set_env_value "$TARGET" "APP_DEBUG" "false"

chmod 600 "$TARGET" 2>/dev/null || true

echo "Создан $TARGET (права 600)"
echo "Заполнено случайно: APP_KEY, POSTGRES_PASSWORD, INTERNAL_API_TOKEN, ADMIN_PASSWORD"
echo "Установлено: APP_ENV=production, APP_DEBUG=false"
echo "Впишите вручную: TELEGRAM_BOT_TOKEN, GIGACHAT_CREDENTIALS"
echo "Проверьте APP_URL и MINIAPP_URL — укажите ваш домен с https://"
