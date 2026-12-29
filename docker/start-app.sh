#!/bin/bash
# web: paketlarni o'rnatadi, bazani yangilaydi va saytni ochadi.
# worker, scheduler: sayt tayyor bo'lishini kutadi.
set -euo pipefail
cd /srv/app

if [ "$1" = web ]; then
  if [ "$SITE_DB" = mysql ]; then
    until php -r 'try { new PDO("mysql:host=".getenv("MYSQL_HOST").";dbname=".getenv("MYSQL_DATABASE"), getenv("MYSQL_USER"), getenv("MYSQL_PASSWORD")); } catch (Throwable) { exit(1); }'; do sleep 1; done
  else
    until pg_isready -q -h 127.0.0.1 -U "$POSTGRES_USER" -d "$POSTGRES_DB"; do sleep 1; done
  fi
  [ -f vendor/autoload.php ] || composer install --no-interaction --no-progress
  [ -f .env ] || cp .env.example .env
  php artisan migrate --force
  exec php artisan serve --host=0.0.0.0 --port=8000 --no-reload
fi

until curl -fsS -o /dev/null http://127.0.0.1:8000/up 2>/dev/null; do sleep 2; done
case "$1" in
  worker) exec php artisan queue:listen --tries=3 --timeout=120 ;;
  scheduler) exec php artisan schedule:work ;;
  *) echo "Noma'lum rejim: $1" >&2; exit 64 ;;
esac
