#!/usr/bin/env bash
set -e
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
composer dump-autoload -o
echo "STAR optimized. Restart Apache/PHP-FPM after this."
