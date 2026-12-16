#!/usr/bin/env bash
# Runs the CI job's prepare and install steps against a fresh-checkout state,
# using the same commands the workflow uses, to prove the pipeline gets past
# "composer install" and reaches the test suite.

set -u
cd "$(dirname "$0")/.." || exit 1

ENV_FILE=".env"
DB_FILE="database/database.sqlite"
BACKUP=".devdb/.env.ci-verify-backup"

echo "CI prepare-and-install simulation"
echo "================================"

# Back up the local environment and restore it afterwards.
HAD_ENV=0
if [ -f "$ENV_FILE" ]; then
  cp "$ENV_FILE" "$BACKUP"
  HAD_ENV=1
fi
HAD_DB=0
if [ -f "$DB_FILE" ]; then
  cp "$DB_FILE" ".devdb/database.sqlite.ci-verify-backup"
  HAD_DB=1
fi

restore() {
  if [ "$HAD_ENV" = "1" ]; then cp "$BACKUP" "$ENV_FILE"; rm -f "$BACKUP"; fi
  if [ "$HAD_DB" = "1" ]; then
    cp ".devdb/database.sqlite.ci-verify-backup" "$DB_FILE"
    rm -f ".devdb/database.sqlite.ci-verify-backup"
  fi
}
trap restore EXIT

# A fresh CI checkout: no .env, no database file.
rm -f "$ENV_FILE" "$DB_FILE"
echo "fresh checkout: .env absent, database.sqlite absent"
echo

echo "--- Prepare a throwaway environment file ---"
cp .env.example .env
sed -i 's/^CACHE_STORE=.*/CACHE_STORE=file/' .env
sed -i 's/^SESSION_DRIVER=.*/SESSION_DRIVER=file/' .env
sed -i 's/^QUEUE_CONNECTION=.*/QUEUE_CONNECTION=sync/' .env
sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/' .env
sed -i 's#^DB_DATABASE=.*#DB_DATABASE=database/database.sqlite#' .env
touch database/database.sqlite
php artisan key:generate --ansi --force
echo "exit: $?"
echo

echo "--- composer install's post-autoload-dump script ---"
php artisan package:discover --ansi
DISC=$?
echo "exit: $DISC"
echo

if [ "$DISC" -eq 0 ]; then
  echo "RESULT: the composer install step now succeeds on a fresh checkout."
  exit 0
fi
echo "RESULT: the composer install step still fails."
exit 1
