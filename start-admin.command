#!/usr/bin/env bash
# Starts the Ceylon Energy site + admin panel (and the photo backend if .env is filled in).
cd "$(dirname "$0")" || exit 1

PHP_PORT=8000
API_PORT=5050

if ! command -v php >/dev/null 2>&1; then
  echo "PHP is not installed. Install it with:  brew install php"
  read -r -p "Press Enter to close..." _; exit 1
fi

# Free the ports if something old is still running
lsof -ti tcp:$PHP_PORT | xargs kill -9 2>/dev/null
lsof -ti tcp:$API_PORT | xargs kill -9 2>/dev/null
sleep 0.5

# Website + admin panel
php -c local-php.ini -S localhost:$PHP_PORT >/tmp/ceylon-php.log 2>&1 &
PHP_PID=$!

# Photo backend (only if .env exists and has real values)
NODE_PID=""
if [ ! -f .env ]; then
  echo "Note: no .env file, so the photo backend is not started."
elif grep -qE "YOUR_DB_USER|yourcluster|your_cloud_name|your_api_key|your_api_secret" .env; then
  echo "Note: .env still has placeholder values, so the photo backend is not started."
  echo "      Cards, Attachments and Awards still work; Projects photo uploads will not."
else
  [ -d node_modules ] || npm install
  npm start >/tmp/ceylon-backend.log 2>&1 &
  NODE_PID=$!
  sleep 3
  if ! kill -0 "$NODE_PID" 2>/dev/null; then
    echo "The photo backend stopped. Last lines of its log:"
    tail -n 8 /tmp/ceylon-backend.log
    NODE_PID=""
  fi
fi

sleep 1
open "http://localhost:$PHP_PORT/admin/"

echo
echo "Running:"
echo "  Website : http://localhost:$PHP_PORT"
echo "  Admin   : http://localhost:$PHP_PORT/admin/"
[ -n "$NODE_PID" ] && echo "  Backend : http://localhost:$API_PORT"
echo
echo "Press Ctrl+C (or close this window) to stop everything."

trap 'echo; echo "Stopping..."; kill $PHP_PID $NODE_PID 2>/dev/null; exit 0' INT TERM
wait "$PHP_PID"
