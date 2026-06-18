#!/usr/bin/env bash
# Pós-deploy em VPS Linux — Localiza VIP
# Uso: bash deploy/post-deploy.sh

set -euo pipefail

cd "$(dirname "$0")/.."

echo "==> Dependências (sem dev)"
composer install --no-dev --optimize-autoloader

echo "==> Caches de produção"
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache 2>/dev/null || true

echo "==> Link storage"
php artisan storage:link 2>/dev/null || true

echo "==> Permissões"
chmod -R ug+rwx storage bootstrap/cache

echo "==> Diagnóstico"
php artisan app:doctor || true

echo "Concluído."
