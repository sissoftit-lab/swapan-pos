#!/usr/bin/env bash
# Run on the production server from the project root after pulling new code:
#   bash scripts/deploy.sh
set -e

cd "$(dirname "$0")/.."

# NOTE: migrate is intentionally not run here. Run it manually only after
# scripts/mark-applied-migrations.php has synced the migrations table.

# Clear caches
php artisan permission:cache-reset
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

echo "Deploy steps complete."
