#!/bin/bash
set -e

# 本番用キャッシュの最適化とマイグレーション実行
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force

# Apacheをフォアグラウンドで起動
exec apache2-foreground
