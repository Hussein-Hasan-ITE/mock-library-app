#!/bin/sh
# ---------------------------------------------------------------------
# Runs every time the "app" container starts, before the web server.
# It prepares a fresh clone so that `docker compose up` is all you need.
# Each step is skipped when it was already done, so restarts are fast.
# ---------------------------------------------------------------------
set -e

if [ "${RUN_SETUP:-false}" = "true" ]; then
    # 1. Create .env from the example the first time.
    if [ ! -f .env ]; then
        echo "[setup] Creating .env from .env.example"
        cp .env.example .env
    fi

    # 2. Install the PHP packages (the vendor/ folder) the first time.
    if [ ! -f vendor/autoload.php ]; then
        echo "[setup] Installing Composer packages (first start only, takes a few minutes)"
        composer install --no-interaction --prefer-dist
    fi

    # 3. Generate the encryption key the first time.
    if ! grep -q '^APP_KEY=base64:' .env; then
        echo "[setup] Generating APP_KEY"
        php artisan key:generate --force
    fi

    # 4. Create/update the tables, then add the owner and default categories.
    #    Both are safe to run on every start.
    echo "[setup] Running migrations and seeders"
    php artisan migrate --force
    php artisan db:seed --force
fi

# Hand over to the container's main command (php artisan serve / schedule:work).
exec "$@"
