#!/usr/bin/env bash
set -e

PORT="${PORT:-80}"

# Update Apache to listen on the port provided by Render
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Cache config/routes if APP_KEY is present
if [ -n "$APP_KEY" ]; then
    php artisan config:cache
    php artisan route:cache
fi

# Run migrations automatically if enabled
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force || echo "Warning: migration failed or DB not ready yet"
fi

# Run AccountAdminSeeder only when explicitly enabled
if [ "${RUN_SEED:-false}" = "true" ]; then
    php artisan db:seed --class="Database\\Seeders\\Admin\\AccountAdminSeeder" --force || echo "Warning: seeder failed"
fi

# Create storage symlink if missing
php artisan storage:link 2>/dev/null || true

exec apache2-foreground
