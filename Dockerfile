# Bitta image ichida: PostgreSQL 18 (MySQL alohida konteynerda), PHP 8.4 (Laravel), Node 24, navbat va rejalashtiruvchi.
FROM node:24-trixie-slim AS node
FROM composer:2 AS composer

FROM postgres:18
RUN apt-get update \
 && apt-get install -y --no-install-recommends \
      ca-certificates curl git unzip supervisor poppler-utils \
      php8.4-cli php8.4-pgsql php8.4-mysql php8.4-sqlite3 php8.4-mbstring php8.4-xml \
      php8.4-zip php8.4-gd php8.4-intl php8.4-bcmath php8.4-curl \
 && rm -rf /var/lib/apt/lists/*

COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
 && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx
COPY --from=composer /usr/bin/composer /usr/local/bin/composer

COPY docker/php.ini /etc/php/8.4/cli/conf.d/99-app.ini
COPY docker/supervisord.conf /etc/supervisor/supervisord.conf
COPY docker/start-app.sh /usr/local/bin/start-app
RUN useradd --create-home --home-dir /home/dev --uid 1000 dev \
 && install -d -o dev -g dev /srv/app /srv/app/vendor /srv/app/node_modules \
 && chmod 755 /usr/local/bin/start-app

WORKDIR /srv/app
COPY --chown=dev:dev app/composer.json app/composer.lock ./
RUN HOME=/home/dev gosu dev composer install --no-interaction --no-progress --no-scripts --no-autoloader
COPY --chown=dev:dev app/package.json app/package-lock.json app/.npmrc ./
RUN HOME=/home/dev gosu dev npm ci --no-audit --no-fund
COPY --chown=dev:dev app/ ./
RUN HOME=/home/dev gosu dev composer dump-autoload --no-interaction --no-scripts \
 && HOME=/home/dev gosu dev php artisan vendor:publish --tag=laravel-assets --force --no-interaction \
 && HOME=/home/dev gosu dev php artisan storage:link --no-interaction \
 && HOME=/home/dev gosu dev npm run build

# mysql yoki pgsql
ENV SITE_DB=pgsql
EXPOSE 8000
HEALTHCHECK --interval=10s --timeout=5s --start-period=3m --start-interval=3s --retries=6 \
  CMD pg_isready -q -h 127.0.0.1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" && curl -fsS -o /dev/null http://127.0.0.1:8000/up
ENTRYPOINT []
CMD ["supervisord", "-n", "-c", "/etc/supervisor/supervisord.conf"]
