#!/bin/sh
set -e

echo ">>> Attente de MySQL ($DB_HOST:$DB_PORT)..."
until php -r "new PDO('mysql:host='.getenv('DB_HOST').';port='.getenv('DB_PORT').';dbname='.getenv('DB_DATABASE'), getenv('DB_USERNAME'), getenv('DB_PASSWORD'));" 2>/dev/null; do
  sleep 2
done
echo ">>> MySQL est pret."

php artisan package:discover --ansi
php artisan migrate --force
php artisan db:seed --force || echo ">>> Seed ignore (donnees deja presentes)"
php artisan config:cache

exec "$@"
