# VPS deployment runbook — Trust Income Idea

Target: a fresh Ubuntu 24.04 LTS VPS running the site at
`https://trustincomeidea.com`.

Every command is run as the deploy user `tii` unless it says otherwise. The
application lives in `/var/www/trustincomeidea` and is owned by `www-data`.

| Component | Version | Purpose |
|---|---|---|
| PHP | 8.3 (FPM) | The application. `composer.json` requires `^8.3`. |
| Nginx | 1.24+ | Serves static files, proxies PHP to FPM, terminates TLS. |
| MariaDB | 10.11+ | The database. |
| Redis | 7.x | Cache, queue and rate limiter. |
| Supervisor | 4.x | Keeps the queue worker and scheduler alive. |
| Certbot | 2.x | Issues and renews the TLS certificate. |

### Target server: Hostinger KVM VPS 1

The sizing below assumes Hostinger **KVM 1**: 1 vCPU, 4 GB RAM, 50 GB NVMe,
4 TB monthly traffic, Ubuntu 24.04 LTS.

That is enough for this application, but **1 vCPU** is the constraint that
matters. Two consequences are already baked into this runbook:

- **PHP-FPM is limited to 4 workers** (section 8). 20 workers on one vCPU
  would thrash the CPU and blow past the 4 GB of RAM.
- **The queue worker runs a single process** (section 10).

A Hostinger KVM 1 also does **not** include Hostinger mail. `MAIL_HOST` is
therefore still `smtp.hostinger.com` — Hostinger's SMTP relay is reachable
from any server and does not require the mailbox to be hosted on the VPS.

---

## 0. Cutover from the current host to the VPS

The site is currently served over plain HTTP by an OpenResty instance on AWS
(`34.216.117.25`, `54.149.79.189`). **Port 443 is closed there**, so the live
site has no TLS today. That matters for the cutover order: the new server must
have a certificate issued *before* the DNS is switched, otherwise the domain
briefly resolves to a server that cannot serve HTTPS.

The order below avoids any window where the domain points at a server without
a valid certificate.

### Step 1 — On the VPS, before touching DNS

Bring up the VPS and complete sections 1–12 of this runbook, but leave DNS
alone. Issue the certificate using the HTTP-01 challenge against a temporary
vhost that points at the VPS IP:

```bash
# On the VPS — a vhost that only answers the ACME challenge.
sudo nano /etc/nginx/sites-available/acme
```

```nginx
server {
    listen 80;
    server_name trustincomeidea.com www.trustincomeidea.com;

    location ^~ \.well-known/acme-challenge/ {
        allow all;
        root /var/www/html;
    }

    location / {
        return 301 https://trustincomeidea.com$request_uri;
    }
}
```

```bash
sudo ln -sfn /etc/nginx/sites-available/acme /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
```

To satisfy the challenge before the A record is switched, add this temporary
entry to the **Spaceship** zone (section 1 of `notes/DNS-RECORDS.md`):

```
Type: A     Host: @     Value: <the Hostinger KVM VPS 1 IPv4>     TTL: 300
```

Use a **300-second TTL** so the switch is reversible within five minutes.
Leave the existing AWS A records in place until the certificate is issued.

### Step 2 — Issue the certificate on the VPS

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot certonly --nginx -d trustincomeidea.com -d www.trustincomeidea.com
```

The certificate lands in `/etc/letsencrypt/live/trustincomeidea.com`. Verify
it before switching DNS:

```bash
sudo openssl x509 -in /etc/letsencrypt/live/trustincomeidea.com/fullchain.pem \
  -noout -subject -dates
```

### Step 3 — Switch DNS in Spaceship

Only after Step 2 succeeds:

1. Remove the two AWS A records (`34.216.117.25`, `54.149.79.189`).
2. Point `@` at the Hostinger KVM VPS 1 IP.
3. Add a `www` A record pointing at the same IP — there is currently **no
   `www` record at all**, so `www.trustincomeidea.com` does not resolve.
4. Add the MX, SPF, DKIM and DMARC records from `notes/DNS-RECORDS.md`.
5. Lower the TTL to 300 while the cutover is in progress, raise it to 3600
   afterwards.

Confirm the switch:

```bash
dig +short A trustincomeidea.com
dig +short A www.trustincomeidea.com
dig +short MX trustincomeidea.com
```

### Step 4 — Verify the live site

```bash
curl -I https://trustincomeidea.com/
curl -I https://www.trustincomeidea.com/
curl -sI https://trustincomeidea.com/ | grep -iE 'strict-transport|content-security'
```

### Step 5 — Lower the TTL again

Raise the TTL back to 3600 once HTTPS serves a valid certificate and the
certificate renewal has been tested with `certbot renew --dry-run`.

---

## 1. Base packages

### Swap — do this first on a 4 GB box

A Hostinger KVM 1 has 4 GB of RAM and no swap by default. MariaDB and PHP-FPM
together can push past that, and without swap the kernel's OOM killer takes out
whichever process it finds first — usually PHP-FPM, which shows up as random
502 errors under load.

```bash
sudo fallocate -l 2G /swapfile
sudo chmod 600 /swapfile
sudo mkswap /swapfile
sudo swapon /swapfile
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
free -h
```

Verify `Swap` shows a total of 2.0Gi in the `free -h` output and that the
`/swapfile` line appears in `/etc/fstab`.

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y nginx mariadb-server redis-server supervisor \
                    unzip git curl software-properties-common \
                    mariadb-client ca-certificates

# PHP 8.3 from the ondrej PPA
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update
sudo apt install -y php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring \
                    php8.3-xml php8.3-curl php8.3-zip php8.3-gd \
                    php8.3-intl php8.3-bcmath php8.3-opcache \
                    php8.3-redis php8.3-soap

# Node is only needed to build the front-end assets
sudo apt install -y nodejs npm
```

Verify the extensions the application needs:

```bash
php -m | grep -E '^(PDO|pdo_mysql|mbstring|openssl|curl|gd|zip|xml|bcmath|intl|redis|fileinfo)$'
```

`dompdf/dompdf` needs `gd` and `fileinfo`. The certificate PDFs are rendered
with dompdf, so `gd` must be present or PDF generation fails.

---

## 2. User and directory

```bash
sudo adduser --system --group --home /var/www/trustincomeidea www-data
sudo mkdir -p /var/www/trustincomeidea
sudo chown -R www-data:www-data /var/www/trustincomeidea
```

Deploy into a release directory and point a symlink at it, so a rollback is one
command:

```bash
sudo mkdir -p /var/www/releases
sudo chown www-data:www-data /var/www/releases
```

The layout used below:

```
/var/www/trustincomeidea      -> symlink to the current release
/var/www/releases/<timestamp> -> the checked-out code
/var/www/shared/.env          -> the real .env, shared across releases
```

---

## 3. Database

```bash
sudo mysql <<'SQL'
CREATE DATABASE trustincomeidea CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'trustincomeidea'@'127.0.0.1' IDENTIFIED BY 'CHANGE-ME';
GRANT ALL PRIVILEGES ON trustincomeidea.* TO 'trustincomeidea'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL
```

The application connects over TCP to `127.0.0.1`, so the grant must be for that
host — a `localhost` grant does not match a TCP connection.

---

## 4. Deploy the code

```bash
RELEASE=$(date +%Y%m%d-%H%M%S)
sudo -u www-data git clone <your-repo-url> /var/www/releases/$RELEASE
cd /var/www/releases/$RELEASE

sudo -u www-data composer install --no-dev --optimize-autoloader
sudo -u www-data npm ci
sudo -u www-data npm run build

# The shared .env survives every release
sudo -u www-data ln -sf /var/www/shared/.env .env

# Point the live directory at this release
sudo -u www-data ln -sfn /var/www/releases/$RELEASE /var/www/trustincomeidea
```

Run `npm run build` on the server. The compiled assets in `public/build` are
hashed, so Nginx can cache them for a year — but they must be built on every
release or the HTML will reference files that do not exist.

---

## 5. `.env`

```bash
sudo -u www-data cp /var/www/releases/$RELEASE/.env.example /var/www/shared/.env
sudo -u www-data nano /var/www/shared/.env
```

Then set, at minimum:

```dotenv
APP_NAME="Trust Income Idea"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://trustincomeidea.com

# Generate with: php artisan key:generate --show
APP_KEY=base64:...

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=trustincomeidea
DB_USERNAME=trustincomeidea
DB_PASSWORD=...

CACHE_STORE=redis
QUEUE_CONNECTION=database
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true

MAIL_MAILER=failover
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_USERNAME=no-reply@trustincomeidea.com
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS="no-reply@trustincomeidea.com"
MAIL_EHLO_DOMAIN=trustincomeidea.com

# Generate with: php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
BACKUP_ENCRYPTION_KEY=...
BACKUP_DESTINATIONS="local=/var/backups/tii, offsite=/mnt/backups/tii-offsite"
BACKUP_RETENTION_DAYS=14
```

`APP_DEBUG=false` matters: with it on, Laravel returns stack traces and
environment values in error responses.

Generate the app key and run the migrations:

```bash
cd /var/www/trustincomeidea
sudo -u www-data php artisan key:generate
sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan storage:link
```

`storage:link` publishes `storage/app/public` to `public/storage`. The
certificate PDFs are written to `storage/app/public/certificates` and served
from there, so the link must exist or every download 404s.

---

## 6. Nginx

```bash
sudo nano /etc/nginx/sites-available/trustincomeidea
```

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name trustincomeidea.com www.trustincomeidea.com;
    root /var/www/trustincomeidea/public;

    # Everything except the ACME challenge goes to HTTPS.
    location ^~ \.well-known/acme-challenge/ {
        allow all;
        root /var/www/html;
    }

    location / {
        return 301 https://trustincomeidea.com$request_uri;
    }
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name trustincomeidea.com www.trustincomeidea.com;
    root /var/www/trustincomeidea/public;
    index index.php;

    ssl_certificate     /etc/letsencrypt/live/trustincomeidea.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/trustincomeidea.com/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_prefer_server_ciphers off;
    ssl_session_cache shared:SSL:10m;
    ssl_session_timeout 1d;
    ssl_stapling on;
    ssl_stapling_verify on;

    # Do not advertise the PHP version.
    server_tokens off;
    fastcgi_hide_header X-Powered-By;
    php_admin_flag expose_php Off;

    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;

    client_max_body_size 32M;

    gzip on;
    gzip_types text/plain text/css application/json application/javascript
               application/xml+rss image/svg+xml;

    # Vite fingerprints its assets, so they can be cached indefinitely.
    location /build/ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        try_files $uri =404;
    }

    location /storage/ {
        expires 30d;
        add_header Cache-Control "public";
        try_files $uri =404;
    }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_read_timeout 120;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
    }

    # Never serve dotfiles.
    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

`server_tokens off` and `fastcgi_hide_header X-Powered-By` stop the server
advertising its version. The application also sets security headers itself
(`app/Http/Middleware/SecurityHeaders.php`), including HSTS — the Nginx copy
above is a belt-and-braces duplicate, so the two must agree on the max-age.

Enable it:

```bash
sudo ln -sfn /etc/nginx/sites-available/trustincomeidea /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
```

> **PHP-FPM socket ownership.** If Nginx returns `502 Bad Gateway`, the socket
> in `fastcgi_pass` does not exist or Nginx cannot reach it. Check that
> `/run/php/php8.3-fpm.sock` exists and that the `www-data` group can access
> it.

---

## 7. TLS with Certbot

The HTTP server above already serves the ACME challenge, so the certificate can
be issued before HTTPS is fully live.

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d trustincomeidea.com -d www.trustincomeidea.com
```

Certbot installs a systemd timer that renews twice a day. Confirm it:

```bash
sudo systemctl list-timers | grep certbot
sudo certbot renew --dry-run
```

> **DNS must already point at this server** before the challenge can succeed.
> If the A record does not resolve here, issue with the webroot method against
> a temporary HTTP-only vhost, or use `--dns-*` if the DNS provider has an API
> plugin.

---

## 8. PHP-FPM

```bash
sudo nano /etc/php/8.3/fpm/php.ini
```

```ini
; 256M is enough for the application and keeps 4 PHP-FPM workers inside the
; 4 GB of RAM a Hostinger KVM 1 has.
memory_limit = 256M
upload_max_filesize = 32M
post_max_size = 32M
max_execution_time = 120
expose_php = Off
```

```bash
sudo nano /etc/php/8.3/fpm/pool.d/www.conf
```

```ini
[www]
user = www-data
group = www-data
listen = /run/php/php8.3-fpm.sock
listen.owner = www-data
listen.group = www-data
listen.mode = 0660

pm = dynamic
; Hostinger KVM 1 has 1 vCPU and 4 GB RAM. Each PHP worker can use up to
; 256 MB, so 20 workers could consume more RAM than the machine has and get
; the server OOM-killed. 4 workers matches the core count.
pm.max_children = 4
pm.start_servers = 2
pm.min_spare_servers = 1
pm.max_spare_servers = 3
; Do not let a single request eat the whole box.
pm.max_requests = 500
```

If you upgrade to a plan with more vCPU, scale `pm.max_children` to roughly
the core count, and never above `4 GB / memory_limit`.

```bash
sudo systemctl restart php8.3-fpm
```

Set the socket directory permissions so it survives a reboot:

```bash
sudo sed -i 's/^listen.owner = .*/listen.owner = www-data/' /etc/php/8.3/fpm/pool.d/www.conf
```

`expose_php = Off` stops the `X-Powered-By: PHP/8.3.x` header. The Nginx
`fastcgi_hide_header` covers the same ground, so set both.

---

## 9. Redis

```bash
sudo nano /etc/redis/redis.conf
```

```ini
bind 127.0.0.1 ::1
protected-mode yes
requirepass CHANGE-ME
maxmemory 256mb
maxmemory-policy allkeys-lru
```

```bash
sudo systemctl restart redis-server
```

Put the same password in `.env`:

```dotenv
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=CHANGE-ME
REDIS_PORT=6379
```

> **The cache must be shared.** The rate limiter and the VIP checker read from
> the cache. With `CACHE_STORE=file` on a multi-worker setup the limits are
> counted per process and the throttle does not work.

---

## 10. Supervisor — queue worker and scheduler

```bash
sudo nano /etc/supervisor/conf.d/tii.conf
```

```ini
[program:tii-queue]
process_name=%(program_name)s
command=php /var/www/trustincomeidea/artisan queue:work --sleep=3 --tries=3 --max-time=3600 --max-jobs=1000
directory=/var/www/trustincomeidea
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
; Hostinger KVM 1 has 1 vCPU. One worker is enough for this site's mail and
; backup jobs; two would compete with the web requests for the same core.
numprocs=1
redirect_stderr=true
stdout_logfile=/var/log/tii/queue.log
stopwaitsecs=60

[program:tii-scheduler]
process_name=%(program_name)s
command=php /var/www/trustincomeidea/artisan schedule:work
directory=/var/www/trustincomeidea
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/log/tii/scheduler.log
```

```bash
sudo mkdir -p /var/log/tii && sudo chown www-data:www-data /var/log/tii
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl status
```

`schedule:work` runs the scheduler in the foreground and restarts every
minute if it dies. It is the supervisor-managed equivalent of the cron entry
below — use **one or the other**, not both, or the schedule runs twice.

The schedule itself is defined in `routes/console-backup.php`:

| Time | Task |
|---|---|
| 02:15 | `backup:run` — encrypted backup to every destination. |
| 03:30 | `youtube:sync` — import the channel playlist into lessons. |

If you prefer cron instead of the supervisor process, remove the
`[program:tii-scheduler]` block and add:

```cron
* * * * * cd /var/www/trustincomeidea && php artisan schedule:run >> /dev/null 2>&1
```

---

## 11. Backups on the server

```bash
sudo mkdir -p /var/backups/tii
sudo chown www-data:www-data /var/backups/tii
sudo chmod 750 /var/backups/tii
```

For the off-site destination, mount it and add it to `/etc/fstab`:

```bash
rclone mount gdrive:backups/trustincomeidea /mnt/backups/tii-offsite \
  --daemon --allow-other
```

```
/mnt/backups/tii-offsite fuse.rclone,_netdev,allow_other,defaults 0 0
```

The backup command needs the mount to be present before it runs. If the
off-site copy fails, the local one still succeeds — check
`/var/log/tii/backup.log`.

Verify a backup can actually be decrypted, on a schedule:

```cron
17 2 * * * cd /var/www/trustincomeidea && php artisan backup:verify "$(ls -t /var/backups/tii/*.enc | head -1)" >> /var/log/tii/backup.log 2>&1
```

See `notes/BACKUPS.md` for the full procedure, including the scratch-database
restore test.

---

## 12. Permissions

```bash
sudo chown -R www-data:www-data /var/www/trustincomeidea
sudo find /var/www/trustincomeidea -type f -exec chmod 644 {} \;
sudo find /var/www/trustincomeidea -type d -exec chmod 755 {} \;
sudo chmod -R 775 /var/www/trustincomeidea/storage
sudo chmod -R 775 /var/www/trustincomeidea/bootstrap/cache
```

`storage` and `bootstrap/cache` must be writable by `www-data` — the
application writes the compiled views, the log files and the certificate PDFs
there. Everything else can be read-only.

---

## 13. Verify the deployment

```bash
cd /var/www/trustincomeidea

# The application itself
sudo -u www-data php artisan about
sudo -u www-data php artisan migrate:status

# Configuration is cached and the cache is reachable
sudo -u www-data php artisan config:cache
sudo -u www-data php artisan route:cache
sudo -u www-data php artisan view:cache
sudo -u www-data php artisan optimize

# The site responds
curl -I https://trustincomeidea.com/
curl -I https://trustincomeidea.com/login
curl -I https://trustincomeidea.com/courses
curl -I https://trustincomeidea.com/up
```

Then check, in a browser:

- The homepage, `/login` and `/courses` load with no console errors.
- The security headers are present:

  ```bash
  curl -sI https://trustincomeidea.com/ | grep -iE 'strict-transport|content-security|referrer-policy|x-content-type|x-frame'
  ```

- `X-Powered-By` is **not** present.
- The mailer reaches the SMTP host:

  ```bash
  sudo -u www-data php artisan mail:check
  ```

- A backup runs and verifies:

  ```bash
  sudo -u www-data php artisan backup:run
  sudo -u www-data php artisan backup:verify "$(ls -t /var/backups/tii/*.enc | head -1)"
  ```

---

## 14. Day-to-day operations

### Deploy a new release

```bash
RELEASE=$(date +%Y%m%d-%H%M%S)
sudo -u www-data git clone <your-repo-url> /var/www/releases/$RELEASE
cd /var/www/releases/$RELEASE
sudo -u www-data composer install --no-dev --optimize-autoloader
sudo -u www-data npm ci && sudo -u www-data npm run build
sudo -u www-data ln -sfn /var/www/shared/.env .env
sudo -u www-data ln -sfn /var/www/releases/$RELEASE /var/www/trustincomeidea
cd /var/www/trustincomeidea
sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan optimize
sudo systemctl reload php8.3-fpm
```

### Roll back

```bash
sudo -u www-data ln -sfn /var/www/releases/<previous-release> /var/www/trustincomeidea
cd /var/www/trustincomeidea
sudo -u www-data php artisan optimize:clear
```

If the release that changed the schema was rolled back, also roll the database
back — restore the most recent backup with `php artisan backup:restore`.

### Issue outstanding certificates

```bash
sudo -u www-data php artisan certificates:issue
sudo -u www-data php artisan certificates:issue --user=student@example.com
```

### Read the logs

```bash
tail -f /var/www/trustincomeidea/storage/logs/laravel.log
tail -f /var/log/tii/queue.log
tail -f /var/log/nginx/error.log
sudo supervisorctl status
```

---

## 15. Troubleshooting

**502 Bad Gateway** — the PHP-FPM socket path in Nginx does not match the one
in `www.conf`, or the socket permissions are wrong.

```bash
ls -l /run/php/php8.3-fpm.sock
sudo systemctl status php8.3-fpm
```

**The site loads but assets 404** — `npm run build` was not run for the
release, or `php artisan storage:link` was never created.

```bash
ls /var/www/trustincomeidea/public/build/assets | head
ls -l /var/www/trustincomeidea/public/storage
```

**Certificate downloads 404** — the same `storage:link` problem, or the
certificate directory is not writable.

```bash
sudo -u www-data touch /var/www/trustincomeidea/storage/app/public/certificates/.probe && echo writable
```

**Emails are not sent** — check the queue first, because mail is queued:

```bash
sudo -u www-data php artisan queue:failed
sudo -u www-data php artisan queue:retry
sudo -u www-data php artisan mail:check
```

**Rate limits do not apply** — the cache is not shared. Confirm
`CACHE_STORE=redis` and that Redis is reachable.

**The scheduler never runs** — both Supervisor and cron are configured, or
neither. Check `sudo supervisorctl status tii-scheduler` and look for a
duplicate crontab entry.

**`Please provide a valid cache key`** — the cache store is misconfigured.
`php artisan config:clear` then check `REDIS_PASSWORD`.

---

## 16. Security checklist

Before go-live, confirm each of these:

- [ ] `APP_DEBUG=false` and `APP_ENV=production`.
- [ ] `APP_KEY` is set and unique for this environment.
- [ ] `server_tokens off` and no `X-Powered-By` header.
- [ ] TLS certificate is issued and auto-renewal works (`certbot renew --dry-run`).
- [ ] HTTP redirects to HTTPS.
- [ ] The security headers are present (`curl -sI`).
- [ ] MariaDB and Redis bind to `127.0.0.1` and have strong passwords.
- [ ] The database user cannot create other databases.
- [ ] `storage` and `bootstrap/cache` are writable; the rest is not.
- [ ] The off-site backup destination is mounted and a backup has been verified.
- [ ] A restore has been tested against a scratch database.
- [ ] SPF, DKIM and DMARC are published and a real mail passes all three.
