# Hosting on your client's VPS — step by step

> **Prefer GitHub Actions?** See **`notes/AUTO-DEPLOY-GITHUB.md`**. It sets up
> true auto-deployment: you `git push` and the site updates by itself, with the
> test suite running first as a gate. This guide covers the same server setup
> and also works without GitHub if you upload a ZIP instead.
>
> **The two guides are complementary.** Do the server setup here (Parts A–G),
> then use whichever deployment method you prefer.

**Your situation:** you have the code on your PC. The server belongs to your
client. You cannot log into their Hostinger (or any) hosting account — but
**your client can**, and can run commands for you.

**What this guide assumes:**

- The code is **only on your PC** — there is no Git repository and no GitHub
  account involved.
- The client gives you **SSH access to the VPS** (IP + root or sudo user).
- The client gives you the **Hostinger hPanel login** (or does the DNS steps
  themselves), because the domain DNS lives in their account.

**What you will end up with:**

```
Your PC  ──(you upload a ZIP / run one deploy command)──▶  Client's VPS
                                                        │
                                                        ├── nginx + HTTPS
                                                        ├── PHP 8.3
                                                        ├── MariaDB
                                                        └── the live site
```

There is no GitHub in this setup. You deploy by **uploading files**, and the
server runs the same release-based deploy script either way.

---

## Who does what

Write this down and send it to your client. It removes all confusion about
what you can and cannot do.

| Task | Who | Why |
|---|---|---|
| Create the VPS, give you the IP and root password | **Client** | The account is theirs |
| Give you the hPanel login, or do the DNS edits | **Client** | The domain is in their account |
| Run any command on the VPS when you ask | **Client** | Some panels block root SSH |
| Everything else — code, uploads, deploys, content | **You** | |

> **The one thing to ask for up front:** an SSH login that lets you run
> `sudo`. Everything in this guide can be done through one SSH session.
>
> ```bash
> ssh root@THE_VPS_IP
> ```
>
> If the client will not give root, ask them to create a user with sudo and
> send you that login instead. See "Part A, step 4" for the exact commands to
> send them.

---

# Part A — Get access and prepare the server

## Step 1 — Get the VPS details from the client

Ask the client for:

1. **The VPS IP address** (hPanel → VPS → the IP next to the plan)
2. **The root password** (hPanel → VPS → Manage → Root Password → "Set new")
3. **The hPanel login** (so you can do the DNS and email steps), **or** ask
   them to make the DNS changes themselves using the table in Part D
4. **The VPS size** (hPanel → VPS → the plan name and RAM)

> **Send the client this exact request** if you want it in one message:
>
> "Hi — to get the site live I need three things:
> 1. The VPS IP address and the root password (VPS → Manage → Root Password).
> 2. Either the hPanel login, or you make the four DNS changes listed below.
> 3. The VPS plan name, so I can size the server correctly.
>
> I'll do everything else — uploading the code, the server setup, the
> certificate, and all future updates. You'll only need to run one or two
> commands for me if I ask."

## Step 2 — Test the connection

From **your PC** (PowerShell):

```powershell
ssh root@THE_VPS_IP
```

You will be asked for the password. **Nothing appears as you type** — that is
normal, keep typing and press Enter.

You should see a prompt like `root@server:~#`. Type `exit` and press Enter to
leave.

> **If it times out:** the VPS firewall is blocking port 22. Ask the client to
> open it: hPanel → VPS → Firewall → allow inbound TCP on ports **22**, **80**
> and **443**.

## Step 3 — Check the server size

```bash
ssh root@THE_VPS_IP
free -h
nproc
```

| You got | Verdict |
|---|---|
| 2 GB RAM, 1 vCPU | Works, but tight. Add swap (step 4) and use the small PHP pool |
| **4 GB RAM, 1 vCPU** | Comfortable — this is the recommended minimum |
| 8 GB+ | Plenty |

**Below 2 GB RAM:** the site will run, but you must add 2 GB of swap or PHP will
be killed under load. If the plan is very small, ask the client to upgrade to
KVM VPS 1 (4 GB) before going live.

## Step 4 — Add swap (do this on any server under 8 GB)

```bash
fallocate -l 2G /swapfile
chmod 600 /swapfile
mkswap /swapfile
swapon /swapfile
echo '/swapfile none swap sw 0 0' >> /etc/fstab
free -h
```

*Expected:* the `Swap` row shows `2.0Gi`.

## Step 5 — Install the software

```bash
apt update && apt upgrade -y

apt install -y software-properties-common git unzip curl ca-certificates \
                nginx mariadb-server redis-server supervisor mariadb-client

add-apt-repository -y ppa:ondrej/php
apt update
apt install -y php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring \
               php8.3-xml php8.3-curl php8.3-gd php8.3-zip php8.3-bcmath \
               php8.3-intl

curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
chmod +x /usr/local/bin/composer

curl -fsSL https://deb.nodesource.com/setup_20.x | bash -
apt install -y nodejs
```

**Verify everything landed:**

```bash
php -v          # must be 8.3.x
composer --version
node -v         # must be v20.x
nginx -v
```

```bash
php -m | grep -E '^(gd|pdo_mysql|mbstring|xml|curl|fileinfo|zip|bcmath|intl|openssl|sodium|dom|tokenizer)$'
```

*Expected:* 13 lines. `gd` and `intl` are the two that matter most — `gd` draws
the certificate graphics.

> **Why PHP 8.3 and not "latest":** the project's lock file pins PHP 8.3–8.5.
> Ubuntu 24.04's default PHP is 8.3, so this is already the right version.
> PHP 8.4 also works if you prefer it, and lasts until December 2028.

## Step 6 — Create the folders and the deploy user

```bash
adduser --disabled-password --gecos "" tii
usermod -aG www-data tii

mkdir -p /var/www/releases /var/www/shared /var/backups/tii
chown -R www-data:www-data /var/www /var/backups
chmod 755 /var/www
```

## Step 7 — Create the database

```bash
mysql -u root <<'SQL'
CREATE DATABASE trustincomeidea CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'trustincomeidea'@'127.0.0.1' IDENTIFIED BY 'PASTE_A_LONG_RANDOM_PASSWORD_HERE';
GRANT ALL PRIVILEGES ON trustincomeidea.* TO 'trustincomeidea'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL
```

Generate a good password:

```bash
openssl rand -base64 24
```

**Write it down.** You need the exact same value in the `.env` in Part B.

> **Send the client a "credentials sheet"** to fill in and return to you. Put
> this at the end of this guide — it stops passwords being lost in email.

## Step 8 — Turn on the services

```bash
systemctl enable --now nginx mariadb redis-server supervisor
systemctl status nginx --no-pager
```

---

# Part B — Get the code onto the server

There is no Git repository, so you upload a **ZIP of the project** and the
server unpacks it into a release folder.

## Step 1 — Create the ZIP on your PC

Open PowerShell in your project folder (`d:\Trading-LMS`):

```powershell
cd d:\Trading-LMS
```

Exclude everything that must never be uploaded — your local `.env` with its
real passwords, the database dump, and the `vendor`/`node_modules` folders
(the server builds its own).

```powershell
$stage = Join-Path $env:TEMP "tii-release"
Remove-Item $stage -Recurse -Force -ErrorAction SilentlyContinue
New-Item -ItemType Directory -Path $stage | Out-Null

# Everything except the folders and files that must not go to the server
robocopy . $stage /E /XD vendor node_modules .devdb .git storage\app\public storage\logs /XF .env .env.backup .env.production package-lock.json.bak /NFL /NDL /NJH /NJS /NP

# The ZIP goes next to your project, not inside it
$zip = Join-Path $env:TEMP "tii-release.zip"
Remove-Item $zip -Force -ErrorAction SilentlyContinue
Compress-Archive -Path "$stage\*" -DestinationPath $zip -Force
Get-Item $zip | Select-Object Name, @{n='MB';e={[math]::Round($_.Length/1MB,2)}}
```

*Expected:* a `tii-release.zip` of a few MB.

> **Check the ZIP does not contain your `.env`:**
> ```powershell
> Add-Type -A System.IO.Compression.FileSystem
> [IO.Compression.ZipFile]::OpenRead($zip).Entries | Where-Object { $_.FullName -match '\.env' } | Select-Object FullName
> ```
> *Expected:* no output.

## Step 2 — Upload it

```powershell
scp $zip root@THE_VPS_IP:/var/www/shared/
```

*Expected:* a progress bar, then it returns to the prompt.

## Step 3 — Unpack it on the server

```bash
ssh root@THE_VPS_IP
cd /var/www/shared
RELEASE=$(date +%Y%m%d-%H%M%S)
mkdir -p /var/www/releases/$RELEASE
unzip -q tii-release.zip -d /var/www/releases/$RELEASE
rm -f tii-release.zip
ls /var/www/releases/$RELEASE | head
```

*Expected:* you see `app`, `bootstrap`, `config`, `database`, `public`,
`resources`, `routes`, `storage`, `artisan`, `composer.json` and so on.

## Step 4 — Create the shared `.env`

The `.env` lives **outside** the release folders so that every future upload
keeps the same settings.

```bash
nano /var/www/shared/.env
```

Paste this and fill in every blank:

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
DB_PASSWORD=PASTE_THE_DATABASE_PASSWORD_HERE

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

Generate the two secrets:

```bash
# The app key
php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"

# The backup encryption key
php -r "echo base64_encode(random_bytes(32)).PHP_EOL;"
```

Paste the first into `APP_KEY` (keep the `base64:` prefix) and the second into
`BACKUP_ENCRYPTION_KEY`.

> **The backup key is the one you must never lose.** Every backup is encrypted
> with it. Save it in a password manager and in the credentials sheet at the
> end of this guide. Without it, the backups are unreadable.

Then secure it:

```bash
chown www-data:www-data /var/www/shared/.env
chmod 600 /var/www/shared/.env
```

## Step 5 — Link the `.env` into the release and install the dependencies

```bash
cd /var/www/releases/$RELEASE
ln -s /var/www/shared/.env .env
chown -R www-data:www-data /var/www/releases/$RELEASE

sudo -u www-data composer install --no-dev --optimize-autoloader --no-interaction --no-progress
sudo -u www-data npm ci --no-audit --no-fund
sudo -u www-data npm run build
```

*Expected:* the Composer and Vite output, ending with `✓ built`.

> **If `composer install` complains the lock file is out of date**, your
> `composer.lock` on your PC is stale. Fix it on your PC:
> ```powershell
> composer update --lock
> composer validate --no-check-publish
> ```
> then re-zip and re-upload.

## Step 6 — Point the site at the release and migrate the database

```bash
mkdir -p /var/www/shared/storage/app/public
mkdir -p /var/www/shared/storage/framework/{cache,sessions,views}
mkdir -p /var/www/shared/storage/logs
chown -R www-data:www-data /var/www/shared/storage

cd /var/www/releases/$RELEASE
rm -rf storage
ln -s /var/www/shared/storage storage
ln -s /var/www/shared/storage/app/public public/storage
chown -R www-data:www-data /var/www/releases/$RELEASE

sudo -u www-data php artisan migrate --force --no-interaction
sudo -u www-data php artisan optimize:clear
```

## Step 7 — Seed the demo content (optional)

```bash
cd /var/www/releases/$RELEASE
sudo -u www-data php artisan migrate --seed --force
```

Skip this if you are bringing the existing database across instead.

## Step 8 — Make the live folder point at this release

```bash
rm -f /var/www/trustincomeidea
ln -s /var/www/releases/$RELEASE /var/www/trustincomeidea
ls -l /var/www/
```

*Expected:* `trustincomeidea -> /var/www/releases/2026...`

## Step 9 — Save the deploy script for next time

Upload `deploy/deploy.sh` from your PC:

```powershell
scp d:\Trading-LMS\deploy\deploy.sh root@THE_VPS_IP:/var/www/shared/deploy.sh
```

On the server:

```bash
chmod +x /var/www/shared/deploy.sh
chown www-data:www-data /var/www/shared/deploy.sh
```

This script is what makes future updates one command. Keep going.

---

# Part C — Nginx, PHP and the workers

## Step 1 — The Nginx config

```bash
nano /etc/nginx/sites-available/trustincomeidea
```

Paste **only the HTTP block for now** — the certificate does not exist yet,
and Nginx refuses to start if `ssl_certificate` points at a missing file:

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
```

```bash
ln -sfn /etc/nginx/sites-available/trustincomeidea /etc/nginx/sites-enabled/
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl reload nginx
```

**Test that the app itself works** (this is the important check):

```bash
curl -I http://127.0.0.1/up
```

*Expected:* `HTTP/1.1 200 OK`. If this fails, the app is not working yet —
check `tail -50 /var/www/trustincomeidea/storage/logs/laravel.log`.

## Step 2 — Issue the certificate

```bash
apt install -y certbot python3-certbot-nginx
certbot --nginx -d trustincomeidea.com -d www.trustincomeidea.com
```

Certbot asks for an email, asks you to accept the terms (`Y`), asks whether to
share your email with the EFF (`N`), and then asks about the HTTP→HTTPS
redirect (`Y`).

*Expected:* `Successfully received certificate.`

> **If it fails:** the DNS change from Part D has not propagated yet. Wait 20
> minutes and try again. Check with `dig +short A trustincomeidea.com` — it
> must return the VPS IP.

## Step 3 — Enable HTTPS

Now add the HTTPS block. Re-open the file:

```bash
nano /etc/nginx/sites-available/trustincomeidea
```

Add this block **after** the one you already have:

```nginx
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

```bash
nginx -t && systemctl reload nginx
```

## Step 4 — Tune PHP

```bash
sed -i 's/^expose_php = .*/expose_php = Off/' /etc/php/8.3/fpm/php.ini
sed -i 's/^memory_limit = .*/memory_limit = 256M/' /etc/php/8.3/fpm/php.ini
sed -i 's/^upload_max_filesize = .*/upload_max_filesize = 32M/' /etc/php/8.3/fpm/php.ini
sed -i 's/^post_max_size = .*/post_max_size = 32M/' /etc/php/8.3/fpm/php.ini
sed -i 's/^max_execution_time = .*/max_execution_time = 120/' /etc/php/8.3/fpm/php.ini
systemctl restart php8.3-fpm
```

```bash
nano /etc/php/8.3/fpm/pool.d/www.conf
```

Set these (on a 1 vCPU / 4 GB box):

```ini
pm = dynamic
pm.max_children = 4
pm.start_servers = 2
pm.min_spare_servers = 1
pm.max_spare_servers = 3
pm.max_requests = 500
```

```bash
systemctl restart php8.3-fpm
curl -sI http://127.0.0.1/ | grep -i x-powered-by
```

*Expected:* **no output**. If it prints the PHP version, the Nginx
`fastcgi_hide_header` line is missing.

## Step 5 — Supervisor (the queue worker and the daily job)

```bash
mkdir -p /var/log/tii && chown www-data:www-data /var/log/tii
nano /etc/supervisor/conf.d/tii.conf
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

*Expected:* `tii-queue` and `tii-scheduler` both `RUNNING`.

---

# Part D — The domain (the client does this part)

The domain is in the client's account, so the client makes these changes — or
gives you hPanel access and you do it.

**Do this only after the certificate was issued** (Part C, step 2).

## The DNS changes

| Type | Host | Value | TTL |
|---|---|---|---|
| **A** | `@` | The VPS IP | 300 |
| **A** | `www` | The VPS IP | 300 |
| **MX** | `@` | `mail.trustincomeidea.com` (priority 10) | 300 |
| **TXT** | `@` | `v=spf1 include:_spf.hostinger.com ~all` | 300 |
| **TXT** | `default._domainkey` | The DKIM key from hPanel (copied exactly) | 300 |
| **TXT** | `_dmarc` | `v=DMARC1; p=none; rua=mailto:dmarc-reports@trustincomeidea.com; fo=1; pct=100` | 300 |

## Delete these

| Type | Host | Value | Why |
|---|---|---|---|
| A | `@` | `34.216.117.25` | Old AWS host — remove it |
| A | `@` | `54.149.79.189` | Old AWS host — remove it |

> **Two things are currently missing that must be added:** the `www` record
> (without it `www.trustincomeidea.com` does not resolve at all) and all four
> mail records (without them no email can be sent or received).
>
> The DKIM value must be copied **character for character**. One wrong
> character breaks email signing.

**Send the client this table to fill in.** If they will give you the hPanel
login instead, you do it yourself.

## Verify from your PC

```powershell
Resolve-DnsName trustincomeidea.com -Type A
Resolve-DnsName www.trustincomeidea.com -Type A
Resolve-DnsName trustincomeidea.com -Type MX
Resolve-DnsName trustincomeidea.com -Type TXT
```

Once HTTPS works reliably, raise the TTL to `3600`.

---

# Part E — Deploying updates (no Git needed)

This is the part that replaces GitHub Actions. You upload a new ZIP and run
one command.

## The one-command update

**On your PC**, make the ZIP (Part B, step 1) and upload it:

```powershell
cd d:\Trading-LMS
scp $zip root@THE_VPS_IP:/var/www/shared/tii-release.zip
```

**On the server:**

```bash
ssh root@THE_VPS_IP
cd /var/www/shared
RELEASE=$(date +%Y%m%d-%H%M%S)
mkdir -p /var/www/releases/$RELEASE
unzip -q tii-release.zip -d /var/www/releases/$RELEASE
rm -f tii-release.zip

cd /var/www/releases/$RELEASE
ln -s /var/www/shared/.env .env
sudo -u www-data composer install --no-dev --optimize-autoloader --no-interaction --no-progress
sudo -u www-data npm ci --no-audit --no-fund
sudo -u www-data npm run build
rm -rf storage && ln -s /var/www/shared/storage storage
ln -s /var/www/shared/storage/app/public public/storage
sudo -u www-data php artisan migrate --force --no-interaction
sudo -u www-data php artisan optimize:clear

# Swap the live folder over, then health-check it
rm -f /var/www/trustincomeidea
ln -s /var/www/releases/$RELEASE /var/www/trustincomeidea
curl -I http://127.0.0.1/up
```

*Expected:* `HTTP/1.1 200 OK`. If it is not 200, put the old one back:

```bash
rm -f /var/www/trustincomeidea
ln -s /var/www/releases/PUT_THE_OLD_RELEASE_NAME_HERE /var/www/trustincomeidea
```

## Make it a single command

The `deploy/deploy.sh` script that came with the project already handles
this. It looks for `tii-release.zip` in the shared folder and uses it when it
is there; otherwise it clones from a repository. So the **same** script works
for both hosting styles.

It was uploaded in Part B, step 9. Verify it is in place:

```bash
ls -l /var/www/shared/deploy.sh
```

If it is missing, upload it from your PC:

```powershell
scp d:\Trading-LMS\deploy\deploy.sh root@THE_VPS_IP:/var/www/shared/deploy.sh
```

```bash
chmod +x /var/www/shared/deploy.sh
chown www-data:www-data /var/www/shared/deploy.sh
```

**From now on, an update is two steps:**

```powershell
# On your PC — make the ZIP and upload it
cd d:\Trading-LMS
scp $zip root@THE_VPS_IP:/var/www/shared/tii-release.zip
```

```bash
# On the server
sudo -u www-data /var/www/shared/deploy.sh
```

*Expected output:*

```
[deploy ...] unpacking /var/www/shared/tii-release.zip into /var/www/releases/2026...
[deploy ...] installing composer dependencies
[deploy ...] installing npm dependencies
[deploy ...] building front-end assets
[deploy ...] running migrations
[deploy ...] activating release 2026...
[deploy ...] running health check
[deploy ...] health check passed (HTTP 200)
[deploy ...] deploy complete — live at release 2026...
```

If the health check fails, the script **restores the previous release
automatically** — the site never goes down because of a bad upload.

**The client's involvement: none.** You already have SSH.

## Content-only changes need no deploy

If you are only changing courses, lessons, FAQs, testimonials, prices or
pages, do it in the **admin panel** — no upload needed. The site reads that
content from the database.

Use the deploy only when the *code* changes.

---

# Part F — Email setup

The mail needs both the DNS records (Part D) and the Hostinger SMTP password.

## Get the SMTP password

The client gets it from hPanel → **Emails → Email Accounts → Manage →
SMTP**. Copy the password for the mailbox you want to send from.

Put it in the `.env`:

```bash
nano /var/www/shared/.env
```

```
MAIL_USERNAME=no-reply@trustincomeidea.com
MAIL_PASSWORD=THE_SMTP_PASSWORD_FROM_HPANEL
```

```bash
sudo supervisorctl restart tii-queue tii-scheduler
```

## Test it

```bash
cd /var/www/trustincomeidea
sudo -u www-data php artisan mail:check
```

*Expected:* `Test message sent to ...`

Then check the received message's headers for `SPF=pass` and `DKIM=pass`.

> **Do not use the client's main mailbox password.** Create a dedicated
> `no-reply@trustincomeidea.com` mailbox. If the site is compromised, only
> that mailbox is exposed.

---

# Part G — Final checks

Run these on the server:

```bash
curl -I https://trustincomeidea.com/
curl -sI https://trustincomeidea.com/ | grep -i x-powered-by       # expect nothing
curl -sI https://trustincomeidea.com/ | grep -iE 'strict-transport|content-security|referrer-policy'
supervisorctl status
cd /var/www/trustincomeidea && sudo -u www-data php artisan schedule:list
sudo -u www-data php artisan backup:run
sudo -u www-data php artisan backup:verify --file=/var/backups/tii/<THE_FILE>
certbot renew --dry-run
```

Then by hand:

- [ ] `https://trustincomeidea.com` loads, and `http://` redirects to it
- [ ] `https://www.trustincomeidea.com` works
- [ ] Sign in as admin → **System Status** → everything is green
- [ ] Admin → **Settings** → change `brand.name` → the title updates
- [ ] A student sees **Billing** → opens a receipt → prints it
- [ ] A certificate downloads and its verification URL shows the real domain
- [ ] The **Turn maintenance mode ON** button works, and OFF puts it back

---

# Part H — Handing over to the instructor

Your non-technical instructor does **not** need any of the above. They get
three things:

1. **The admin login** — `https://trustincomeidea.com/admin`
2. **Admin → System Status** — one page that says whether everything works,
   with buttons for maintenance mode, backups, test email and rebuilding
   certificate PDFs
3. **`notes/OWNER-RUNBOOK.md`** — a plain-language guide to the daily tasks

See `notes/OWNER-RUNBOOK.md`.

---

# Appendix 1 — Credentials sheet (send to the client, get it back)

```
=== VPS ===
VPS IP:
Root username:
Root password:
VPS plan / RAM:
Domain registrar:            (e.g. Spaceship)
hPanel URL:
hPanel username:
hPanel password:

=== Domain ===
Domain:                      trustincomeidea.com
DNS A record @  -> 
DNS A record www ->
DNS MX record  ->
DKIM public key:
DMARC record:

=== Email ===
Mailbox:                     no-reply@trustincomeidea.com
SMTP host:                   smtp.hostinger.com
SMTP port:                   465
SMTP password:

=== Application ===
APP_KEY:
Database name:               trustincomeidea
Database user:               trustincomeidea
Database password:
BACKUP_ENCRYPTION_KEY:       (write this down twice, in two safe places)
```

> Fill this in, then store it somewhere the client controls and you can reach
> — a shared password manager is ideal. **Never put these in a Git repo, a
> chat message, or a Word document that gets emailed around.**

---

# Appendix 2 — Troubleshooting

## The site shows "502 Bad Gateway"

PHP-FPM cannot reach the app.

```bash
systemctl status php8.3-fpm
tail -50 /var/log/nginx/error.log
```

## The site shows a 500 error

```bash
tail -50 /var/www/trustincomeidea/storage/logs/laravel.log
```

The most common cause is a wrong `DB_PASSWORD` in `/var/www/shared/.env`.

## The site loads but looks unstyled

The assets were not built.

```bash
ls -la /var/www/trustincomeidea/public/build/assets/
cd /var/www/trustincomeidea && sudo -u www-data npm run build
```

## A certificate will not download

The `public/storage` link is missing.

```bash
ls -l /var/www/trustincomeidea/public/storage
# if missing:
ln -s /var/www/shared/storage/app/public /var/www/trustincomeidea/public/storage
```

The instructor can also fix this from **Admin → System Status → Rebuild
certificate PDFs**.

## Emails are not arriving

```bash
cd /var/www/trustincomeidea && sudo -u www-data php artisan mail:check
dig +short MX trustincomeidea.com
```

The three usual causes: the MX record is missing, the SMTP password is wrong,
or the DKIM record was copied with a typo.

## The deploy rolled back

The health check failed, so the old release was restored — **the site is still
up**, which is the point. Find the cause:

```bash
tail -50 /var/log/tii/queue.log
tail -50 /var/www/trustincomeidea/storage/logs/laravel.log
```

Most often it is a `composer.lock` that does not match `composer.json`.

## Port 22 is blocked

The client must open it: hPanel → VPS → Firewall → inbound TCP 22, 80, 443.

## The disk is full

```bash
df -h
du -sh /var/www/releases/* | sort -h | tail
```

Old releases are pruned automatically (5 kept). To remove more:

```bash
rm -rf /var/www/releases/20260101-120000
```
