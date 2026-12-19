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

# The file that holds the output of the step that is running. It is kept so
# that a failure can show the client what the step actually printed.
LAST_LOG="/tmp/tii-setup-step.log"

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
#
# The progress bar is left on while the file comes down, so the client can
# see the download moving instead of a silent line.
fetch() {
    local url="$1" dest="$2"
    echo "    Downloading ${url}"
    if ! curl --fail --show-error --location \
              --connect-timeout 15 --max-time 300 \
              --retry 3 --retry-delay 5 --retry-connrefused \
              --progress-bar \
              "$url" --output "$dest"; then
        die "Could not download ${url}. The server cannot reach that address.
    If you are behind a firewall or proxy, this download will fail.
    Run the script again once the connection works."
    fi
    echo
    ok "Downloaded ${url}"
}

# The same download, but a failure does not end the script. It is used for
# the files that are helpful but not required, so one missing file does not
# throw away everything the script has already done.
try_fetch() {
    local url="$1" dest="$2"
    echo "    Downloading ${url}"
    if ! curl --fail --silent --show-error --location \
              --connect-timeout 15 --max-time 300 \
              --retry 3 --retry-delay 5 --retry-connrefused \
              "$url" --output "$dest"; then
        rm -f "$dest"
        return 1
    fi
    echo
    ok "Downloaded ${url}"
    return 0
}

# Collects the process ids of everything running under a given process,
# including the process itself. It is used to stop a stalled command and
# every child it left behind.
#
# "pgrep" is used when it is available, because it is the quickest way to
# ask a process for its children. "ps" is used as a fallback, so the script
# still works on a server where pgrep is not installed. If neither is
# available the process itself is still returned, so it is always stopped.
process_tree() {
    local root="$1" child
    echo "$root"
    for child in $(pgrep -P "$root" 2>/dev/null); do
        [ -n "$child" ] || continue
        process_tree "$child"
    done
    if ! command -v pgrep >/dev/null 2>&1; then
        for child in $(ps -eo pid=,ppid= 2>/dev/null | awk -v p="$root" '$2 == p { print $1 }'); do
            [ -n "$child" ] || continue
            process_tree "$child"
        done
    fi
}

# Stops a process and everything it started. The children are stopped first
# so the parent does not start new ones, and the parent is stopped last.
#
# The plain "timeout" command is not safe to use here. It only signals the
# command it started. If that command has children of its own, they survive,
# they keep the output pipe open, and the timeout keeps waiting for that
# pipe forever. That is what froze the first attempt of this setup.
#
# The process group is not used either, because "setsid" forks instead of
# taking over when it is already a group leader, which leaves the command
# running in a different group than the one that would be killed.
stop_tree() {
    local root="$1" pids pid
    # The tree is collected before anything is killed, so the children are
    # known while they are still running. The list is reversed so the
    # children are stopped before their parent, which stops the parent
    # from starting new ones.
    pids=$(process_tree "$root" | tac)
    for pid in $pids; do
        kill -TERM "$pid" 2>/dev/null || true
    done
    sleep 2
    for pid in $pids; do
        kill -KILL "$pid" 2>/dev/null || true
    done
    # The command is stopped once more on its own, in case it was still
    # running when the tree was walked.
    kill -KILL "$root" 2>/dev/null || true
    sleep 1
}

# Prints a line that says the step is still going. It is shown while a slow
# download runs, so a long wait is never mistaken for a frozen script.
heartbeat() {
    echo "    Still working, please wait... (${1} seconds so far)"
}

# Runs a command with a time limit. When the time is up the command and
# everything it started are stopped, so the setup can never freeze.
#
# Its output is written to a log file that is shown while it runs, so the
# client can see that the step is still moving instead of staring at a
# silent screen.
run_limited() {
    local limit="$1"; shift
    local log
    log=$(mktemp)
    "$@" >"$log" 2>&1 &
    local pid=$!
    local waited=0
    local shown=0
    while kill -0 "$pid" 2>/dev/null; do
        if [ "$waited" -ge "$limit" ]; then
            stop_tree "$pid"
            show_log "$log" "$shown"
            rm -f "$log"
            return 124
        fi
        if [ $((waited % 5)) -eq 0 ]; then
            local lines_now
            lines_now=$(wc -l < "$log" 2>/dev/null || echo 0)
            if [ "$lines_now" -gt "$shown" ]; then
                show_log "$log" "$shown"
                shown=$lines_now
            else
                heartbeat "$waited"
            fi
        fi
        sleep 1
        waited=$((waited + 1))
    done
    wait "$pid"
    local rc=$?
    show_log "$log" "$shown"
    rm -f "$log"
    return $rc
}

# The same idea, but for a shell command line rather than a single program.
#
# The command line is run in a subshell of this script, not in a new "bash -c"
# shell. A new shell would not know about the functions defined above, such
# as apt_quiet, and would fail with "apt_quiet: command not found". A
# subshell inherits them and still runs the command in the background, so it
# can be stopped when the time is up.
run_limited_sh() {
    local limit="$1"; shift
    local log="$LAST_LOG"
    : >"$log"
    ( eval "$*" ) >"$log" 2>&1 &
    local pid=$!
    local waited=0
    local shown=0
    while kill -0 "$pid" 2>/dev/null; do
        if [ "$waited" -ge "$limit" ]; then
            stop_tree "$pid"
            show_log "$log" "$shown"
            return 124
        fi
        if [ $((waited % 5)) -eq 0 ]; then
            local lines_now
            lines_now=$(wc -l < "$log" 2>/dev/null || echo 0)
            if [ "$lines_now" -gt "$shown" ]; then
                show_log "$log" "$shown"
                shown=$lines_now
            else
                heartbeat "$waited"
            fi
        fi
        sleep 1
        waited=$((waited + 1))
    done
    wait "$pid"
    local rc=$?
    show_log "$log" "$shown"
    return $rc
}

# Prints the lines of a log file that have not been shown yet, so the output
# appears as it happens instead of all at the end.
show_log() {
    local log="$1" from="${2:-0}"
    [ -f "$log" ] || return 0
    local total
    total=$(wc -l < "$log" 2>/dev/null || echo 0)
    [ "$total" -gt "$from" ] || return 0
    tail -n "+$((from + 1))" "$log"
}

# Runs apt-get with a time limit and shows what it is doing. The quiet flags
# are dropped on purpose: a silent apt-get looks like a hang.
apt_quiet() {
    echo "    apt-get $* (this can take a few minutes)"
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

# Explains why an apt step failed, using the exit code and the output that
# the step produced.
#
# The point is to tell the two kinds of failure apart. A network problem
# shows up as a "Could not resolve host" or "Failed to fetch" message. A
# problem in the script itself shows up as something else, such as a missing
# command, and telling the client to check their internet in that case would
# send them in the wrong direction.
apt_failure() {
    local what="$1" code="$2" log="$3" reason

    if [ "$code" = "124" ]; then
        reason="it did not finish within the time allowed for it"
    elif grep -qiE 'Could not resolve host|Failed to fetch|Temporary failure resolving|Connection timed out|Name or service not known' "$log" 2>/dev/null; then
        reason="the server could not reach the package servers"
    elif grep -qiE 'command not found|No such file or directory|Permission denied' "$log" 2>/dev/null; then
        reason="the setup script hit a problem of its own"
    elif [ -s "$log" ] 2>/dev/null; then
        reason="the package manager reported an error"
    else
        reason="it stopped unexpectedly"
    fi

    echo
    echo "${RED:-}${BOLD:-}FAILED:${RESET:-} ${what} because ${reason}."
    echo
    echo "The last lines the step printed:"
    echo "----------------------------------------"
    if [ -s "$log" ] 2>/dev/null; then
        tail -20 "$log" 2>/dev/null
    else
        echo "(the step printed nothing at all)"
    fi
    echo "----------------------------------------"
    echo
    if [ "$code" = "124" ]; then
        echo "The step was stopped after too long without finishing."
        echo "This usually means the download was too slow or the connection"
        echo "dropped. Run the script again to continue from here."
    elif grep -qiE 'command not found|No such file or directory' "$log" 2>/dev/null; then
        echo "This looks like a fault in the setup script rather than in the"
        echo "server. Please send this output to your developer."
    else
        echo "If you are behind a firewall or proxy, check that it allows"
        echo "outgoing connections. Then run the script again."
        echo "If you are not, please send this output to your developer."
    fi
    echo
    exit 1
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
run_limited_sh 900 "apt_quiet update"
rc=$?
if [ "$rc" != "0" ]; then
    apt_failure "Could not refresh the package lists" "$rc" "$LAST_LOG"
fi
run_limited_sh 1800 "apt_quiet install software-properties-common ca-certificates curl gnupg lsb-release unzip git rsync coreutils nginx mysql-server redis-server build-essential libzip-dev libicu-dev libonig-dev libxml2-dev libpng-dev libjpeg-dev libfreetype6-dev libwebp-dev supervisor cron ca-certificates certbot python3-certbot-nginx"
rc=$?
if [ "$rc" != "0" ]; then
    apt_failure "Could not install the base packages" "$rc" "$LAST_LOG"
fi
ok "Base packages installed"

# --- 2. PHP -----------------------------------------------------------------
step "Installing PHP ${PHP_VERSION} and the extensions the site needs"

# add-apt-repository runs an apt update of its own, so it is shown and given
# the same time limits as every other package operation. If the PPA cannot be
# reached the script says so instead of appearing to freeze.
echo "    Adding the PHP repository"
if ! run_limited 300 add-apt-repository -y ppa:ondrej/php; then
    die "Could not add the PHP repository (ppa:ondrej/php).
    The server cannot reach launchpad.net. If you are behind a firewall or
    proxy, allow it and run the script again."
fi

wait_for_apt_lock
run_limited_sh 900 "apt_quiet update"
rc=$?
if [ "$rc" != "0" ]; then
    apt_failure "Could not refresh the package lists after adding the PHP repository" "$rc" "$LAST_LOG"
fi
run_limited_sh 1800 "apt_quiet install php${PHP_VERSION}-cli php${PHP_VERSION}-fpm php${PHP_VERSION}-mysql php${PHP_VERSION}-mbstring php${PHP_VERSION}-xml php${PHP_VERSION}-curl php${PHP_VERSION}-gd php${PHP_VERSION}-zip php${PHP_VERSION}-bcmath php${PHP_VERSION}-intl php${PHP_VERSION}-redis"
rc=$?
if [ "$rc" != "0" ]; then
    apt_failure "Could not install PHP ${PHP_VERSION}" "$rc" "$LAST_LOG"
fi

# --- The AVIF encoder -------------------------------------------------------
# Every image the owner uploads is stored as AVIF, so the site can serve the
# smallest format a browser supports.
#
# The AVIF encoder is part of the GD library, not of PHP. The stock libgd on
# Ubuntu is built without libavif, so imageavif() exists but writes an empty
# file and the browser is served a broken image. The newer libgd from the PHP
# repository is built with libavif, so it is installed and pinned here.
#
# The library package is libavif16 on Ubuntu 24.04. The older libavif15 was
# the name on Ubuntu 22.04, and asking for a package that does not exist
# makes the whole install fail. The AV1 decoder is libdav1d7 for the same
# reason; libdav1d3 was the name on the older release.
#
# The check after the install writes a test image and reads it back. A
# library that is present but cannot encode is worse than one that is
# missing, because the upload appears to succeed and the image is broken.
run_limited_sh 1800 "apt_quiet install libavif16 libaom3 libdav1d7 libgomp1 libjpeg-turbo8 libwebp7"
rc=$?
if [ "$rc" != "0" ]; then
    apt_failure "Could not install the AVIF encoder libraries" "$rc" "$LAST_LOG"
fi

# The libraries alone are not enough. The GD library itself has to be the
# build that is compiled against them, so libgd3 is upgraded from the PHP
# repository after the encoder libraries are in place.
run_limited_sh 1800 "apt_quiet install --only-upgrade libgd3"
rc=$?
if [ "$rc" != "0" ]; then
    warn "Could not upgrade libgd3 to the build that has AVIF support"
fi

# The extension links against the library when it loads, so PHP is restarted
# to pick up the new one.
systemctl restart "php${PHP_VERSION}-fpm" 2>/dev/null || systemctl restart php8.3-fpm 2>/dev/null || true

step "Checking the AVIF encoder"
avif_check=$(php -r '
$im = imagecreatetruecolor(8, 8);
imagefill($im, 0, 0, imagecolorallocate($im, 10, 20, 30));
ob_start();
@imageavif($im, null, 50);
$bytes = ob_get_clean();
echo strlen((string) $bytes);
' 2>/dev/null | tail -1)

if [ "$avif_check" -gt 0 ] 2>/dev/null; then
    ok "AVIF encoding works"
else
    warn "AVIF encoding is not available on this server — images will be stored as WebP instead"
    warn "To fix it: apt-get install --reinstall libgd3 && systemctl restart php${PHP_VERSION}-fpm"
fi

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

# The Composer installer downloads the real composer.phar while it runs. That
# download has no time limit of its own, so it is given one here. Without it
# a stalled download leaves the setup sitting on this step with no output,
# which is what happened on the first attempt. The --quiet flag is dropped so
# the client can see that something is happening.
echo "    Installing Composer (downloading composer.phar)"
if ! run_limited 600 php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer; then
    rm -f /tmp/composer-setup.php
    die "Could not install Composer within ten minutes. The download of
    composer.phar from getcomposer.org did not finish. The server can reach
    the internet, so this is usually a slow link. Run the script again."
fi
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

# Any NodeSource source file left behind by an earlier run is removed first.
# If two files describe the same repository, apt reads it twice and fills
# the screen with warnings about it being "configured multiple times".
rm -f /etc/apt/sources.list.d/nodesource.sources
rm -f /etc/apt/sources.list.d/nodesource.list

cat > /etc/apt/sources.list.d/nodesource.list <<EOF
deb [signed-by=/usr/share/keyrings/nodesource.gpg] https://deb.nodesource.com/node_${NODE_MAJOR}.x nodistro main
EOF

wait_for_apt_lock
echo "    Updating the package lists for Node.js"
run_limited_sh 900 "apt_quiet update"
rc=$?
if [ "$rc" != "0" ]; then
    warn "The package lists could not be refreshed for Node.js."
    if grep -qiE 'Could not resolve host|Failed to fetch|Temporary failure resolving|Connection timed out' "$LAST_LOG" 2>/dev/null; then
        warn "The server could not reach the NodeSource repository"
        warn "(deb.nodesource.com)."
    else
        warn "The package manager reported an error instead."
    fi
    warn "If this server cannot reach deb.nodesource.com, the website can"
    warn "still be deployed by building the assets on your own computer and"
    warn "uploading the finished public/build folder with the release."
    warn "Continuing, because the rest of the setup can still finish."
fi

echo "    Installing Node.js"
run_limited_sh 1500 "apt_quiet install nodejs"
rc=$?
if [ "$rc" != "0" ]; then
    echo
    echo "${RED:-}${BOLD:-}FAILED:${RESET:-} Node.js could not be installed."
    echo
    echo "The last lines the step printed:"
    echo "----------------------------------------"
    if [ -s "$LAST_LOG" ] 2>/dev/null; then
        tail -20 "$LAST_LOG" 2>/dev/null
    else
        echo "(the step printed nothing at all)"
    fi
    echo "----------------------------------------"
    echo
    echo "The website needs Node.js to build its front-end files on the server."
    if grep -qiE 'Could not resolve host|Failed to fetch|Temporary failure resolving|Connection timed out' "$LAST_LOG" 2>/dev/null; then
        echo "The server could not reach deb.nodesource.com. Check the network,"
        echo "then run the script again. If it cannot, build the assets on your"
        echo "own computer and upload the finished public/build folder with the"
        echo "release."
    elif [ "$rc" = "124" ]; then
        echo "The install did not finish within the time allowed for it. Run the"
        echo "script again to continue from here."
    else
        echo "Please send the output above to your developer."
    fi
    echo
    exit 1
fi
ok "Node.js $(node --version) installed"

# --- 4. The folders ---------------------------------------------------------
step "Creating the folders"
mkdir -p "$APP_DIR" "$RELEASES_DIR" "$SHARED_DIR" "$BACKUP_DIR" \
         "$APP_DIR/public" \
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

# --- 5b. The deploy script ---------------------------------------------------
step "Installing the deploy script"

# The deploy script is the one the automated deployment runs on the server.
# It is downloaded from the repository so the server always has the same
# copy that the pipeline expects.
if try_fetch "https://raw.githubusercontent.com/mdmahinpro/trading-lms/main/deploy/deploy.sh" "${SHARED_DIR}/deploy.sh"; then
    chmod 750 "${SHARED_DIR}/deploy.sh"
    chown root:root "${SHARED_DIR}/deploy.sh"
    ok "The deploy script is installed at ${SHARED_DIR}/deploy.sh"
else
    warn "The deploy script could not be downloaded."
    warn "The automated deployment will not work until it is in place."
    warn "Upload it later with:"
    warn "  scp deploy/deploy.sh root@THE_SERVER_IP:${SHARED_DIR}/deploy.sh"
fi

# --- 6. The database --------------------------------------------------------
step "Creating the database"

# The database password must never be empty. One is generated here so the
# server is safe even when the person running this script does not supply
# one, and it is printed at the end so it can be recorded.
#
# If the shared environment file already exists, the password in it is the
# one the site will use, so that same password is applied to the database
# user here. Without this, running the setup script a second time would
# give the database account a brand new password while the site kept using
# the old one, and every request would fail with "Access denied for user".
GENERATED_DB_PASSWORD=""
if [ -z "$DB_PASSWORD" ] && [ -f "${SHARED_DIR}/.env" ]; then
    EXISTING_DB_PASSWORD="$(grep -E '^DB_PASSWORD=' "${SHARED_DIR}/.env" | head -1 | cut -d= -f2-)"
    if [ -n "$EXISTING_DB_PASSWORD" ]; then
        DB_PASSWORD="$EXISTING_DB_PASSWORD"
    fi
fi
if [ -z "$DB_PASSWORD" ]; then
    DB_PASSWORD="$(head -c 18 /dev/urandom | base64 | tr -d '/+=' | head -c 24)"
    GENERATED_DB_PASSWORD="$DB_PASSWORD"
fi

mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASSWORD}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
CREATE USER IF NOT EXISTS '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASSWORD}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL
ok "The database '${DB_NAME}' and the user '${DB_USER}' exist"

# --- 6b. The shared environment file -----------------------------------------
step "Creating the shared environment file"

# Every release uses this one file. It holds the secrets, so only root and
# the web server can read it, and it is never overwritten once it exists.
# Running the setup script twice must not change the secrets of a site that
# is already live.
if [ -f "${SHARED_DIR}/.env" ]; then
    ok "The shared environment file already exists and was left alone"
else
    if try_fetch "https://raw.githubusercontent.com/mdmahinpro/trading-lms/main/.env.example" "${SHARED_DIR}/.env"; then
        # The application key is generated here. It has to be the same on
        # every release, because it is used to sign cookies and to encrypt
        # anything the application keeps secret.
        APP_KEY_VALUE="base64:$(head -c 32 /dev/urandom | base64)"
        sed -i "s|^APP_KEY=.*|APP_KEY=${APP_KEY_VALUE}|" "${SHARED_DIR}/.env"
        sed -i "s|^APP_URL=.*|APP_URL=https://${SITE_DOMAIN}|" "${SHARED_DIR}/.env"
        sed -i "s|^DB_DATABASE=.*|DB_DATABASE=${DB_NAME}|" "${SHARED_DIR}/.env"
        sed -i "s|^DB_USERNAME=.*|DB_USERNAME=${DB_USER}|" "${SHARED_DIR}/.env"
        sed -i "s|^DB_PASSWORD=.*|DB_PASSWORD=${DB_PASSWORD}|" "${SHARED_DIR}/.env"
        chmod 640 "${SHARED_DIR}/.env"
        chown root:www-data "${SHARED_DIR}/.env"
        ok "The shared environment file is ready"
        info "The mail password still has to be added before email works."
        info "Edit it later with: nano ${SHARED_DIR}/.env"
    else
        warn "The environment file could not be downloaded."
        warn "Upload it later, then set APP_KEY, DB_PASSWORD and MAIL_PASSWORD."
    fi
fi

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

# Nginx checks the paths in its configuration while it tests it, and it
# refuses to start if one of them is missing. The folder the website is
# served from is checked here, so the folder is made first and the script
# does not fail later with a message about a file it cannot find.
mkdir -p "$APP_DIR/public"

# The PHP helper file that comes with the nginx package. It is not present
# on every version of Ubuntu, so the PHP settings are written into the site
# configuration instead of relying on it being there.
if [ -f /etc/nginx/snippets/fastcgi-php.conf ]; then
    PHP_FASTCGI_INCLUDE="include snippets/fastcgi-php.conf;"
else
    PHP_FASTCGI_INCLUDE="fastcgi_split_path_info ^(.+\.php)(/.+)$;"
fi

cat > /etc/nginx/sites-available/trustincomeidea <<NGINX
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
    location ~* \\.(?:css|js|jpg|jpeg|png|gif|svg|webp|avif|ico|woff2?)\$ {
        expires 30d;
        add_header Cache-Control "public, immutable";
        access_log off;
    }

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \\.php\$ {
        ${PHP_FASTCGI_INCLUDE}
        fastcgi_param SCRIPT_FILENAME \$document_root\$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php${PHP_VERSION}-fpm.sock;
        fastcgi_read_timeout 120;
    }

    location ~ /\\.(?!well-known).* {
        deny all;
    }
}
NGINX

ln -sf /etc/nginx/sites-available/trustincomeidea /etc/nginx/sites-enabled/trustincomeidea
rm -f /etc/nginx/sites-enabled/default

# --- HTTP/2 ------------------------------------------------------------------
# The certificate is issued after the code is on the server, with:
#
#   certbot --nginx -d DOMAIN -d www.DOMAIN
#
# Certbot rewrites the "listen" lines of the site configuration when it adds
# the certificate, and it does not turn on HTTP/2. The site would then serve
# over HTTP/1.1, where the browser opens a separate connection for every
# asset — the stylesheet, the script bundle, the fonts and the images each
# cost a round trip.
#
# The flag goes on the listen line itself. The standalone "http2 on;"
# directive only exists from nginx 1.25.1, and the stock nginx on Ubuntu
# is older than that, so it is rejected as an unknown directive.
#
# Because Certbot rewrites this file when the certificate is issued and again
# when it is renewed, the flag is applied again afterwards. The helper below
# is called from the deploy script as well.
enable_http2() {
    local site_conf="/etc/nginx/sites-available/trustincomeidea"
    [ -f "$site_conf" ] || return 0
    # A line left by an earlier run has to go, or nginx refuses to start.
    sed -i '/^[[:space:]]*http2 on;[[:space:]]*$/d' "$site_conf"
    grep -qE 'listen .*443.*http2' "$site_conf" && return 0
    # Only the lines that listen on 443 are touched, and a line that
    # already carries the flag is left alone.
    sed -i -E '/^[[:space:]]*listen[[:space:]].*\b443\b.*\bhttp2\b/! s@^([[:space:]]*listen[[:space:]].*\b443\b[^;]*)[[:space:]]*;@\1 http2;@' "$site_conf"
}

enable_http2

# --- Compression ------------------------------------------------------------
# The stock nginx configuration leaves gzip_types commented out, so only the
# HTML is compressed. The stylesheet and the script bundle are then sent
# uncompressed, which is a hundred kilobytes more than it needs to be on
# every page.
#
# The settings go into a separate file that is included from nginx.conf, so
# the main configuration is not rewritten and an upgrade that replaces it
# does not undo this.
# The stock configuration already turns gzip on, so this file only sets the
# things it leaves alone. Repeating "gzip on;" here would be a duplicate
# directive and nginx would refuse to start.
cat > /etc/nginx/conf.d/tii-compression.conf <<NGINX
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

# The stock configuration already includes /etc/nginx/conf.d/*.conf, so the
# file above is picked up on its own. Adding an include for it as well would
# load it twice, and every directive in it would then be a duplicate and
# nginx would refuse to start.
if ! grep -q 'include /etc/nginx/conf.d/\*.conf;' /etc/nginx/nginx.conf; then
    sed -i '\|include /etc/nginx/sites-enabled/\*;|i\    include /etc/nginx/conf.d/*.conf;' /etc/nginx/nginx.conf
fi

# The fonts are served by this site, so there is no third party to connect
# to. A connection to the font service that is never used only slows the
# first page down.

if nginx -t > /tmp/tii-nginx-test.log 2>&1; then
    systemctl reload nginx
    ok "Nginx is configured for ${SITE_DOMAIN}"
else
    echo
    echo "${RED:-}${BOLD:-}FAILED:${RESET:-} Nginx did not accept the configuration."
    echo
    echo "What Nginx said:"
    echo "----------------------------------------"
    cat /tmp/tii-nginx-test.log 2>/dev/null || echo "(nothing was reported)"
    echo "----------------------------------------"
    echo
    echo "The website files have not been uploaded yet, so a missing file"
    echo "under the site folder is expected at this point. Please send this"
    echo "output to your developer."
    echo
    exit 1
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
echo "     Certbot rewrites the site configuration when it adds the"
echo "     certificate, so turn HTTP/2 back on afterwards with:"
echo "       sudo /var/www/shared/deploy.sh nginx"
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
