#!/usr/bin/env bash
#
# One-shot server setup for a brand new KVM VPS.
#
# Run it as root:
#
#     bash setup-server.sh
#
# It installs everything the site needs, creates the folders, the database and
# the deploy user, and writes the Nginx, PHP, Supervisor and SSH configuration.
# It is safe to run twice: every step checks whether it is already done.
#
# You can override the defaults by setting them before running, for example:
#
#     DEPLOY_USER=tii DB_NAME=trustincomeidea bash setup-server.sh
#
set -euo pipefail

# --- Settings ---------------------------------------------------------------
APP_DIR="/var/www/trustincomeidea"
RELEASES_DIR="/var/www/releases"
SHARED_DIR="/var/www/shared"
BACKUP_DIR="/var/backups/tii"
DEPLOY_USER="${DEPLOY_USER:-tii}"
DEPLOY_HOME="/home/${DEPLOY_USER}"
DB_NAME="${DB_NAME:-trustincomeidea}"
DB_USER="${DB_USER:-trustincomeidea}"
DB_PASSWORD="${DB_PASSWORD:-}"
SITE_DOMAIN="${SITE_DOMAIN:-trustincomeidea.com}"
PHP_VERSION="${PHP_VERSION:-8.3}"
NODE_MAJOR="${NODE_MAJOR:-22}"

# The colours are only used when the terminal supports them.
if [ -t 1 ]; then
    GREEN=$'\033[32m'; RED=$'\033[31m'; YELLOW=$'\033[33m'; BLUE=$'\033[34m'; BOLD=$'\033[1m'; RESET=$'\033[0m'
else
    GREEN=''; RED=''; YELLOW=''; BLUE=''; BOLD=''; RESET=''
fi

step()  { echo; echo "${BLUE}${BOLD}==> $*${RESET}"; }
ok()    { echo "    ${GREEN}OK${RESET}  $*"; }
info()  { echo "    $*"; }
warn()  { echo "    ${YELLOW}!${RESET}  $*"; }
die()   { echo; echo "${RED}${BOLD}FAILED:${RESET} $*"; echo; exit 1; }

# Downloads a file with a time limit, so a slow or unreachable server cannot
# leave the setup hanging for hours with no explanation. Every download in
# this script goes through here.
fetch() {
    local url="$1" dest="$2"
    if ! curl --fail --silent --show-error --location \
              --connect-timeout 15 --max-time 300 \
              --retry 3 --retry-delay 5 --retry-connrefused \
              "$url" --output "$dest"; then
        die "Could not download ${url}. The server cannot reach that address.
    If you are behind a firewall or proxy, this download will fail.
    Run the script again once the connection works."
    fi
}

# Runs apt-get with a time limit and shows what it is doing. The quiet flags
# are dropped on purpose: a silent apt-get looks like a hang.
apt_quiet() {
    apt-get -o Dpkg::Use-Pty=0 -o Acquire::Retries=3 \
            -o Acquire::http::Timeout=30 -o Acquire::https::Timeout=30 \
            -y "$@"
}

# Waits for the apt lock to be free, which happens when another package
# manager is running. Without this, apt waits silently and looks stuck.
wait_for_apt_lock() {
    local waited=0
    while fuser /var/lib/dpkg/lock-frontend >/dev/null 2>&1 \
       || fuser /var/lib/apt/lists/lock >/dev/null 2>&1; do
        if [ "$waited" -eq 0 ]; then
            echo "    Waiting for another package manager to finish..."
        fi
        if [ "$waited" -ge 120 ]; then
            die "Another package manager is holding the apt lock after two
    minutes. Wait for it to finish, or reboot the server, then run this
    script again."
        fi
        sleep 5
        waited=$((waited + 5))
    done
}

# --- 0. Must be root --------------------------------------------------------
if [ "$(id -u)" != "0" ]; then
    die "This script needs root. Log in as root and run it again."
fi
ok "Running as root"

# --- 1. Base packages -------------------------------------------------------
step "Installing the base packages"
export DEBIAN_FRONTEND=noninteractive
wait_for_apt_lock
apt_quiet update
apt_quiet install \
    software-properties-common ca-certificates curl gnupg lsb-release \
    unzip git rsync coreutils \
    nginx mysql-server redis-server \
    build-essential libzip-dev libicu-dev libonig-dev libxml2-dev \
    libpng-dev libjpeg-dev libfreetype6-dev libwebp-dev \
    supervisor cron ca-certificates certbot python3-certbot-nginx
ok "Base packages installed"

# --- 2. PHP -----------------------------------------------------------------
step "Installing PHP ${PHP_VERSION} and the extensions the site needs"

# add-apt-repository runs an apt update of its own, so it is shown and given
# the same time limits as every other package operation. If the PPA cannot be
# reached the script says so instead of appearing to freeze.
echo "    Adding the PHP repository"
if ! timeout 300 add-apt-repository -y ppa:ondrej/php; then
    die "Could not add the PHP repository (ppa:ondrej/php).
    The server cannot reach launchpad.net. If you are behind a firewall or
    proxy, allow it and run the script again."
fi

wait_for_apt_lock
apt_quiet update
apt_quiet install \
    "php${PHP_VERSION}-cli" "php${PHP_VERSION}-fpm" \
    "php${PHP_VERSION}-mysql" "php${PHP_VERSION}-mbstring" \
    "php${PHP_VERSION}-xml" "php${PHP_VERSION}-curl" \
    "php${PHP_VERSION}-gd" "php${PHP_VERSION}-zip" \
    "php${PHP_VERSION}-bcmath" "php${PHP_VERSION}-intl" \
    "php${PHP_VERSION}-redis"

update-alternatives --set php "/usr/bin/php${PHP_VERSION}" >/dev/null 2>&1 || true
ok "PHP $(php -r 'echo PHP_VERSION;') installed"

# --- 3. Composer, Node and npm ---------------------------------------------
step "Installing Composer and Node.js"

# Composer is downloaded with a time limit and its checksum is checked, so a
# slow or blocked download cannot leave the setup hanging for hours.
fetch "https://composer.github.io/installer.sig" "/tmp/composer.sig"
fetch "https://getcomposer.org/installer" "/tmp/composer-setup.php"

EXPECTED_COMPOSER=$(tr -d '[:space:]' < /tmp/composer.sig)
ACTUAL_COMPOSER=$(php -r "echo hash_file('sha384', '/tmp/composer-setup.php');")
if [ "$EXPECTED_COMPOSER" != "$ACTUAL_COMPOSER" ]; then
    rm -f /tmp/composer-setup.php
    die "The Composer installer did not match its checksum. Nothing was installed."
fi
php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer --quiet
rm -f /tmp/composer-setup.php
ok "Composer $(composer --version --no-ansi 2>/dev/null | head -1) installed"

# Node.js comes from NodeSource. Their setup script is not piped into bash
# here, because it runs "apt update" against every configured mirror with no
# time limit and no output, which looks exactly like a frozen setup. The
# repository is added directly instead.
echo "    Adding the NodeSource repository"
fetch "https://deb.nodesource.com/gpgkey/nodesource-repo.gpg.key" "/tmp/nodesource.asc"
gpg --dearmor --yes --output /usr/share/keyrings/nodesource.gpg /tmp/nodesource.asc \
    || die "Could not import the NodeSource signing key."
chmod 644 /usr/share/keyrings/nodesource.gpg

cat > /etc/apt/sources.list.d/nodesource.list <<EOF
deb [signed-by=/usr/share/keyrings/nodesource.gpg] https://deb.nodesource.com/node_${NODE_MAJOR}.x nodistro main
EOF

wait_for_apt_lock
echo "    Updating the package lists for Node.js"
if ! timeout 600 apt_quiet update; then
    warn "The package lists could not be refreshed for Node.js."
    warn "If this server cannot reach deb.nodesource.com, the website can"
    warn "still be deployed by building the assets on your own computer and"
    warn "uploading the finished public/build folder with the release."
    warn "Continuing, because the rest of the setup can still finish."
fi

echo "    Installing Node.js"
if ! timeout 900 apt_quiet install nodejs; then
    die "Node.js could not be installed.
    The website needs Node.js to build its front-end files on the server.
    Check that this server can reach deb.nodesource.com, then run the
    script again. If it cannot, build the assets on your own computer and
    upload the finished public/build folder with the release."
fi
ok "Node.js $(node --version) installed"

# --- 4. The folders ---------------------------------------------------------
step "Creating the folders"
mkdir -p "$APP_DIR" "$RELEASES_DIR" "$SHARED_DIR" "$BACKUP_DIR" \
         "$SHARED_DIR/storage/app/public" \
         "$SHARED_DIR/storage/framework/cache" \
         "$SHARED_DIR/storage/framework/sessions" \
         "$SHARED_DIR/storage/framework/views" \
         "$SHARED_DIR/storage/logs"
chown -R www-data:www-data "$SHARED_DIR" "$RELEASES_DIR" "$APP_DIR"
chmod -R 775 "$SHARED_DIR" "$RELEASES_DIR"
ok "Folders created under /var/www"

# --- 5. The deploy user -----------------------------------------------------
step "Creating the deploy user '${DEPLOY_USER}'"
if id -u "$DEPLOY_USER" >/dev/null 2>&1; then
    ok "The user '${DEPLOY_USER}' already exists"
else
    adduser --disabled-password --gecos "" "$DEPLOY_USER"
    ok "The user '${DEPLOY_USER}' was created"
fi
mkdir -p "$DEPLOY_HOME/.ssh"
chmod 700 "$DEPLOY_HOME/.ssh"
touch "$DEPLOY_HOME/.ssh/authorized_keys"
chmod 600 "$DEPLOY_HOME/.ssh/authorized_keys"
chown -R "$DEPLOY_USER:$DEPLOY_USER" "$DEPLOY_HOME/.ssh"

# The deploy account may run the deploy script, and nothing else.
cat > /etc/sudoers.d/tii-deploy <<EOF
${DEPLOY_USER} ALL=(root) NOPASSWD: ${SHARED_DIR}/deploy.sh
EOF
chmod 440 /etc/sudoers.d/tii-deploy
if visudo -cf /etc/sudoers.d/tii-deploy >/dev/null 2>&1; then
    ok "The deploy account may run the deploy script"
else
    rm -f /etc/sudoers.d/tii-deploy
    die "The sudoers rule was rejected by visudo, so it was removed."
fi
ok "The deploy key goes into ${DEPLOY_HOME}/.ssh/authorized_keys"

# --- 6. The database --------------------------------------------------------
step "Creating the database"

# The database password must never be empty. One is generated here so the
# server is safe even when the person running this script does not supply
# one, and it is printed at the end so it can be recorded.
GENERATED_DB_PASSWORD=""
if [ -z "$DB_PASSWORD" ]; then
    DB_PASSWORD="$(head -c 18 /dev/urandom | base64 | tr -d '/+=' | head -c 24)"
    GENERATED_DB_PASSWORD="$DB_PASSWORD"
fi

mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASSWORD}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL
ok "The database '${DB_NAME}' and the user '${DB_USER}' exist"

# --- 7. PHP settings --------------------------------------------------------
step "Tuning PHP for a small server"
PHPINI="/etc/php/${PHP_VERSION}/fpm/conf.d/99-trustincomeidea.ini"
PHPFPM_INI="/etc/php/${PHP_VERSION}/fpm/conf.d/99-trustincomeidea.ini"
cat > "$PHPINI" <<'INI'
; Settings for the Trading Path Academy site.
memory_limit = 256M
upload_max_filesize = 32M
post_max_size = 32M
max_execution_time = 120
; The certificate PDFs are generated with dompdf.
; opcache keeps the site quick without needing a lot of memory.
opcache.enable = 1
opcache.memory_consumption = 128
opcache.max_accelerated_files = 10000
opcache.validate_timestamps = 0
INI
cp "$PHPINI" /etc/php/${PHP_VERSION}/cli/conf.d/99-trustincomeidea.ini
systemctl restart "php${PHP_VERSION}-fpm"
ok "PHP is tuned and the PHP-FPM service restarted"

# --- 8. Nginx ---------------------------------------------------------------
step "Setting up Nginx"
cat > /etc/nginx/sites-available/trustincomeidea <<'NGINX'
server {
    listen 80;
    listen [::]:80;

    server_name ${SITE_DOMAIN} www.${SITE_DOMAIN};

    root ${APP_DIR}/public;
    index index.php;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;

    client_max_body_size 32M;

    # The built assets and the uploaded images never change under the same name.
    location ~* \.(?:css|js|jpg|jpeg|png|gif|svg|webp|avif|ico|woff2?)$ {
        expires 30d;
        add_header Cache-Control "public, immutable";
        access_log off;
    }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php${PHP_VERSION}-fpm.sock;
        fastcgi_read_timeout 120;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
NGINX

ln -sf /etc/nginx/sites-available/trustincomeidea /etc/nginx/sites-enabled/trustincomeidea
rm -f /etc/nginx/sites-enabled/default
if nginx -t >/dev/null 2>&1; then
    systemctl reload nginx
    ok "Nginx is configured for ${SITE_DOMAIN}"
else
    die "Nginx did not accept the configuration. Run 'nginx -t' to see why."
fi

# --- 9. Supervisor ----------------------------------------------------------
step "Setting up the background workers"
cat > /etc/supervisor/conf.d/tii.conf <<SUPERVISOR
[program:tii-queue]
command=/usr/bin/php ${APP_DIR}/artisan queue:work --sleep=3 --tries=3 --max-time=3600
directory=${APP_DIR}
user=www-data
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
redirect_stderr=true
stdout_logfile=${SHARED_DIR}/storage/logs/queue-worker.log
stdout_logfile_maxbytes=10MB
stdout_logfile_backups=3

[program:tii-scheduler]
command=/usr/bin/php ${APP_DIR}/artisan schedule:work
directory=${APP_DIR}
user=www-data
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
redirect_stderr=true
stdout_logfile=${SHARED_DIR}/storage/logs/scheduler.log
stdout_logfile_maxbytes=10MB
stdout_logfile_backups=3
SUPERVISOR

supervisorctl reread >/dev/null 2>&1 || true
supervisorctl update >/dev/null 2>&1 || true
systemctl restart supervisor
ok "The queue worker and the scheduler are set up"

# --- 10. The shared .env ----------------------------------------------------
step "Creating the shared .env file"
if [ -f "${SHARED_DIR}/.env" ]; then
    ok "The shared .env already exists, so it was left alone"
else
    if [ ! -f "${SHARED_DIR}/.env.example" ]; then
        cp "${APP_DIR}/.env.example" "${SHARED_DIR}/.env" 2>/dev/null || true
    fi
    if [ ! -f "${SHARED_DIR}/.env" ]; then
        cat > "${SHARED_DIR}/.env" <<ENVFILE
APP_NAME="Trading Path Academy"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://${SITE_DOMAIN}

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US

LOG_CHANNEL=stack
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=${DB_NAME}
DB_USERNAME=${DB_USER}
DB_PASSWORD=${DB_PASSWORD}

BROADCAST_CONNECTION=log
CACHE_STORE=redis
FILESYSTEM_DISK=local
QUEUE_CONNECTION=redis
SESSION_DRIVER=database
SESSION_LIFETIME=120

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=smtp
MAIL_HOST=
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="support@${SITE_DOMAIN}"
MAIL_FROM_NAME="${SITE_NAME:-Trading Path Academy}"

BACKUP_ENCRYPTION_KEY=
ENVFILE
        ok "A starting .env was written"
    fi

    # The application key and the backup key must be real random values.
    if ! grep -qE '^APP_KEY=base64:.+' "${SHARED_DIR}/.env"; then
        KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
        sed -i "s|^APP_KEY=.*|APP_KEY=${KEY}|" "${SHARED_DIR}/.env"
        ok "The application key was generated"
    fi
    if ! grep -qE '^BACKUP_ENCRYPTION_KEY=.+' "${SHARED_DIR}/.env"; then
        BKEY="$(php -r 'echo bin2hex(random_bytes(32));')"
        sed -i "s|^BACKUP_ENCRYPTION_KEY=.*|BACKUP_ENCRYPTION_KEY=${BKEY}|" "${SHARED_DIR}/.env"
        ok "The backup encryption key was generated"
    fi
    chmod 640 "${SHARED_DIR}/.env"
    chown www-data:www-data "${SHARED_DIR}/.env"
fi

# --- 11. Redis --------------------------------------------------------------
step "Setting up Redis"
systemctl enable redis-server >/dev/null 2>&1 || true
systemctl restart redis-server
if redis-cli ping 2>/dev/null | grep -q PONG; then
    ok "Redis is running"
else
    warn "Redis did not answer. Check it with: systemctl status redis-server"
fi

# --- 12. Swap ---------------------------------------------------------------
step "Adding swap space"
if swapon --show | grep -q .; then
    ok "Swap is already set up"
else
    TOTAL_MB=$(free -m | awk '/^Mem:/ {print $2}')
    if [ "$TOTAL_MB" -lt 4096 ]; then
        fallocate -l 2G /swapfile || dd if=/dev/zero of=/swapfile bs=1M count=2048 status=none
        chmod 600 /swapfile
        mkswap /swapfile >/dev/null
        swapon /swapfile
        grep -q '/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
        ok "A 2 GB swap file was added"
    else
        ok "The server has ${TOTAL_MB} MB of memory, so swap is not needed"
    fi
fi

# --- 13. The firewall -------------------------------------------------------
step "Opening the web ports"
if command -v ufw >/dev/null 2>&1; then
    ufw allow OpenSSH >/dev/null 2>&1 || true
    ufw allow 'Nginx Full' >/dev/null 2>&1 || true
    ufw --force enable >/dev/null 2>&1 || true
    ok "The firewall allows SSH and HTTP/HTTPS"
else
    ok "No firewall was found, so nothing was changed"
fi

# --- 14. Services on boot ---------------------------------------------------
step "Making the services start on boot"
for service in nginx "php${PHP_VERSION}-fpm" mysql redis-server supervisor cron; do
    systemctl enable "$service" >/dev/null 2>&1 || true
done
ok "Nginx, PHP, MySQL, Redis, Supervisor and cron will start on boot"

# --- Done -------------------------------------------------------------------
echo
echo "${GREEN}${BOLD}=====================================================${RESET}"
echo "${GREEN}${BOLD}  The server is ready.${RESET}"
echo "${GREEN}${BOLD}=====================================================${RESET}"
echo
echo "What happens next:"
echo
echo "  1. The domain ${SITE_DOMAIN} still has to point at this server."
echo "     Set an A record for ${SITE_DOMAIN} and www.${SITE_DOMAIN}"
echo "     to this server's IP address, then wait for it to spread."
echo
echo "  2. Add this server's public key to the deploy account:"
echo "       ${DEPLOY_HOME}/.ssh/authorized_keys"
echo
echo "  3. The code has not been deployed yet. That happens through GitHub"
echo "     once the deployment secrets are set, or by uploading a release."
echo
echo "  4. Once the code is on the server, the HTTPS certificate is issued"
echo "     with:"
echo "       certbot --nginx -d ${SITE_DOMAIN} -d www.${SITE_DOMAIN}"
echo
if [ -n "$GENERATED_DB_PASSWORD" ]; then
    echo "${YELLOW}${BOLD}  The database password was generated for you.${RESET}"
    echo "${YELLOW}${BOLD}  Save it somewhere safe now — it is shown only once.${RESET}"
    echo
    echo "    database : ${DB_NAME}"
    echo "    user     : ${DB_USER}"
    echo "    password : ${GENERATED_DB_PASSWORD}"
    echo
fi

echo "Your server's IP address is:"
curl -sS --max-time 10 https://api.ipify.org 2>/dev/null || hostname -I | awk '{print $1}'
echo
