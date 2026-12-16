#!/usr/bin/env bash
# Clones the repository at HEAD into a scratch directory and runs the exact
# prepare step from the workflow. This is the closest thing to what the GitHub
# runner does: only git-tracked files are present.

set -u
cd "$(dirname "$0")/.." || exit 1

SCRATCH=".devdb/ci-clean-checkout"
echo "Building a clean checkout of HEAD in $SCRATCH"
rm -rf "$SCRATCH"
mkdir -p "$SCRATCH"

# Use git archive to get exactly the tracked files, like a fresh checkout.
git archive HEAD | tar -x -C "$SCRATCH"

cd "$SCRATCH" || exit 1
echo "tracked files present: $(find . -type f | wc -l)"
echo ".env present: $([ -f .env ] && echo yes || echo no)"
echo ".env.example present: $([ -f .env.example ] && echo yes || echo no)"
echo "database/ present: $([ -d database ] && echo yes || echo no)"
echo "vendor/ present: $([ -d vendor ] && echo yes || echo no)"
echo

echo "--- exact prepare step from the workflow ---"
set -x
cp .env.example .env
sed -i 's/^CACHE_STORE=.*/CACHE_STORE=file/' .env
sed -i 's/^SESSION_DRIVER=.*/SESSION_DRIVER=file/' .env
sed -i 's/^QUEUE_CONNECTION=.*/QUEUE_CONNECTION=sync/' .env
sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/' .env
sed -i 's#^DB_DATABASE=.*#DB_DATABASE=database/database.sqlite#' .env
touch database/database.sqlite
php artisan key:generate --ansi --force
CODE=$?
set +x
echo "exit: $CODE"
exit $CODE
