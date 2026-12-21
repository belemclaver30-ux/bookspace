#!/usr/bin/env bash
# Démarrage Railway : migrations, caches, planificateur en arrière-plan, serveur web.
set -e

php artisan storage:link --force || true
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Tâches planifiées (reservations:expirer, cloturer, rappeler) : une fois par minute.
( while true; do php artisan schedule:run --no-interaction >/dev/null 2>&1; sleep 60; done ) &

# Le routeur de Laravel prend le dossier courant (getcwd) comme dossier public :
# il faut le lancer depuis public/, sinon il cherche /app/index.php (erreur 500).
cd public
exec php -S 0.0.0.0:"${PORT:-8080}" ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
