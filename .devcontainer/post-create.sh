#!/usr/bin/env bash
set -euo pipefail

# CLI SQLite (pdo_sqlite est déjà dans l'image PHP)
sudo apt-get update
sudo apt-get install -y --no-install-recommends sqlite3
sudo rm -rf /var/lib/apt/lists/*

if ! php -m | grep -qi '^pcntl$'; then
    sudo mkdir -p /usr/local/etc/php/conf.d
    sudo env PHP_INI_DIR=/usr/local/etc/php docker-php-ext-install pcntl
fi

# Initialisation idempotente du projet
if [ -f artisan ] && [ -f bootstrap/app.php ]; then
    [ -f .env ] || cp .env.example .env
    composer install --no-interaction
    grep -qE '^APP_KEY=.+' .env || php artisan key:generate --no-interaction
    mkdir -p database
    touch database/database.sqlite
    php artisan migrate --force
    if [ -f package.json ]; then
        npm install
    fi
fi
