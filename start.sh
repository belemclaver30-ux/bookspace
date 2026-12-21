#!/usr/bin/env bash
# Lance BookSpace en local sur macOS (equivalent de start.bat).
# Demarre MySQL (XAMPP) si besoin, compile CSS/JS si absent, puis lance le serveur.
# Usage : ./start.sh   (Ctrl+C pour arreter le serveur)

set -e
cd "$(dirname "$0")"

XAMPP=/Applications/XAMPP/xamppfiles

# PHP : celui de XAMPP en priorite, sinon celui du PATH (Herd...)
if [ -x "$XAMPP/bin/php" ]; then PHP="$XAMPP/bin/php"; else PHP="$(command -v php || true)"; fi
if [ -z "$PHP" ]; then echo "PHP introuvable (installez XAMPP ou Herd)."; exit 1; fi

# Node : celui du PATH, sinon celui installe avec le nvm de Herd (~/.nvm-herd)
if ! command -v npm >/dev/null 2>&1; then
    NODE_BIN="$(ls -d "$HOME"/.nvm-herd/versions/node/*/bin 2>/dev/null | tail -1)"
    [ -n "$NODE_BIN" ] && export PATH="$NODE_BIN:$PATH"
fi

# MySQL : demarre XAMPP MySQL s'il ne repond pas (demande le mot de passe Mac)
if [ -x "$XAMPP/bin/mysql" ] && ! "$XAMPP/bin/mysql" -u root -e "SELECT 1" >/dev/null 2>&1; then
    echo "Demarrage de MySQL (XAMPP)..."
    sudo "$XAMPP/xampp" startmysql
fi

if [ ! -f public/build/manifest.json ]; then
    echo "Compilation des fichiers CSS/JS..."
    npm run build
fi

echo "BookSpace sur http://127.0.0.1:8000 (Ctrl+C pour arreter)"
exec "$PHP" artisan serve --host=127.0.0.1 --port=8000
