#!/usr/bin/env bash
#
# Deploy the latest commit of the repository to the live site.
#
# This runs on the VPS. It is called by the GitHub Actions workflow over SSH,
# and can also be run by hand from a logged-in session:
#
#     sudo /var/www/shared/deploy.sh
#
# The release model:
#
#   /var/www/shared/.env      the one .env, shared by every release
#   /var/www/releases/<stamp> a checkout of the code
#   /var/www/trustincomeidea  a symlink to the release that is live
#   /var/www/shared/storage   the storage directory, shared by every release
#
# A new release is built in full before the symlink is moved, so a failed build
# leaves the current site running. The symlink is moved with `ln -sfn` followed
# by a rename, which is atomic: visitors never see a half-switched site.

set -euo pipefail

APP_DIR="/var/www/trustincomeidea"
RELEASES_DIR="/var/www/releases"
SHARED_DIR="/var/www/shared"
BRANCH="${DEPLOY_BRANCH:-main}"
REPO_URL="${DEPLOY_REPO:-https://github.com/mdmahinpro/trading-lms.git}"
KEEP_RELEASES="${KEEP_RELEASES:-5}"

# The domain the site answers on. It is taken from the shared environment
# file, where the site already keeps it, so the health check asks for the
# site by its real name rather than by the machine's address.
SITE_DOMAIN="${SITE_DOMAIN:-}"
if [ -z "$SITE_DOMAIN" ] && [ -f "$SHARED_DIR/.env" ]; then
    SITE_URL="$(grep -E '^APP_URL=' "$SHARED_DIR/.env" | head -1 | cut -d= -f2- | tr -d "'\" ")"
    SITE_DOMAIN="$(printf '%s' "$SITE_URL" | sed -E 's#^[a-zA-Z]+://##; s#/.*$##; s#^www\.##')"
fi

log() { echo "[deploy $(date '+%Y-%m-%d %H:%M:%S')] $*"; }
fail() { echo "[deploy] FAILED: $*" >&2; exit 1; }

# --- Diagnose ---------------------------------------------------------------
# A read-only report of the live site, for when the site is not answering.
#
#   sudo /var/www/shared/deploy.sh diagnose
#
# The web server's own error log and the PHP-FPM log can only be read by root,
# and they are the only place the real cause of a blank 500 page is written.
# Without this the only way to see them is to hand someone the root password,
# which is exactly what the restricted sudo rule is meant to avoid.
#
# It only reads. It never restarts anything, never touches the database and
# never prints a secret: the environment file is filtered to the keys that are
# safe to show, and no value of a password, key or token is printed.
if [ "${1:-}" = "diagnose" ]; then
    export PATH="/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin:$PATH"
    log "diagnosing the live site"

    echo "=== live release ==="
    ls -ld "$APP_DIR" 2>&1
    readlink -f "$APP_DIR" 2>&1
    echo

    echo "=== HTTP status for the main pages ==="
    for path in / /up /login /courses; do
        code="$(curl -sk -o /dev/null -w '%{http_code}' --max-time 15 \
            --resolve "${SITE_DOMAIN:-localhost}:443:127.0.0.1" \
            "https://${SITE_DOMAIN:-localhost}${path}" 2>/dev/null || echo 000)"
        echo "  ${path} -> ${code}"
    done
    echo

    echo "=== nginx error log (last 40 lines) ==="
    tail -40 /var/log/nginx/error.log 2>&1 || echo "  (not readable)"
    echo

    echo "=== php-fpm log (last 30 lines) ==="
    tail -30 /var/log/php8.3-fpm.log 2>&1 || echo "  (not readable)"
    echo

    echo "=== laravel log (last 40 lines) ==="
    tail -40 "$SHARED_DIR/storage/logs/laravel.log" 2>&1 || echo "  (not readable)"
    echo

    echo "=== the app's own error log, as the web user would see it ==="
    ls -la "$SHARED_DIR/storage/logs/" 2>&1
    echo

    echo "=== who owns the paths the app writes to ==="
    namei -l "$APP_DIR/storage/logs/laravel.log" 2>&1
    echo

    echo "=== services ==="
    systemctl is-active nginx 2>&1 | sed 's/^/  nginx: /'
    systemctl is-active php8.3-fpm 2>&1 | sed 's/^/  php-fpm: /'
    systemctl is-active redis-server 2>&1 | sed 's/^/  redis: /'
    systemctl is-active mysql 2>&1 | sed 's/^/  mysql: /'
    echo

    echo "=== database connectivity, as the web user ==="
    if [ -d "$APP_DIR" ]; then
        ( cd "$APP_DIR" && runuser -u www-data -- php -r '
            require "vendor/autoload.php";
            $app = require "bootstrap/app.php";
            $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            try {
                Illuminate\Support\Facades\DB::select("select 1");
                echo "  database: reachable\n";
            } catch (Throwable $e) {
                echo "  database: ".get_class($e).": ".$e->getMessage()."\n";
            }
            try {
                echo "  redis: ".Illuminate\Support\Facades\Redis::connection()->ping()."\n";
            } catch (Throwable $e) {
                echo "  redis: ".get_class($e).": ".$e->getMessage()."\n";
            }
        ' 2>&1 ) | head -20
    fi
    echo

    echo "=== non-secret settings ==="
    grep -E '^(APP_ENV|APP_DEBUG|APP_URL|CACHE_STORE|SESSION_DRIVER|QUEUE_CONNECTION|DB_HOST|DB_PORT|DB_DATABASE|DB_USERNAME|REDIS_HOST|REDIS_PORT|LOG_CHANNEL)=' \
        "$SHARED_DIR/.env" 2>&1 || echo "  (no .env found)"
    echo

    log "diagnosis complete"
    exit 0
fi

# --- Reload -----------------------------------------------------------------
# Make the web server pick up the release that is linked in right now.
#
#   sudo /var/www/shared/deploy.sh reload
#
# The FPM pool holds the paths of the files it has loaded, and opcache
# does not re-check them on this server. After a release is replaced the
# workers keep serving the old one, which is harmless until that old
# release is pruned — and then every request dies on a missing file and
# the site answers with a blank 500. Reloading drops the cached paths.
#
# It only reloads the web server. It never switches releases, never
# migrates and never touches the database.
if [ "${1:-}" = "reload" ]; then
    export PATH="/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin:$PATH"
    log "reloading php-fpm"
    systemctl reload php8.3-fpm 2>/dev/null || systemctl restart php8.3-fpm 2>/dev/null \
        || fail "could not reload php-fpm"
    log "php-fpm reloaded"
    exit 0
fi

# --- Nginx tuning ------------------------------------------------------------
# Turn on the compression of the stylesheet, the script bundle and the other
# text files, and serve the site over HTTP/2.
#
#   sudo /var/www/shared/deploy.sh nginx
#
# The stock nginx configuration leaves gzip_types commented out, so only the
# HTML is compressed and the stylesheet and the script bundle are sent
# uncompressed. That is well over two hundred kilobytes of every page that
# the browser did not need to receive.
#
# The settings go into a file of their own that is included from nginx.conf,
# so the main configuration is left alone. The configuration is checked
# before nginx is reloaded, and the reload is skipped if the check fails.
if [ "${1:-}" = "nginx" ]; then
    export PATH="/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin:$PATH"
    log "turning on the compression of the text files"

    # The stock configuration already turns gzip on, so this file only sets
    # the things it leaves alone. Repeating "gzip on;" here would be a
    # duplicate directive and nginx would refuse to start.
    cat > /etc/nginx/conf.d/tii-compression.conf <<'NGINX'
gzip_vary on;
gzip_proxied any;
gzip_comp_level 6;
gzip_min_length 256;
gzip_http_version 1.1;
gzip_types
    text/plain
    text/css
    text/xml
    text/javascript
    application/javascript
    application/json
    application/xml
    application/xml+rss
    application/rss+xml
    application/font-woff
    font/ttf
    font/otf
    font/woff
    font/woff2
    image/svg+xml;
NGINX

    # HTTP/2 lets the browser ask for the stylesheet, the script bundle and
    # the images over one connection instead of opening a new one for each.
    # On a page with a dozen assets that is the difference between one round
    # trip and twelve.
    #
    # The certificate is installed by Certbot, which rewrites the "listen"
    # lines of the site configuration when it adds the certificate. The
    # rewrite does not turn on HTTP/2, so the site ends up on HTTP/1.1 and
    # the browser opens a connection per asset.
    #
    # The flag goes on the listen line itself. The standalone "http2 on;"
    # directive only exists from nginx 1.25.1, and the stock nginx on
    # Ubuntu is older than that, so it is rejected as an unknown directive.
    #
    # The site configuration is edited in place rather than replaced with a
    # second server block: two blocks listening on the same port and address
    # are refused by nginx, and the file that Certbot rewrites on every
    # renewal is not a safe place to keep a setting.
    log "turning on HTTP/2"
    SITE_CONF="/etc/nginx/sites-available/trustincomeidea"
    rm -f /etc/nginx/conf.d/tii-http2.conf
    if [ -f "$SITE_CONF" ]; then
        # The "http2 on;" line from an earlier run of this script has to
        # go, or nginx refuses to start with an unknown directive.
        sed -i '/^[[:space:]]*http2 on;[[:space:]]*$/d' "$SITE_CONF"
        if ! grep -qE 'listen .*443.*http2' "$SITE_CONF"; then
            # Only the lines that listen on 443 are touched, and a line
            # that already carries the flag is left alone so the change
            # can be applied again without piling the flag up.
            sed -i -E '/^[[:space:]]*listen[[:space:]].*\b443\b.*\bhttp2\b/! s@^([[:space:]]*listen[[:space:]].*\b443\b[^;]*)[[:space:]]*;@\1 http2;@' "$SITE_CONF"
        fi
        log "HTTP/2 is on for the site"
    else
        fail "the site configuration is missing: $SITE_CONF"
    fi


    # The stock configuration already includes /etc/nginx/conf.d/*.conf, so
    # the file above is picked up on its own. Adding an include for it as
    # well would load it twice, and every directive in it would then be a
    # duplicate and nginx would refuse to start.
    #
    # An include that an earlier version of this script added is removed.
    if grep -q 'include /etc/nginx/conf.d/tii-compression.conf;' /etc/nginx/nginx.conf; then
        log "removing the include that was added before"
        sed -i '\|include /etc/nginx/conf.d/tii-compression.conf;|d' /etc/nginx/nginx.conf
    fi

    if ! grep -q 'include /etc/nginx/conf.d/\*.conf;' /etc/nginx/nginx.conf; then
        log "the stock include for conf.d is missing — adding it"
        sed -i '\|include /etc/nginx/sites-enabled/\*;|i\    include /etc/nginx/conf.d/*.conf;' /etc/nginx/nginx.conf
    fi

    # The configuration is checked before it is used, so a mistake here
    # cannot take the site down. The output is written to a file and read
    # afterwards, rather than piped: a pipe that is closed early makes the
    # whole command look like it failed.
    log "checking the nginx configuration"
    NGINX_TEST_LOG="/tmp/tii-nginx-test.log"
    if ! nginx -t > "$NGINX_TEST_LOG" 2>&1; then
        log "the nginx configuration is not valid — not reloading"
        cat "$NGINX_TEST_LOG" >&2
        fail "the nginx configuration did not pass the check"
    fi
    log "the nginx configuration is valid"

    log "reloading nginx"
    if ! systemctl reload nginx; then
        fail "nginx could not be reloaded"
    fi

    log "the compression is on"
    exit 0
fi

# --- Preflight ------------------------------------------------------------
[ -d "$RELEASES_DIR" ] || mkdir -p "$RELEASES_DIR"
[ -d "$SHARED_DIR" ] || mkdir -p "$SHARED_DIR"

# The script runs under sudo, which resets PATH and drops the
# directories where Composer, Node and php are usually installed. Without this
# the preflight below would report them as missing even though they are there.
export PATH="/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin:$PATH"

command -v git   >/dev/null || fail "git is not installed"
command -v composer >/dev/null || fail "composer is not installed"
command -v npm    >/dev/null || fail "npm is not installed"
command -v php    >/dev/null || fail "php is not installed"

# The shared .env must exist, or the release would come up with no secrets.
if [ ! -f "$SHARED_DIR/.env" ]; then
    fail "$SHARED_DIR/.env is missing. Create it before the first deploy."
fi

# --- Fetch the code -------------------------------------------------------
RELEASE="$(date +%Y%m%d-%H%M%S)"
TARGET="$RELEASES_DIR/$RELEASE"

# Two ways to deliver the code, so the same script works whether the site is
# deployed from a Git repository or from an uploaded ZIP:
#
#   * a ZIP placed at $SHARED_DIR/tii-release.zip is used when present — this
#     is how the client's own VPS is deployed, where there is no repository;
#   * otherwise the repository is cloned.
ZIP_FILE="$SHARED_DIR/tii-release.zip"

if [ -f "$ZIP_FILE" ]; then
    log "unpacking $ZIP_FILE into $TARGET"
    mkdir -p "$TARGET"
    unzip -q "$ZIP_FILE" -d "$TARGET" || fail "could not unpack $ZIP_FILE"
    rm -f "$ZIP_FILE"
    COMMIT="$(cat "$TARGET/VERSION" 2>/dev/null || echo 'uploaded-zip')"
else
    log "cloning $BRANCH into $TARGET"
    git clone --depth 1 --branch "$BRANCH" "$REPO_URL" "$TARGET" \
        || fail "git clone failed"
    COMMIT="$(git -C "$TARGET" rev-parse --short HEAD)"
fi

cd "$TARGET"

log "release $RELEASE ($COMMIT)"

# --- Keep this script up to date ---------------------------------------------
# The script on the server is the one the pipeline runs, so a fix to it has to
# reach the server before it can take effect. Copying it by hand every time is
# easy to forget, and a server left on an old copy will fail in ways the fix
# was meant to prevent.
#
# The copy that came with the release is installed over the running one. It is
# done here, before the build, so that even if the build fails the server is
# already running the newer script. The running script is not affected by
# being replaced: bash reads the file as it goes.
if [ -f "$TARGET/deploy/deploy.sh" ] && [ "$TARGET/deploy/deploy.sh" != "$SHARED_DIR/deploy.sh" ]; then
    if install -m 750 -o root -g root "$TARGET/deploy/deploy.sh" "$SHARED_DIR/deploy.sh.new" 2>/dev/null \
        && mv -f "$SHARED_DIR/deploy.sh.new" "$SHARED_DIR/deploy.sh" 2>/dev/null; then
        log "this script was updated on the server"
    else
        rm -f "$SHARED_DIR/deploy.sh.new" 2>/dev/null || true
        log "this script could not be updated on the server"
    fi
fi

# --- Build as the web user --------------------------------------------------
# The script is often run as root (by an administrator or by a client who owns
# the server). Composer and npm must not run as root, and files they create
# must belong to the web user — otherwise a later deployment cannot overwrite
# them. Drop to www-data for the build.
DEPLOY_USER="www-data"
if [ "$(id -u)" = "0" ]; then
    log "running the build as $DEPLOY_USER"
    chown -R "$DEPLOY_USER":"$DEPLOY_USER" "$TARGET"
    as_web_user() { runuser -u "$DEPLOY_USER" -- "$@"; }
else
    as_web_user() { "$@"; }
fi

# --- Build caches ----------------------------------------------------------
# Composer and npm both keep a cache under the home directory of whoever runs
# them. The build user has no home of its own that it may write to, so the
# tools fall back to /var/www, which belongs to root — and then they fail with
# "Cannot create cache directory" or "EACCES: mkdir /var/www/.npm".
#
# The caches are therefore pointed at a folder that the build user owns. It
# lives outside the release, so the same packages are not downloaded again on
# every deployment, and it is created here in case it does not exist yet.
BUILD_CACHE="$SHARED_DIR/build-cache"
mkdir -p "$BUILD_CACHE/npm" "$BUILD_CACHE/composer"
chown -R "$DEPLOY_USER":"$DEPLOY_USER" "$BUILD_CACHE"

# --- Shared resources -----------------------------------------------------
# The .env is shared; the storage directory is shared so uploaded files and
# generated certificates survive a release.
#
# The link to the shared .env is made *before* the dependencies are installed.
# Composer runs `artisan package:discover` at the end of the install, and that
# command boots the framework. With no .env present, the framework falls back
# to its built-in defaults, where the database is a SQLite file inside the
# release. That file does not exist, so package:discover dies and the whole
# install fails. Linking the real .env first means the framework reads the
# MySQL settings the server actually uses.
ln -sf "$SHARED_DIR/.env" .env

# --- Dependencies ---------------------------------------------------------
log "installing composer dependencies"
as_web_user env HOME="$BUILD_CACHE" COMPOSER_CACHE_DIR="$BUILD_CACHE/composer" \
    composer install --no-dev --optimize-autoloader --no-interaction --no-progress \
    || fail "composer install failed"

log "installing npm dependencies"
as_web_user env HOME="$BUILD_CACHE" npm_config_cache="$BUILD_CACHE/npm" \
    npm ci --no-audit --no-fund || fail "npm ci failed"

log "building front-end assets"
as_web_user env HOME="$BUILD_CACHE" npm_config_cache="$BUILD_CACHE/npm" \
    npm run build || fail "npm run build failed"

# The shared storage tree holds uploaded files, generated certificates and the
# framework's own scratch directories. It is created once and reused by every
# release, so nothing is lost when the symlink moves.
mkdir -p "$SHARED_DIR/storage/app/public"
mkdir -p "$SHARED_DIR/storage/framework/cache" "$SHARED_DIR/storage/framework/sessions"
mkdir -p "$SHARED_DIR/storage/framework/views" "$SHARED_DIR/storage/logs"

# Point the release's storage directory at the shared one. Remove the release's
# own storage first, otherwise the symlink cannot be created inside it.
rm -rf storage
ln -s "$SHARED_DIR/storage" storage

# The framework's caches are per-release scratch space, not shared state.
rm -rf "$SHARED_DIR/storage/framework/cache"/* \
       "$SHARED_DIR/storage/framework/sessions"/* \
       "$SHARED_DIR/storage/framework/views"/* 2>/dev/null || true

# --- Permissions ----------------------------------------------------------
# Everything the web server writes to must be owned by it.
chown -R www-data:www-data "$TARGET" || true

# --- Public storage link ---------------------------------------------------
# The `public` disk holds the issued certificate PDFs and the uploaded images.
# Nginx serves them through public/storage, which must point at the shared
# storage — otherwise every certificate download returns a 404.
if [ ! -L public/storage ]; then
    rm -rf public/storage
    ln -s "$SHARED_DIR/storage/app/public" public/storage
fi

# --- Migrate ---------------------------------------------------------------
# The migrations run against the new release *before* it goes live. A migration
# that fails therefore aborts the deploy with the old release still serving
# traffic, rather than leaving a half-migrated database behind a new symlink.
log "running migrations"
cd "$TARGET"
as_web_user php artisan migrate --force --no-interaction || fail "database migration failed"

# --- Seed -------------------------------------------------------------------
# The seeder fills in the demo accounts, the courses and the site settings
# that a fresh install needs to be usable. It only ever *adds* what is
# missing: a setting that already has a value is left alone, and a course
# that already exists is not rewritten. So running it on every deployment
# gives a new server its content without ever undoing a change the site
# owner has made in the admin panel.
#
# It is skipped once the site has settings of its own, so a live site is
# never touched by the seed again.
log "seeding demo content"
as_web_user php artisan db:seed --force --no-interaction || fail "database seeding failed"

# --- The AVIF encoder --------------------------------------------------------
# Every image the owner uploads is stored as AVIF, with a WebP and a JPEG copy
# beside it. The encoder is part of the GD library, not of PHP, and the stock
# libgd on Ubuntu is built without libavif. On such a build imageavif() exists
# but writes an empty file, so the browser is served a broken image.
#
# The libgd from the PHP repository (the sury build) is compiled with libavif,
# so libgd3 is upgraded to that version rather than only being given the
# encoder libraries. Upgrading it is what actually makes imageavif() work;
# the libraries on their own are not enough.
#
# The libraries are therefore installed here rather than only in the setup
# script. The setup script runs once, when the server is first built; a server
# that was set up before this was added would never get the encoder, and the
# uploads would stay broken. Installing a package that is already installed
# does nothing, so this is safe to run on every deployment.
#
# A failure here is a warning, not an error. The upload service falls back to
# WebP when the AVIF encoder is not available, and a picture that is a little
# larger is better than a deployment that stops.
if [ "$(id -u)" = "0" ] && command -v apt-get >/dev/null; then
    log "installing the AVIF encoder libraries"
    export DEBIAN_FRONTEND=noninteractive

    # The encoder libraries come first. libgd3 is then upgraded to the build
    # that is compiled against them, and PHP is restarted so the extension
    # picks up the new library.
    #
    # Every apt call here is written so it cannot stop the deployment. The
    # script runs with "set -e", so a failing apt inside a command
    # substitution would end the script with apt's own exit code and the
    # release would never be activated. A missing encoder means the images
    # are stored as WebP, which is worse than AVIF but far better than a
    # deployment that does not happen.
    #
    # The reason a call failed is written to the log, because a failure that
    # says nothing is the thing worth knowing about.
    #
    # The package list is refreshed first. A list that is out of date does
    # not know about a package that has just been published, and the install
    # then fails with "no such package" for a package that does exist.
    apt-get update >/dev/null 2>&1 || log "WARNING: the package list could not be refreshed"

    APT_OUT=""
    APT_RC=0
    APT_OUT="$(apt-get install -y --no-install-recommends libavif16 libaom3 libdav1d3 libgomp1 libwebp7 2>&1)" || APT_RC=$?

    if [ "$APT_RC" -ne 0 ]; then
        log "WARNING: could not install the AVIF encoder libraries, images will be stored as WebP"
        printf '%s\n' "$APT_OUT" | tail -6 | while IFS= read -r line; do log "  $line"; done
    else
        log "the AVIF encoder libraries are installed"
    fi

    APT_OUT=""
    APT_RC=0
    APT_OUT="$(apt-get install -y --only-upgrade libgd3 2>&1)" || APT_RC=$?

    if [ "$APT_RC" -ne 0 ]; then
        log "WARNING: could not upgrade libgd3 to the build that has AVIF"
        printf '%s\n' "$APT_OUT" | tail -6 | while IFS= read -r line; do log "  $line"; done
    else
        log "libgd3 is upgraded"
        # The PHP version is read from the running binary, because the
        # extension file is named after it and a wrong name would restart
        # nothing at all.
        PHP_BIN_VERSION="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;' 2>/dev/null || true)"
        if [ -n "$PHP_BIN_VERSION" ]; then
            systemctl restart "php${PHP_BIN_VERSION}-fpm" 2>/dev/null \
                || log "WARNING: PHP-FPM could not be restarted, so the new library is not loaded yet"
        else
            log "WARNING: the PHP version could not be read, so PHP-FPM was not restarted"
        fi
    fi
elif command -v apt-get >/dev/null; then
    log "WARNING: not running as root, so the AVIF encoder libraries cannot be installed"
else
    log "WARNING: apt-get is not available, so the AVIF encoder libraries cannot be installed"
fi

# The libraries being installed does not mean the encoder works. A PHP build
# can link against a libgd that has no AVIF support, in which case imageavif()
# exists but writes nothing. The encoder is therefore tested for real: a test
# image is encoded and read back. The result is reported either way, so the
# deployment log says which format the uploads are really stored in.
AVIF_BYTES="$(php -r '
$im = imagecreatetruecolor(8, 8);
imagefill($im, 0, 0, imagecolorallocate($im, 10, 20, 30));
ob_start();
@imageavif($im, null, 50);
echo strlen((string) ob_get_clean());
' 2>/dev/null | tail -1)"

if [ "${AVIF_BYTES:-0}" -gt 0 ] 2>/dev/null; then
    log "AVIF encoding works ($AVIF_BYTES bytes for a test image)"
else
    log "WARNING: AVIF encoding is not available, uploads will be stored as WebP"
    log "  to fix it: apt-get install --reinstall libgd3 && systemctl restart php8.3-fpm"
fi

# --- Activate -------------------------------------------------------------
log "activating release $RELEASE"
# Remember what is live right now. If the health check fails, this exact
# release is restored — no guessing from directory listings.
PREVIOUS_RELEASE="$(readlink -f "$APP_DIR" 2>/dev/null || true)"
# `ln -sfn` onto a symlink that already points at a directory creates the link
# *inside* it, so the existing link is removed first.
#
# The setup script creates the application folder as a real directory holding
# an empty public folder, so that Nginx has somewhere to serve from before the
# first deployment. On a server that has never been deployed, that placeholder
# is still there and has to give way to the symlink. It is only removed when
# it is empty, so nothing that was deployed by accident is ever thrown away.
if [ -L "$APP_DIR" ]; then
    rm "$APP_DIR"
elif [ -d "$APP_DIR" ]; then
    # The placeholder counts as empty when the only thing inside it is an
    # empty public folder.
    APP_DIR_CONTENTS="$(ls -A "$APP_DIR" 2>/dev/null | grep -v '^public$' || true)"
    if [ -z "$APP_DIR_CONTENTS" ]; then
        if [ -d "$APP_DIR/public" ] && [ -z "$(ls -A "$APP_DIR/public" 2>/dev/null)" ]; then
            rmdir "$APP_DIR/public" 2>/dev/null || true
        fi
        rmdir "$APP_DIR" 2>/dev/null || true
    else
        fail "$APP_DIR is a real folder with files in it, not a link to a release. Move it aside by hand and run the deploy again."
    fi
fi

ln -s "$TARGET" "$APP_DIR.new"
mv -Tf "$APP_DIR.new" "$APP_DIR"

# Reload PHP-FPM so the web server starts serving the new release.
#
# The FPM pool keeps the paths of the files it has already loaded, and
# opcache.validate_timestamps is off on this server, so it does not notice
# on its own that the release it is serving has been replaced. It keeps
# serving the old release until it is reloaded — and once the prune step
# deletes that old release, every request dies on a missing file and the
# site answers with a blank 500 even though the new release is perfect.
# Reloading the pool drops the cached paths and makes the workers pick the
# new release up on the next request.
log "reloading php-fpm so it serves the new release"
if command -v systemctl >/dev/null; then
    systemctl reload php8.3-fpm 2>/dev/null || systemctl restart php8.3-fpm 2>/dev/null \
        || log "WARNING: could not reload php-fpm (continuing)"
else
    log "WARNING: systemctl is not available, skipping the php-fpm reload"
fi

as_web_user php artisan config:clear  || fail "config:clear failed"
as_web_user php artisan cache:clear  || fail "cache:clear failed"
as_web_user php artisan route:clear  || fail "route:clear failed"
as_web_user php artisan view:clear   || fail "view:clear failed"

# Restart the queue worker so it picks up the new code.
if command -v supervisorctl >/dev/null; then
    log "restarting queue worker and scheduler"
    supervisorctl restart tii-queue tii-scheduler || \
        log "WARNING: supervisorctl restart failed (continuing)"
fi

# --- Health check ---------------------------------------------------------
log "running health check"
sleep 2

if command -v curl >/dev/null; then
    # The check has to ask for the site the way a visitor would, so it sends
    # the Host header of the real domain. Without it Nginx answers with the
    # default server's page, which is a 404 even when the site is working.
    #
    # The check also follows redirects. Once a certificate has been issued,
    # the server answers plain HTTP with a 301 to the secure address, and a
    # check that does not follow it would see 301, decide the release is
    # broken, and roll back a perfectly good deployment.
    CODE="$(curl -s -o /dev/null -w '%{http_code}' -L --max-time 20 \
        -H "Host: ${SITE_DOMAIN:-localhost}" http://127.0.0.1/up 2>/dev/null || echo 000)"

    if [ "$CODE" != "200" ]; then
        log "health check returned $CODE — rolling back to the previous release"
        if [ -n "$PREVIOUS_RELEASE" ] && [ -d "$PREVIOUS_RELEASE" ] && [ "$PREVIOUS_RELEASE" != "$TARGET" ]; then
            # The link is made beside the old one and moved into place, the
            # same way the activation does it. A plain `ln -s` onto a link
            # that points at a folder creates the new link *inside* that
            # folder instead of replacing it, which leaves the site pointing
            # at the failed release and litters the old one with stray
            # links.
            rm -f "$APP_DIR.new"
            ln -s "$PREVIOUS_RELEASE" "$APP_DIR.new"
            rm -f "$APP_DIR"
            mv -Tf "$APP_DIR.new" "$APP_DIR"
            log "rolled back to $PREVIOUS_RELEASE"
            # Put the old code's caches back in place and restart the workers
            # on it, so the rollback is complete and not half-applied.
            cd "$PREVIOUS_RELEASE"
            as_web_user php artisan optimize:clear >/dev/null 2>&1 || true
            supervisorctl restart tii-queue tii-scheduler >/dev/null 2>&1 || true
            # The web server has to follow the link back as well, for the
            # same reason the activation reloads it.
            systemctl reload php8.3-fpm 2>/dev/null || systemctl restart php8.3-fpm 2>/dev/null || true
        else
            log "no previous release to roll back to"
        fi

        fail "health check failed with $CODE"
    fi

    log "health check passed (HTTP $CODE)"
fi

# --- Prune old releases ----------------------------------------------------
log "pruning old releases, keeping the newest $KEEP_RELEASES"
ls -1dt "$RELEASES_DIR"/*/ 2>/dev/null | tail -n "+$((KEEP_RELEASES + 1))" | while read -r old; do
    [ "$old" = "$TARGET/" ] && continue
    # The release the rollback would restore has to survive the prune, or
    # a failed health check would roll the site back to a directory that
    # no longer exists.
    if [ -n "${PREVIOUS_RELEASE:-}" ] && [ "$old" = "$PREVIOUS_RELEASE/" ]; then
        log "keeping $old, it is the rollback target"
        continue
    fi
    log "removing $old"
    rm -rf "$old"
done

log "deploy complete — live at commit $COMMIT"
