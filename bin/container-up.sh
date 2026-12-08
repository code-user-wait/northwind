#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

APP_PORT="${BLOG_PORT:-18080}"
DB_PORT="${BLOG_DB_PORT:-13306}"
DB_VOLUME="${BLOG_DB_VOLUME:-blog-db-data}"
DB_BIND="${BLOG_DB_BIND:-192.168.65.1}"
DB_CONTAINER="${BLOG_DB_CONTAINER:-blog-db}"
APP_CONTAINER="${BLOG_APP_CONTAINER:-blog-app}"

if ! command -v container >/dev/null 2>&1; then
    echo "Apple container CLI not found. Install it first." >&2
    exit 1
fi

if ! container ls >/dev/null 2>&1; then
    echo "Starting Apple container services..."
    mkdir -p "$ROOT/.container/app" "$ROOT/.container/install" "$ROOT/.container/log"
    container system start \
        --app-root "$ROOT/.container/app" \
        --install-root "$ROOT/.container/install" \
        --log-root "$ROOT/.container/log" \
        --enable-kernel-install \
        --timeout 60 || true
fi

if container inspect "$DB_CONTAINER" >/dev/null 2>&1; then
    container start "$DB_CONTAINER" >/dev/null 2>&1 || true
else
    container volume create "$DB_VOLUME" >/dev/null 2>&1 || true
    echo "Starting MariaDB..."
    container run -d \
        --name "$DB_CONTAINER" \
        --network default \
        -e MARIADB_DATABASE=blog \
        -e MARIADB_USER=blog \
        -e MARIADB_PASSWORD=blog_secret \
        -e MARIADB_ROOT_PASSWORD=root_secret \
        -p "${DB_BIND}:${DB_PORT}:3306" \
        -v "${DB_VOLUME}:/var/lib/mysql" \
        mariadb:11.4 >/dev/null
fi

echo "Waiting for MariaDB..."
for _ in $(seq 1 60); do
    if container exec "$DB_CONTAINER" mariadb-admin ping -uroot -proot_secret --silent >/dev/null 2>&1; then
        break
    fi
    sleep 1
done

container exec "$DB_CONTAINER" mariadb -uroot -proot_secret -e \
    "CREATE DATABASE IF NOT EXISTS blog_test; GRANT ALL PRIVILEGES ON blog_test.* TO 'blog'@'%'; FLUSH PRIVILEGES;" >/dev/null

if container inspect "$APP_CONTAINER" >/dev/null 2>&1; then
    container start "$APP_CONTAINER" >/dev/null 2>&1 || true
else
    echo "Starting PHP container..."
    container run -d \
        --name "$APP_CONTAINER" \
        --network default \
        -p "127.0.0.1:${APP_PORT}:8080" \
        -v "$ROOT:/app" \
        -w /app \
        php:8.4-cli-alpine \
        sleep infinity >/dev/null
fi

if ! container exec "$APP_CONTAINER" php -m 2>/dev/null | grep -qx 'pdo_mysql'; then
    echo "Installing PHP extensions (pdo_mysql, zip)..."
    container exec "$APP_CONTAINER" sh -lc \
        'apk add --no-cache git unzip libzip-dev >/tmp/apk.log 2>&1 && docker-php-ext-install pdo_mysql zip >/tmp/ext.log 2>&1'
fi

if ! container exec "$APP_CONTAINER" php -m 2>/dev/null | grep -qx 'gd'; then
    echo "Installing GD (JPEG, PNG, WebP)..."
    container exec "$APP_CONTAINER" sh -lc \
        'apk add --no-cache libpng-dev libjpeg-turbo-dev freetype-dev libwebp-dev >/tmp/gd-apk.log 2>&1 \
        && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp >/tmp/gd-config.log 2>&1 \
        && docker-php-ext-install gd >/tmp/gd-build.log 2>&1'
fi

if [ ! -f .tools/composer.phar ]; then
    mkdir -p .tools
    echo "Downloading Composer..."
    curl -fsSL https://getcomposer.org/composer-stable.phar -o .tools/composer.phar
    chmod +x .tools/composer.phar
fi

if [ ! -d vendor ]; then
    echo "Installing Composer dependencies..."
    container exec "$APP_CONTAINER" sh -lc \
        'COMPOSER_HOME=/tmp/composer php /app/.tools/composer.phar install --no-interaction --prefer-dist --no-progress'
fi

if [ ! -f .env ]; then
    cp .env.example .env
    APP_PORT="$APP_PORT" DB_PORT="$DB_PORT" python3 - <<'PY'
import os
from pathlib import Path

path = Path('.env')
text = path.read_text()
text = text.replace('APP_NAME=Laravel', 'APP_NAME="Northwind Blog"')
text = text.replace('APP_URL=http://localhost', f"APP_URL=http://127.0.0.1:{os.environ['APP_PORT']}")
text = text.replace('APP_URL=http://127.0.0.1:18080', f"APP_URL=http://127.0.0.1:{os.environ['APP_PORT']}")
text = text.replace('DB_PORT=13306', f"DB_PORT={os.environ['DB_PORT']}")
text = text.replace('DB_CONNECTION=sqlite', (
    'DB_CONNECTION=mysql\n'
    'DB_HOST=192.168.65.1\n'
    f"DB_PORT={os.environ['DB_PORT']}\n"
    'DB_DATABASE=blog\n'
    'DB_USERNAME=blog\n'
    'DB_PASSWORD=blog_secret'
))
text = text.replace('# DB_HOST=127.0.0.1\n# DB_PORT=3306\n# DB_DATABASE=laravel\n# DB_USERNAME=root\n# DB_PASSWORD=\n', '')
path.write_text(text)
PY
fi

if ! grep -q '^APP_KEY=base64:' .env; then
    container exec "$APP_CONTAINER" php artisan key:generate --force
fi

container exec "$APP_CONTAINER" php artisan migrate --force
container exec "$APP_CONTAINER" php artisan blog:install \
    --name="${BLOG_ADMIN_NAME:-Site Admin}" \
    --email="${BLOG_ADMIN_EMAIL:-admin@example.com}" \
    --password="${BLOG_ADMIN_PASSWORD:-password123}"

if ! curl -fsS "http://127.0.0.1:${APP_PORT}/up" >/dev/null 2>&1; then
    echo "Starting Laravel..."
    container exec -d "$APP_CONTAINER" sh -lc \
        'cd /app && php artisan serve --host=0.0.0.0 --port=8080 > storage/logs/serve.log 2>&1'
fi

for _ in $(seq 1 30); do
    if curl -fsS "http://127.0.0.1:${APP_PORT}/up" >/dev/null 2>&1; then
        break
    fi
    sleep 1
done

echo
echo "Blog:  http://127.0.0.1:${APP_PORT}"
echo "Admin: ${BLOG_ADMIN_EMAIL:-admin@example.com} / ${BLOG_ADMIN_PASSWORD:-password123}"
echo "DB:    ${DB_CONTAINER} (container gateway ${DB_BIND}:${DB_PORT})"