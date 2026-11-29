#!/usr/bin/env bash
set -euo pipefail

# CLI SQLite (pdo_sqlite est déjà dans l'image PHP)
sudo apt-get update
sudo apt-get install -y --no-install-recommends sqlite3
sudo rm -rf /var/lib/apt/lists/*

# Installeur Laravel + PATH (sans doublon)
composer global require laravel/installer --no-interaction
composer require livewire/livewire
COMPOSER_BIN="$(composer global config bin-dir --absolute --quiet)"
grep -qF "$COMPOSER_BIN" ~/.bashrc || echo "export PATH=\"$COMPOSER_BIN:\$PATH\"" >> ~/.bashrc

# Projet déjà généré (rebuild, clone) : installer les dépendances
if [ -f artisan ] && [ -f bootstrap/app.php ]; then
    [ -f .env ] || cp .env.example .env
    composer install --no-interaction
    php artisan key:generate --no-interaction
    if [ -f package.json ]; then npm install; fi
fi
