#!/bin/sh
set -e

until php -r 'try { new PDO("pgsql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); echo "db-ready"; } catch (Throwable $e) { exit(1); }' >/dev/null 2>&1; do
  echo "Waiting for database..."
  sleep 2
done

php artisan migrate --force || true
php artisan db:seed --force || true

# первичное чтение кэша конфига после миграций
php artisan config:clear >/dev/null 2>&1 || true

exec "$@"
