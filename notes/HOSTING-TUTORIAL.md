# Hosting tutorial — step by step

A hands-on walkthrough of `notes/HOSTING-GUIDE.md`. Every command is shown
with what it should print and what to do if it fails.

Follow the steps in order. Do not skip ahead — later steps depend on earlier
ones.

---

## Technology: what needs to change or update

**Short answer: your code needs no technology changes. The server needs the
right software installed, and one version must be pinned.**

| Thing | What the project needs | Why | Change needed? |
|---|---|---|---|
| **PHP** | **8.3.x only** | `composer.json` says `"php": "^8.3"`. PHP 8.3 is the *minimum*, but the lock file pins `platform.php = ^8.3`, and `phpunit ^12` requires PHP 8.3+ | **Install exactly 8.3.** Do not install 8.4 or 8.5 |
| **PHP extensions** | `gd`, `pdo_mysql`, `mbstring`, `xml`, `curl`, `fileinfo`, `zip`, `bcmath`, `intl`, `openssl`, `sodium`, `dom`, `tokenizer` | `dompdf` needs `gd` for the certificate images; `intl` for text | **Install all** — the list in Part A3 does this |
| **Laravel** | 13.46.0 | Already upgraded and locked | No change |
| **Composer** | 2.6+ | Must understand the lock format | No change — but it must be **installed** on the VPS |
| **Node** | 20 or 22 | Vite 6 builds the assets. Node 24+ can break older Vite plugins | **Install 20 or 22**, not "latest" |
| **MariaDB** | 10.6+ (Ubuntu 24.04 ships 10.11) | Provides `mysql` and `mariadb-dump` for the backup tooling | Install `mariadb-client` too |
| **Nginx** | 1.18+ | Serves the app | No change |
| **Redis** | 7.x | Cache and queue backend | No change |
| **Certbot** | 2.x | TLS | No change |
| **Redis vs database for cache** | — | `CACHE_STORE=redis` | Already correct |

### Two version traps

1. **PHP 8.4 will break the deploy.** Ubuntu 24.04's default PHP is 8.3, so
   the `ondrej/php` PPA is not strictly required — but if you install it, pin
   8.3. Installing PHP 8.4 and then `apt install php8.3-*` is fine; the
   problem is only if `php` on `PATH` points at 8.4.

   Check after installing:

   ```bash
   php -v   # must say 8.3.x
   ```

2. **Node "latest" is Node 24+ in 2026.** Vite 6 is from 2024 and some of its
   plugins still expect Node 18–20. Install Node 20 from the NodeSource repo
   exactly as Part A3 shows.

### One thing that does need changing

`config/security.php` — check it enables HSTS only over HTTPS, which it
already does. **No change needed.** But confirm `APP_DEBUG=false` in the
production `.env` (Part B2), because `APP_DEBUG=true` on a public server
exposes your `.env` contents in any stack trace.

---

# Step 0 — Before you start

You need three things:

- [ ] The Hostinger KVM VPS 1 is created and you have the **root password**
      (hPanel → VPS → Manage → Root Password)
- [ ] The VPS **IP address** (hPanel → VPS → the IP next to your plan)
- [ ] SSH access works

### Test SSH first

On **your computer** (not the VPS), open PowerShell:

```powershell
ssh root@YOUR_VPS_IP
```

If it asks `Are you sure you want to continue connecting (yes/no)?` → type
`yes`.

If it asks for a password → type the root password (nothing appears as you
type — that is normal).

You should now see a prompt like `root@server:~#`. **Type `exit` and press
Enter to leave.** If you cannot get in, stop here — nothing else will work.

> **Windows note:** if you see `ssh: connect to host ... port 22: Connection
> timed out`, the VPS firewall is blocking port 22. In hPanel → VPS →
> Firewall, allow TCP 22, 80 and 443.

---

# Step 1 — Base server setup

**SSH in as root and run these.** Everything here is one-time.

```bash
ssh root@YOUR_VPS_IP
```

### 1.1 Update the system

```bash
apt update && apt upgrade -y
```

*Expected:* a list of packages, ending with `Reading state information... Done`.
This takes 1–3 minutes.

### 1.2 Add swap

The VPS has 4 GB of RAM. PHP-FPM + MariaDB + Redis can exceed that during a
build, and the Linux OOM killer will kill PHP mid-request. Swap is the safety
net.

```bash
fallocate -l 2G /swapfile
chmod 600 /swapfile
mkswap /swapfile
swapon /swapfile
echo '/swapfile none swap sw 0 0' >> /etc/fstab
```

Verify it took:

```bash
free -h
```

*Expected:* the `Swap` row shows `2.0Gi`.

### 1.3 Install the base packages

```bash
apt install -y software-properties-common git unzip curl ca-certificates \
                nginx mariadb-server redis-server supervisor mariadb-client
```

> `mariadb-client` gives you the `mariadb` and `mariadb-dump` commands. The
> backup tooling looks for `mysqldump` first and `mariadb-dump` second, and
> the restore needs `mysql` or `mariadb`. Without this package your backups
> will fail on the server even though they worked on your machine.

### 1.4 Install PHP 8.3 and the required extensions

```bash
add-apt-repository -y ppa:ondrej/php
apt update
apt install -y php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring \
               php8.3-xml php8.3-curl php8.3-gd php8.3-zip php8.3-bcmath \
               php8.3-intl
```

**Verify the version — this is the important check:**

```bash
php -v
```

*Expected:* `PHP 8.3.x (cli)`. **If it says 8.4 or 8.5, stop and fix it**
before continuing. The steps are in "Fixing a wrong PHP version" below.

**Verify the extensions the app needs:**

```bash
php -m | grep -E '^(gd|pdo_mysql|mbstring|xml|curl|fileinfo|zip|bcmath|intl|openssl|sodium|dom|tokenizer)$'
```

*Expected:* one line per extension — 13 lines. If `gd` or `intl` is missing,
reinstall that package.

### 1.5 Install Composer

```bash
curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
chmod +x /usr/local/bin/composer
composer --version
```

*Expected:* `Composer version 2.x`.

### 1.6 Install Node 20

```bash
curl -fsSL https://deb.nodesource.com/setup_20.x | bash -
apt install -y nodejs
node -v
```

*Expected:* `v20.x.x`.

### 1.7 Create the deploy user and directories

```bash
adduser --disabled-password --gecos "" tii
usermod -aG www-data tii

mkdir -p /var/www/releases /var/www/shared
chown -R www-data:www-data /var/www
chmod 755 /var/www
```

Verify:

```bash
ls -ld /var/www/releases /var/www/shared
```

*Expected:* both owned by `www-data`.

### 1.8 Create the database

```bash
mysql -u root <<'SQL'
CREATE DATABASE trustincomeidea CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'trustincomeidea'@'127.0.0.1' IDENTIFIED BY 'CHANGE_THIS_PASSWORD';
GRANT ALL PRIVILEGES ON trustincomeidea.* TO 'trustincomeidea'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL
```

> **Change the password.** Replace `CHANGE_THIS_PASSWORD` with a long random
> one. Generate it with:
> ```bash
> openssl rand -base64 24
> ```
> You will need the exact same value in the `.env` in Step 3.

Verify:

```bash
mysql -u trustincomeidea -p -h 127.0.0.1 trustincomeidea -e "SELECT 1;"
```

*Expected:* `1`. It asks for the password — type the one you just chose.

### 1.9 Enable the services

```bash
systemctl enable --now nginx mariadb redis-server supervisor
systemctl status nginx --no-pager
```

*Expected:* `Active: active (running)`.

---

# Step 2 — Point the domain at the VPS

Do this **now**, before the first deploy, so the certificate can be issued
later without waiting for DNS.

### 2.1 In Spaceship

Open the DNS zone editor for `trustincomeidea.com`.

**Add** this record:

| Type | Host | Value | TTL |
|---|---|---|---|
| A | `@` | `YOUR_VPS_IP` | 300 |

**Keep** the two existing AWS A records for now — you remove them in Step 5,
after TLS works.

### 2.2 Verify from your computer

```powershell
Resolve-DnsName trustincomeidea.com -Type A
```

*Expected:* your VPS IP appears. It may take 5–30 minutes to propagate. Some
resolvers cache the old AWS IP — try `Resolve-DnsName trustincomeidea.com -Server 8.8.8.8 -Type A` to bypass the cache.

---

# Step 3 — Push the code and run the first deploy

Now you switch to **your computer** for the Git steps.

### 3.1 Commit and push

Open PowerShell in the project folder:

```powershell
cd d:\Trading-LMS
git status
```

You should see **96 changed entries**. Review the list — if anything looks
unwanted, unstage it now.

```powershell
git add -A
git commit -m "feat: Laravel 13 upgrade, certificates, POS receipt, security headers, VPS tooling"
git push origin main
```

*Expected:* the push succeeds. If Git asks for a username and password, use
your GitHub username and a **Personal Access Token** as the password (not your
account password).

> **If `git push` fails** with `could not read Username` or `Permission
> denied`, run `git config --global user.email "you@example.com"` and
> `git config --global user.name "Your Name"` first, then push again.

### 3.2 Check the lock file before deploying

```powershell
composer validate --no-check-publish
```

*Expected:* `./composer.json is valid`.

If it complains the lock is out of date:

```powershell
composer update --lock
composer validate --no-check-publish
```

### 3.3 Create the shared `.env` on the VPS

Back on the VPS:

```bash
ssh root@YOUR_VPS_IP
cd /var/www/shared
nano .env
```

Paste this and **fill in every blank**. Press `Ctrl+O` then `Enter` to save,
`Ctrl+X` to exit.

```dotenv
APP_NAME="Trust Income Idea"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://trustincomeidea.com

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US

APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=trustincomeidea
DB_USERNAME=trustincomeidea
DB_PASSWORD=CHANGE_THIS_PASSWORD

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local

QUEUE_CONNECTION=database
CACHE_STORE=redis
CACHE_PREFIX=trust_income_idea-cache-
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=
REDIS_PORT=6379

MAIL_MAILER=failover
MAIL_SCHEME=
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_USERNAME=no-reply@trustincomeidea.com
MAIL_PASSWORD=
MAIL_FROM_ADDRESS="no-reply@trustincomeidea.com"
MAIL_FROM_NAME="${APP_NAME}"
MAIL_EHLO_DOMAIN=trustincomeidea.com

BACKUP_ENCRYPTION_KEY=
BACKUP_DESTINATIONS=/var/backups/tii
BACKUP_RETENTION_DAYS=14
BACKUP_MYSQLDUMP_PATH=/usr/bin/mariadb-dump

YOUTUBE_API_KEY=
YOUTUBE_CHANNEL_ID=
OPENAI_API_KEY=

AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=
AWS_USE_PATH_STYLE_ENDPOINT=false

VITE_APP_NAME="${APP_NAME}"
```

### 3.4 Generate the two secrets

```bash
# The app key
php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"

# The backup encryption key
php -r "echo base64_encode(random_bytes(32)).PHP_EOL;"
```

Paste the first into `APP_KEY` (keep the `base64:` prefix) and the second into
`BACKUP_ENCRYPTION_KEY`.

> **Do not lose the backup key.** Every backup you take is encrypted with it.
> Without it the files are unrecoverable. Save it in a password manager, not
> only in the `.env`.

### 3.5 Secure the `.env`

```bash
chown www-data:www-data /var/www/shared/.env
chmod 600 /var/www/shared/.env
```

Verify it is not world-readable:

```bash
ls -l /var/www/shared/.env
```

*Expected:* `-rw------- 1 www-data www-data ... .env`

### 3.6 Install the deploy script

From **your computer**:

```powershell
scp deploy/deploy.sh root@YOUR_VPS_IP:/var/www/shared/deploy.sh
```

Then on the VPS:

```bash
chmod +x /var/www/shared/deploy.sh
chown www-data:www-data /var/www/shared/deploy.sh
```

### 3.7 Run the first deploy

```bash
sudo -u www-data /var/www/shared/deploy.sh
```

> The script creates the `public/storage` symlink automatically. This matters:
> the issued certificate PDFs live on the `public` disk, and Nginx serves them
> through `public/storage`. Without that link every certificate download
> returns a 404 — the certificate appears in the database but cannot be
> downloaded.

*Expected output, in order:*

```
[deploy ...] cloning main into /var/www/releases/20260101-120000
[deploy ...] release 20260101-120000 at commit abc1234
[deploy ...] installing composer dependencies
[deploy ...] installing npm dependencies
[deploy ...] building front-end assets
[deploy ...] running migrations
[deploy ...] activating release 20260101-120000
[deploy ...] clearing caches
[deploy ...] running health check
[deploy ...] health check passed (HTTP 200)
[deploy ...] deploy complete — live at commit abc1234
```

**If the health check fails**, the script rolls back automatically and prints
`FAILED`. See "When a deploy fails" below.

### 3.8 Seed the demo content (optional)

```bash
cd /var/www/trustincomeidea
sudo -u www-data php artisan migrate --seed --force
```

> Skip this if you would rather bring your existing data across. To move the
> current database, make an encrypted backup on your computer with
> `php artisan backup:run`, then restore it on the VPS with
> `php artisan backup:restore --file=<path> --confirm`.

---

# Step 4 — Nginx, PHP-FPM and Supervisor

## 4.1 The Nginx config

```bash
nano /etc/nginx/sites-available/trustincomeidea
```

Paste:

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name trustincomeidea.com www.trustincomeidea.com;

    root /var/www/trustincomeidea/public;
    index index.php;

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
    charset utf-8;

    server_tokens off;
    fastcgi_hide_header X-Powered-By;

    client_max_body_size 32M;

    ssl_certificate     /etc/letsencrypt/live/trustincomeidea.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/trustincomeidea.com/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_prefer_server_ciphers off;
    ssl_session_cache shared:SSL:10m;
    ssl_session_timeout 1d;

    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;

    gzip on;
    gzip_types text/plain text/css application/json application/javascript text/xml application/xml image/svg+xml;
    gzip_min_length 1024;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location /build/ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        access_log off;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
        include fastcgi_params;
        fastcgi_read_timeout 120;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

> **The HTTPS block references certificate files that do not exist yet.** Nginx
> will refuse to start with `ssl_certificate` pointing at a missing file. So
> do **not** enable this config yet — Step 4.3 issues the certificate first.
> For now, comment out the whole second `server { ... }` block and leave only
> the HTTP block. Step 4.4 restores it.

### 4.2 Enable the site (HTTP only for now)

```bash
ln -sfn /etc/nginx/sites-available/trustincomeidea /etc/nginx/sites-enabled/
rm -f /etc/nginx/sites-enabled/default
nginx -t
```

*Expected:* `syntax is ok` and `test is successful`.

```bash
systemctl reload nginx
```

Test from your computer:

```powershell
curl.exe -I http://trustincomeidea.com/
```

*Expected:* `HTTP/1.1 301` (redirect to https — the HTTPS side is not ready
yet, so this will fail to connect; that is expected at this point).

Or check the health endpoint directly on the server:

```bash
curl -I http://127.0.0.1/up
```

*Expected:* `HTTP/1.1 200 OK`. **This is the important check** — it proves PHP,
the database and the app are all working.

## 4.3 Issue the TLS certificate

```bash
apt install -y certbot python3-certbot-nginx
certbot --nginx -d trustincomeidea.com -d www.trustincomeidea.com
```

Certbot asks three questions:

1. **Email** — give your real email, so expiry warnings reach you.
2. **Terms** — type `Y`.
3. **Share your email with the EFF?** — type `N`.

Then it asks whether to redirect HTTP to HTTPS — answer `Y`.

*Expected:* `Successfully received certificate.`

> **If it says "Could not obtain a certificate"**, the DNS change from Step 2
> has not propagated yet. Wait 20 minutes and retry. Check with
> `dig +short A trustincomeidea.com` from the server.

## 4.4 Enable HTTPS

Now restore the full config with both blocks (remove the comment lines you
added in 4.1):

```bash
nano /etc/nginx/sites-available/trustincomeidea
```

Uncomment the second `server { ... }` block, then:

```bash
nginx -t && systemctl reload nginx
```

Test from your computer:

```powershell
curl.exe -I https://trustincomeidea.com/
```

*Expected:* `HTTP/2 200`.

## 4.5 Tune PHP-FPM

```bash
nano /etc/php/8.3/fpm/pool.d/www.conf
```

Set these values (replace the existing ones):

```ini
[www]
user = www-data
group = www-data
listen = /run/php/php8.3-fpm.sock
listen.owner = www-data
listen.group = www-data
listen.mode = 0660

pm = dynamic
pm.max_children = 4
pm.start_servers = 2
pm.min_spare_servers = 1
pm.max_spare_servers = 3
pm.max_requests = 500
```

Then in the PHP config:

```bash
sed -i 's/^expose_php = .*/expose_php = Off/' /etc/php/8.3/fpm/php.ini
sed -i 's/^memory_limit = .*/memory_limit = 256M/' /etc/php/8.3/fpm/php.ini
sed -i 's/^upload_max_filesize = .*/upload_max_filesize = 32M/' /etc/php/8.3/fpm/php.ini
sed -i 's/^post_max_size = .*/post_max_size = 32M/' /etc/php/8.3/fpm/php.ini
sed -i 's/^max_execution_time = .*/max_execution_time = 120/' /etc/php/8.3/fpm/php.ini

systemctl restart php8.3-fpm
```

Verify the PHP version is hidden:

```bash
curl -sI http://127.0.0.1/ | grep -i x-powered-by
```

*Expected:* **no output**. If it prints `X-Powered-By: PHP/8.3.37`, the Nginx
`fastcgi_hide_header` line is missing.

## 4.6 Set up Supervisor

The app has a queue worker and a daily scheduled job (`youtube:sync` at
03:30). Without Supervisor neither runs.

```bash
mkdir -p /var/log/tii && chown www-data:www-data /var/log/tii
nano /etc/supervisor/conf.d/tii.conf
```

Paste:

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
supervisorctl reread
supervisorctl update
supervisorctl status
```

*Expected:*

```
tii-queue        RUNNING   pid 1234, uptime 0:00:05
tii-scheduler    RUNNING   pid 1235, uptime 0:00:05
```

> `schedule:work` stays running and wakes up when it is time. If you prefer a
> cron entry instead, comment out the `tii-scheduler` program and add this to
> `/etc/crontab` for `www-data`:
> ```
> * * * * * cd /var/www/trustincomeidea && php artisan schedule:run >> /dev/null 2>&1
> ```

---

# Step 5 — Switch the DNS and add the mail records

## 5.1 Remove the old AWS records

In Spaceship, **delete**:

- `A  @  34.216.117.25`
- `A  @  54.149.79.189`

**Add:**

| Type | Host | Value | TTL |
|---|---|---|---|
| A | `@` | `YOUR_VPS_IP` | 300 |
| A | `www` | `YOUR_VPS_IP` | 300 |

> There is currently **no `www` record at all**, so
> `www.trustincomeidea.com` does not resolve. Adding it is required for the
> certificate, which covers both names.

## 5.2 Add the mail records

Follow `notes/DNS-RECORDS.md`. The four records are:

| Type | Host | Value |
|---|---|---|
| MX | `@` | `mail.trustincomeidea.com` (priority 10) |
| TXT | `@` | `v=spf1 include:_spf.hostinger.com ~all` |
| TXT | `default._domainkey` | the DKIM public key from hPanel, copied exactly |
| TXT | `_dmarc` | `v=DMARC1; p=none; rua=mailto:dmarc-reports@trustincomeidea.com; fo=1; pct=100` |

The DKIM **selector** must match the one hPanel shows. Copy the value with no
changes — a single wrong character breaks signing.

## 5.3 Verify

From your computer:

```powershell
Resolve-DnsName trustincomeidea.com -Type A
Resolve-DnsName www.trustincomeidea.com -Type A
Resolve-DnsName trustincomeidea.com -Type MX
Resolve-DnsName trustincomeidea.com -Type TXT
```

All four must resolve correctly.

## 5.4 Raise the TTL

Once HTTPS works reliably, set the TTL back to `3600` for the A records.

## 5.5 Test the mail

On the VPS:

```bash
cd /var/www/trustincomeidea
sudo -u www-data php artisan mail:check
```

*Expected:* `Test message sent to ...`

Then check the received message's headers for `SPF=pass` and `DKIM=pass`.

---

# Step 6 — Turn on automatic deployment

After this, **every `git push` to `main` goes live on its own.**

## 6.1 Create the deploy key

On **your computer** (PowerShell):

```powershell
ssh-keygen -t ed25519 -C "tii-deploy" -f $env:USERPROFILE\.ssh\tii_deploy
```

Press Enter twice for an empty passphrase — this is a CI key, and a
passphrase would block the automated run.

Copy the public key to the VPS:

```powershell
Get-Content $env:USERPROFILE\.ssh\tii_deploy.pub | ssh root@YOUR_VPS_IP "mkdir -p /home/tii/.ssh && cat >> /home/tii/.ssh/authorized_keys && chown -R tii:tii /home/tii/.ssh && chmod 700 /home/tii/.ssh && chmod 600 /home/tii/.ssh/authorized_keys"
```

## 6.2 Allow the deploy user to run the script

The workflow's SSH step runs exactly this:

```
sudo -u www-data /var/www/shared/deploy.sh
```

So the sudoers rule must match that command:

```bash
ssh root@YOUR_VPS_IP "echo 'tii ALL=(root) NOPASSWD: /usr/bin/sudo -u www-data /var/www/shared/deploy.sh' > /etc/sudoers.d/tii-deploy && chmod 440 /etc/sudoers.d/tii-deploy && visudo -c"
```

*Expected:* `/etc/sudoers.d/tii-deploy: parsed OK`.

Test the whole chain the same way the workflow will:

```bash
ssh -i ~/.ssh/tii_deploy tii@YOUR_VPS_IP "sudo -u www-data /var/www/shared/deploy.sh"
```

*Expected:* the deploy log. If it says `sudo: a password is required`, the
sudoers entry is wrong.

## 6.3 Add the GitHub secrets

On GitHub: **repository → Settings → Secrets and variables → Actions → New
repository secret**. Add four:

| Name | Value |
|---|---|
| `VPS_HOST` | Your VPS IP |
| `VPS_USER` | `tii` |
| `VPS_SSH_KEY` | The **entire contents** of `~/.ssh/tii_deploy` (the private key) |
| `VPS_KNOWN_HOSTS` | The output of `ssh-keyscan -H YOUR_VPS_IP` |

Get `VPS_KNOWN_HOSTS` on your computer:

```powershell
ssh-keyscan -H YOUR_VPS_IP | Out-String -Width 200
```

Copy the whole output, including the `|1|...` base64 lines.

For `VPS_SSH_KEY`, open the private key file and copy **everything**,
including the `-----BEGIN OPENSSH PRIVATE KEY-----` and
`-----END OPENSSH PRIVATE KEY-----` lines:

```powershell
Get-Content $env:USERPROFILE\.ssh\tii_deploy -Raw
```

> These four are the only secrets the workflow reads.

## 6.4 Push the workflow

The workflow only runs if it is committed:

```powershell
cd d:\Trading-LMS
git add .github/workflows/deploy.yml deploy/deploy.sh notes/HOSTING-GUIDE.md
git commit -m "ci: deploy to VPS on push to main"
git push origin main
```

## 6.5 Watch the first automated run

On GitHub: **Actions → Deploy to VPS**.

*Expected:* a green check with this in the log:

```
site is healthy
deploy complete — live at commit <hash>
```

## 6.6 Prove the loop works

```powershell
cd d:\Trading-LMS
echo "<!-- deployed $(date) -->" >> resources/views/public/home.blade.php
git add -A
git commit -m "chore: touch"
git push origin main
```

The site should update within ~2 minutes with no manual step.

---

# Step 7 — Final verification

Run through this checklist on the VPS:

```bash
# The site responds
curl -I https://trustincomeidea.com/

# The PHP version is not leaked
curl -sI https://trustincomeidea.com/ | grep -i x-powered-by   # expect nothing

# The security headers are present
curl -sI https://trustincomeidea.com/ | grep -iE 'strict-transport|content-security|referrer-policy|x-frame'

# The workers are running
supervisorctl status

# The public disk link exists (certificates are served through it)
ls -l /var/www/trustincomeidea/public/storage

# The schedule is registered
cd /var/www/trustincomeidea && sudo -u www-data php artisan schedule:list

# A backup works and verifies
sudo -u www-data php artisan backup:run
sudo -u www-data php artisan backup:verify --file=<the file it just wrote>

# The dump client is present (the backup tooling needs it)
which mariadb-dump mysql

# Certificate renewal works
certbot renew --dry-run
```

Then check by hand:

- [ ] `https://trustincomeidea.com` loads; `http://` redirects to it
- [ ] `https://www.trustincomeidea.com` works
- [ ] Log in as admin → **Settings → Brand** → change `brand.name` → the title
      updates
- [ ] A student sees **Billing** → opens a receipt → prints it
- [ ] A certificate downloads and its verification URL points at
      `trustincomeidea.com`
- [ ] A push to `main` deploys by itself

---

# Troubleshooting

## When a deploy fails

The script prints the failing step. The usual causes:

| Message | Cause | Fix |
|---|---|---|
| `composer is not installed` | `sudo` reset `PATH` | The script now exports `PATH`; if you see this, the script on the server is an old copy — re-upload it |
| `composer install failed` | The lock does not match `composer.json` | Run `composer update --lock` locally, commit, push |
| `the .env is missing` | `/var/www/shared/.env` not created | Step 3.3 |
| `health check failed with 502` | PHP-FPM cannot reach the app | Check `tail -50 /var/log/nginx/error.log` and `systemctl status php8.3-fpm` |
| `health check failed with 500` | The app cannot reach the database | Check `DB_PASSWORD` in `.env` matches what you set in Step 1.8 |
| `health check failed with 404` | Nginx `root` points at the wrong path | The root must be `/var/www/trustincomeidea/public` |
| `mysqldump was not found` | The dump client is missing | `apt install -y mariadb-client`, then set `BACKUP_MYSQLDUMP_PATH=/usr/bin/mariadb-dump` in the `.env` |

Read the logs:

```bash
tail -50 /var/log/nginx/error.log
tail -50 /var/log/tii/queue.log
tail -50 /var/www/trustincomeidea/storage/logs/laravel.log
```

> Laravel 13 removed the old `php artisan logs` command, so read the log file
> directly with `tail` as above.

## Fixing a wrong PHP version

If `php -v` shows 8.4 or 8.5:

```bash
update-alternatives --list php
sudo update-alternatives --set php /usr/bin/php8.3
php -v
```

And check which PHP-FPM is running:

```bash
systemctl status php8.3-fpm
systemctl disable --now php8.4-fpm php8.5-fpm
```

## The site loads but looks unstyled

The assets were not built, or Nginx points at the wrong path.

```bash
ls -la /var/www/trustincomeidea/public/build/assets/
```

If the directory is empty, build manually:

```bash
cd /var/www/trustincomeidea
sudo -u www-data npm ci
sudo -u www-data npm run build
```

## The certificate will not issue

```bash
dig +short A trustincomeidea.com        # must be your VPS IP
curl -I http://trustincomeidea.com/.well-known/acme-challenge/test
```

If the A record is right but the challenge 404s, the Nginx HTTP block is
missing the `acme-challenge` location.

## Port 22 blocked

In hPanel → VPS → Firewall, allow inbound TCP on 22, 80 and 443.
