#!/bin/bash
# Update the live OSCA site on Hostinger with the latest code from GitHub.
# Run on the server:  bash ~/osca/deploy.sh
# Hostinger disables proc_open/exec, so Composer scripts are skipped and run by hand below.
set -e

cd ~/osca

echo "==> Kinukuha ang bagong code mula GitHub..."
git pull origin main

echo "==> Ina-update ang packages..."
composer install --no-dev --optimize-autoloader --no-scripts
php artisan package:discover

echo "==> Ina-update ang database..."
php artisan migrate --force

echo "==> Nililinis at nire-refresh ang cache..."
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "==> Tapos na! Live na ang mga bagong changes."
