#!/bin/sh
# Waits for MariaDB, applies migrations, loads reference data and the questionnaire,
# and (with BLUEPEF_SEED_DEMO=1) creates the fictional demo data. Every step is safe to repeat.
set -e
cd /var/www/html

export OPCACHE_VALIDATE_TIMESTAMPS="${OPCACHE_VALIDATE_TIMESTAMPS:-0}"

if [ "$APP_ENV" = "dev" ] && [ ! -f vendor/autoload_runtime.php ]; then
    composer install --no-interaction --prefer-dist
fi

echo "Waiting for the database..."
until php bin/console dbal:run-sql "SELECT 1" >/dev/null 2>&1; do
    sleep 2
done

php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
php bin/console messenger:setup-transports --no-interaction >/dev/null 2>&1 || true
php bin/console app:reference:import
if [ "${BLUEPEF_SEED_DEMO:-0}" = "1" ]; then
    php bin/console app:seed --demo --force
else
    php bin/console app:seed
fi

mkdir -p var/cache var/log
chown -R www-data:www-data var

exec "$@"
