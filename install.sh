#!/bin/bash
# ============================================================
# STAR-DO System — One-command installer
# PHP 8.0.30 required. Run from project root:  bash install.sh
# ============================================================
set -e

echo ""
echo "╔══════════════════════════════════════════════════════╗"
echo "║     STAR-DO System — Co Ban Kiat Hardware, Inc.      ║"
echo "╚══════════════════════════════════════════════════════╝"
echo ""

# 1. Composer install
echo "► Installing PHP dependencies..."
composer install --no-interaction --optimize-autoloader

# 2. Copy env
if [ ! -f ".env" ]; then
  cp .env.example .env
  echo "► .env created from .env.example"
fi

# 3. Generate app key
echo "► Generating application key..."
php artisan key:generate --ansi

# 4. Publish vendors
echo "► Publishing vendor assets..."
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider" --no-interaction
php artisan vendor:publish --provider="LdapRecord\Laravel\LdapServiceProvider" --no-interaction
php artisan vendor:publish --provider="Livewire\LivewireServiceProvider" --tag=config --no-interaction

# 5. Prompt for DB config
echo ""
echo "► Configure database in .env then press ENTER to run migrations..."
read -r _

# 6. Migrate + seed
echo "► Running migrations..."
php artisan migrate --force --no-interaction

echo "► Seeding roles..."
php artisan db:seed --class=RoleSeeder --no-interaction

# 7. Storage link
echo "► Creating storage link..."
php artisan storage:link

# 8. Cache config
echo "► Caching config..."
php artisan config:cache
php artisan route:cache

echo ""
echo "✅  Installation complete!"
echo ""
echo "Edit .env with your LDAP server details then run:"
echo "   php artisan serve"
echo ""
echo "Open: http://localhost:8000"
echo ""
