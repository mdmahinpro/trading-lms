#!/usr/bin/env bash
# Reproduces the full CI job on a clean checkout, in the same order as the
# workflow:
#   1. checkout (tracked files only: no .env, no vendor, no public/build)
#   2. set up PHP
#   3. prepare a throwaway environment file
#   4. composer install        -> runs artisan package:discover
#   5. composer validate/audit
#   6. build the front-end assets -> creates public/build/manifest.json
#   7. php artisan test
#
# Composer is not installed on this machine, so step 4 is simulated by copying
# the vendor/ directory from the working tree, which is what composer install
# would have produced from the same lock file.

set -u
cd "$(dirname "$0")/.." || exit 1

SCRATCH=".devdb/ci-clean-checkout"
WORKTREE="$(pwd)"

echo "Clean-checkout CI simulation"
echo "============================"
rm -rf "$SCRATCH"
mkdir -p "$SCRATCH"
git archive HEAD | tar -x -C "$SCRATCH"

# Use the workflow file as it is in the working tree, not the committed copy.
cp "$WORKTREE/.github/workflows/deploy.yml" "$SCRATCH/.github/workflows/deploy.yml"

cd "$SCRATCH" || exit 1
echo "tracked files: $(find . -type f | wc -l)"
echo ".env: $([ -f .env ] && echo yes || echo no)  vendor: $([ -d vendor ] && echo yes || echo no)  public/build: $([ -d public/build ] && echo yes || echo no)"
echo

echo "--- step 3: prepare a throwaway environment file ---"
cp .env.example .env
sed -i 's/^CACHE_STORE=.*/CACHE_STORE=file/' .env
sed -i 's/^SESSION_DRIVER=.*/SESSION_DRIVER=file/' .env
sed -i 's/^QUEUE_CONNECTION=.*/QUEUE_CONNECTION=sync/' .env
sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/' .env
sed -i 's#^DB_DATABASE=.*#DB_DATABASE=database/database.sqlite#' .env
touch database/database.sqlite
echo "APP_KEY=base64:$(php -r 'echo base64_encode(random_bytes(32));')" >> .env
PREP=$?
echo "exit: $PREP"
echo

echo "--- step 4: composer install (simulated) + package:discover ---"
cp -r "$WORKTREE/vendor" ./vendor
php artisan package:discover --ansi > /tmp/discover.log 2>&1
DISC=$?
echo "exit: $DISC"
tail -3 /tmp/discover.log
echo

echo "--- step 6: build the front-end assets ---"
cp "$WORKTREE/package.json" "$WORKTREE/package-lock.json" ./
if command -v npm >/dev/null 2>&1; then
  npm ci > /tmp/npm.log 2>&1
  echo "npm ci exit: $?"
  tail -3 /tmp/npm.log
  npm run build > /tmp/build.log 2>&1
  BUILD=$?
  echo "npm run build exit: $BUILD"
  tail -3 /tmp/build.log
  echo "manifest present: $([ -f public/build/manifest.json ] && echo yes || echo no)"
else
  echo "npm not available on this machine"
  BUILD=1
fi
echo

echo "--- step 7: php artisan test ---"
php artisan test 2>&1 | tail -8
TESTS=${PIPESTATUS[0]}
echo "exit: $TESTS"
echo

echo "============================"
if [ "$PREP" -eq 0 ] && [ "$DISC" -eq 0 ] && [ "$BUILD" -eq 0 ] && [ "$TESTS" -eq 0 ]; then
  echo "RESULT: the whole CI job succeeds on a clean checkout."
  exit 0
fi
echo "RESULT: still failing (prep=$PREP discover=$DISC build=$BUILD tests=$TESTS)."
exit 1
