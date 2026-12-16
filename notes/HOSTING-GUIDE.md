# Host the site on your VPS and connect the domain

A step-by-step guide for `trustincomeidea.com` on a Hostinger KVM VPS 1, plus
the answer to "will my code changes go live automatically?"

Everything here assumes a fresh Ubuntu 24.04 VPS. The detailed reference for
each component is in `notes/VPS-DEPLOYMENT.md`; this file is the ordered
path from zero to a live domain.

---

## The short answer on auto-deploy

**Yes, once you complete Step D below — but not until the code is in Git.**

Right now the situation is this:

| | State |
|---|---|
| Git repository | Exists, on branch `main`, remote is `github.com/mdmahinpro/trading-lms.git` |
| Committed | Only the original commit (`e28c62f`) |
| **Your work** | **96 changed entries (57 modified, 39 new) — all uncommitted and unpushed** |
| Deploy script | Written (`deploy/deploy.sh`) |
| Auto-deploy workflow | Written (`.github/workflows/deploy.yml`) |

So the Laravel 13 upgrade, the certificates, the POS receipt, the security
headers, the backups and the VPS documentation **exist only on this
computer**. Until they are committed and pushed, the VPS has nothing to
deploy. Step D is that step.

After Step D, every `git push` to `main` deploys to the live site on its own.

---

# Part A — Prepare the VPS

Do this once. It takes about 20 minutes.

## A1. Point a temporary A record at the VPS

In the **Spaceship** DNS zone editor for `trustincomeidea.com`:

```
Type: A     Host: @     Value: <your VPS IPv4>     TTL: 300
```

Use TTL **300** during the setup so changes are quick to test, and raise it to
3600 at the end. Keep the existing AWS A records for now — they are removed in
Step C5.

## A2. Connect as root

```bash
ssh root@<your-vps-ip>
```

## A3. Run the base setup

Paste the whole block:

```bash
apt update && apt upgrade -y

# 2 GB of swap — a 4 GB box needs it or the OOM killer takes out PHP-FPM
fallocate -l 2G /swapfile
chmod 600 /swapfile
mkswap /swapfile
swapon /swapfile
echo '/swapfile none swap sw 0 0' >> /etc/fstab

apt install -y software-properties-common git unzip curl ca-certificates \
                nginx mariadb-server redis-server supervisor mariadb-client

# PHP 8.3
add-apt-repository -y ppa:ondrej/php
apt update
apt install -y php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring \
               php8.3-xml php8.3-curl php8.3-gd php8.3-zip php8.3-bcmath \
               php8.3-intl

# Composer
curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Node 20 (for the Vite build)
curl -fsSL https://deb.nodesource.com/setup_20.x | bash -
apt install -y nodejs
```

## A4. Create the user and the directory layout

```bash
adduser --disabled-password --gecos "" tii
usermod -aG www-data tii

mkdir -p /var/www/releases /var/www/shared
chown -R www-data:www-data /var/www
chmod 755 /var/www
```

## A5. Create the database

```bash
mysql -u root <<'SQL'
CREATE DATABASE trustincomeidea CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'trustincomeidea'@'127.0.0.1' IDENTIFIED BY 'CHANGE_THIS_PASSWORD';
GRANT ALL PRIVILEGES ON trustincomeidea.* TO 'trustincomeidea'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL
```

## A6. Install the deploy script

From your computer:

```bash
scp deploy/deploy.sh root@<your-vps-ip>:/var/www/shared/deploy.sh
ssh root@<your-vps-ip> "chmod +x /var/www/shared/deploy.sh && chown www-data:www-data /var/www/shared/deploy.sh"
```

---

# Part B — Push the code and make the first deploy

## B1. Commit and push your work

This is the important step. Do it from your computer:

```bash
cd /path/to/Trading-LMS

# Review what is about to be committed
git status

# Add everything (secrets are excluded by .gitignore)
git add -A

# Commit
git commit -m "feat: Laravel 13 upgrade, certificates, POS receipt, security headers, VPS tooling"

# Push
git push origin main
```

Check that `git status` afterwards reports a clean tree, and confirm on
GitHub that the new commit is on `main`.

### Check the lock file before you push

`composer install` on the VPS reads `composer.lock`. If that lock does not
match `composer.json`, the install fails and the deploy never happens.

```bash
composer validate --no-check-publish
```

If it complains that the lock is not up to date, regenerate it:

```bash
composer update --lock
composer validate --no-check-publish   # must now say "is valid"
```

> This is not hypothetical: the lock file in this repository was stale,
> because `minimum-stability` was changed from `dev` to `stable` after the
> lock had been generated. It has been regenerated and now validates clean,
> with no change to any installed package version.

> **Before you commit:** confirm `.env` is *not* staged. It is in `.gitignore`,
> and the gitignore also excludes `.devdb/.env.*`, `*.sql` and the backup
> material. Run `git status` and look for any file containing a real password
> before you push.

## B2. Create the shared `.env` on the VPS

```bash
ssh root@<your-vps-ip>
cd /var/www/shared
```

Create the file with these values — the blanks are the ones you must fill in:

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
BACKUP_DESTINATIONS=
BACKUP_RETENTION_DAYS=14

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

Then generate the app key and set the permissions:

```bash
# Generate the application key
cd /var/www/releases   # any directory is fine, the command just needs the app
php artisan key:generate --show

# Paste the output into APP_KEY above, then:
chown www-data:www-data /var/www/shared/.env
chmod 600 /var/www/shared/.env
```

> **Backup encryption key:** generate one with
> `php -r "echo base64_encode(random_bytes(32));"` and put it in
> `BACKUP_ENCRYPTION_KEY`. **Write it down somewhere safe.** Without it, every
> backup you have ever taken is unreadable.

> **The server installs without dev dependencies.** `deploy.sh` runs
> `composer install --no-dev`, so `phpunit` and the other dev tools are *not*
> on the VPS. That is deliberate — the test suite runs in GitHub Actions before
> the code is deployed. Do not expect `php artisan test` to work on the
> server.

## B3. Run the first deploy

```bash
sudo -u www-data /var/www/shared/deploy.sh
```

The script clones the repository, installs the dependencies, builds the assets,
runs the migrations, switches the symlink and then health-checks the site. If
the health check fails it rolls back to the previous release automatically.

Watch for `deploy complete — live at commit <hash>`.

## B4. Seed the database (optional)

If you want the demo courses, FAQs and testimonials on the new server:

```bash
cd /var/www/trustincomeidea
sudo -u www-data php artisan migrate --seed --force
```

Skip this if you would rather import your existing data instead. To move the
current database across, use the encrypted backup tooling:

```bash
# On this computer, make a backup
php artisan backup:run

# On the VPS, restore it
cd /var/www/trustincomeidea
sudo -u www-data php artisan backup:restore --file=<path-to-backup.enc>
```

---

# Part C — Nginx, TLS and the domain

## C1. Nginx site config

```bash
nano /etc/nginx/sites-available/trustincomeidea
```

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name trustincomeidea.com www.trustincomeidea.com;

    root /var/www/trustincomeidea/public;
    index index.php;

    # Certbot writes its challenge here.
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

    # Do not advertise the PHP version.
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

    # Vite's hashed assets can be cached for a year.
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
ln -sfn /etc/nginx/sites-available/trustincomeidea /etc/nginx/sites-enabled/
rm -f /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx
```

## C2. PHP-FPM, tuned for a 1 vCPU / 4 GB box

```bash
nano /etc/php/8.3/fpm/pool.d/www.conf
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
pm.max_children = 4
pm.start_servers = 2
pm.min_spare_servers = 1
pm.max_spare_servers = 3
pm.max_requests = 500
```

And in `/etc/php/8.3/fpm/php.ini`:

```ini
memory_limit = 256M
upload_max_filesize = 32M
post_max_size = 32M
max_execution_time = 120
expose_php = Off
```

```bash
systemctl restart php8.3-fpm
```

## C3. Supervisor for the queue worker and scheduler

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

## C4. The TLS certificate

```bash
apt install -y certbot python3-certbot-nginx
certbot --nginx -d trustincomeidea.com -d www.trustincomeidea.com
```

Answer **yes** when it offers to redirect HTTP to HTTPS.

Certbot renews automatically, but only while the timer is running. Check it:

```bash
systemctl list-timers | grep certbot
certbot renew --dry-run
```

## C5. Switch the DNS in Spaceship

Only after the certificate was issued successfully:

1. **Delete** the two AWS A records (`34.216.117.25`, `54.149.79.189`).
2. **Add** `A` `@` → your VPS IP.
3. **Add** `A` `www` → your VPS IP. *There is currently no `www` record at all,
   so `www.trustincomeidea.com` does not resolve.*
4. **Add** the MX, SPF, DKIM and DMARC records from `notes/DNS-RECORDS.md`.
5. Leave the TTL at 300 for now.

Confirm:

```bash
dig +short A trustincomeidea.com
dig +short A www.trustincomeidea.com
dig +short MX trustincomeidea.com
```

## C6. Verify and raise the TTL

```bash
curl -I https://trustincomeidea.com/
curl -I https://www.trustincomeidea.com/
curl -sI https://trustincomeidea.com/ | grep -iE 'strict-transport|content-security'
```

Once everything answers over HTTPS, raise the TTL to 3600 in Spaceship.

---

# Part D — Turn on automatic deployment

Once this is done, **every `git push` to `main` goes live on its own.** No
manual SSH, no manual `composer install`, no manual asset build.

## D1. Create a deploy key on the VPS

On your computer:

```bash
ssh-keygen -t ed25519 -C "tii-deploy" -f ~/.ssh/tii_deploy
```

That creates `~/.ssh/tii_deploy` (private) and `~/.ssh/tii_deploy.pub`
(public). Copy the public key to the VPS:

```bash
ssh root@<your-vps-ip> "mkdir -p /home/tii/.ssh && echo '$(cat ~/.ssh/tii_deploy.pub)' >> /home/tii/.ssh/authorized_keys && chown -R tii:tii /home/tii/.ssh && chmod 700 /home/tii/.ssh && chmod 600 /home/tii/.ssh/authorized_keys"
```

Give the deploy user passwordless sudo for exactly the command the workflow
runs. The workflow's SSH step is:

```
sudo -u www-data /var/www/shared/deploy.sh
```

so the sudoers entry must match that command, not a list of binaries:

```bash
ssh root@<your-vps-ip> "echo 'tii ALL=(root) NOPASSWD: /usr/bin/sudo -u www-data /var/www/shared/deploy.sh' > /etc/sudoers.d/tii-deploy && chmod 440 /etc/sudoers.d/tii-deploy && visudo -c"
```

`visudo -c` must print a syntax check. If it complains, fix the file before
continuing — a broken sudoers entry locks you out of `sudo` on the server.

The deploy script itself runs as `www-data`, so it needs no further sudo
rights of its own.

Test the whole chain exactly as the workflow will run it:

```bash
ssh -i ~/.ssh/tii_deploy tii@<your-vps-ip> "sudo -u www-data /var/www/shared/deploy.sh"
```

That should print the deploy log. If it says "sudo: a password is required",
the sudoers entry is wrong.

> The `www-data` user must be able to read the script and write to
> `/var/www/releases` and `/var/www/shared`. The commands in Part A4 set that
> up.

## D2. Add the secrets to GitHub

In the repository on GitHub: **Settings → Secrets and variables → Actions →
New repository secret**.

| Secret | Value |
|---|---|
| `VPS_HOST` | Your VPS IP address |
| `VPS_USER` | `tii` |
| `VPS_SSH_KEY` | The **contents** of `~/.ssh/tii_deploy` (the private key) |
| `VPS_KNOWN_HOSTS` | The output of `ssh-keyscan -H <your-vps-ip>` |

Those four are the only secrets the workflow reads. The key is always
written to `~/.ssh/deploy_key` inside the runner, so you do not need to
create it.

To add the private key on the GitHub web UI, open the file and paste the whole
thing including the `-----BEGIN OPENSSH PRIVATE KEY-----` and
`-----END OPENSSH PRIVATE KEY-----` lines.

## D3. Make the workflow visible

The workflow file must be committed and pushed for GitHub to run it:

```bash
git add .github/workflows/deploy.yml deploy/deploy.sh
git commit -m "ci: deploy to VPS on push to main"
git push origin main
```

## D4. Confirm it works

Watch the run on GitHub: **Actions → Deploy to VPS**. The log shows the
release, the commit, the health check and the final line
`deploy complete — live at commit <hash>`.

Then make a trivial change and push it to see the loop close:

```bash
echo "<!-- deployed $(date) -->" >> resources/views/public/home.blade.php
git add -A
git commit -m "chore: touch"
git push origin main
```

---

# How auto-deploy behaves

```
git push origin main
        │
        ▼
GitHub Actions starts
        │
        ├─ Runs the test suite        ← a failing test stops the deploy
        │
        ├─ SSHes into the VPS
        │
        └─ Runs deploy/deploy.sh
                │
                ├─ clones main into /var/www/releases/<timestamp>
                ├─ composer install --no-dev
                ├─ npm ci && npm run build
                ├─ links storage/ to the shared storage tree
                ├─ php artisan migrate --force        ← runs BEFORE going live
                ├─ points the symlink at the new release   ← atomic, last step
                ├─ clears config, cache, route and view caches
                ├─ restarts the queue worker and scheduler
                ├─ health-checks /up
                │       └─ fails → rolls back to the exact previous release
                └─ removes all but the 5 newest releases
```

**Your data is never touched by a deploy.** The database is migrated, never
replaced, and the `.env` and the `storage` directory are shared across
releases, so uploaded files and generated certificates survive.

### Things worth knowing

- **A failed deploy does not take the site down.** The new release is built
  first and the symlink is only moved afterwards. If the health check fails,
  the script restores the exact release that was live before, clears its caches
  and restarts the workers on it.
- **A failing test stops the deploy.** The workflow runs the test suite before
  it touches the server.
- **The `.env` is never overwritten by a deploy.** It lives in
  `/var/www/shared/.env` and every release symlinks to it.
- **Uploaded files and certificates survive every deploy.** The release's
  `storage/` is a symlink to `/var/www/shared/storage`, and `public/storage`
  points into it. The public disk holds the issued certificate PDFs, so this
  link must exist or every certificate download returns a 404.
- **Cache clearing happens automatically.** If a deploy ever looks stale, that
  is what was missed.
- **The queue worker is restarted on each deploy** so it picks up the new code.
- **A migration that breaks the site aborts before going live.** `migrate` runs
  against the new release *before* the symlink moves, so a failed migration
  leaves the old release serving traffic. The migration itself is not undone —
  a half-applied migration needs a manual fix — so write migrations so they
  can run twice safely (`Schema::hasTable` checks and `updateOrCreate`).

### If you want to deploy without pushing

```bash
ssh tii@<your-vps-ip> 'sudo -u www-data /var/www/shared/deploy.sh'
```

---

# Part E — The mail records (do this before the client sees a mail)

The domain has **no MX, SPF, DKIM or DMARC records at all**, so no mail can be
sent or delivered yet. Follow `notes/DNS-RECORDS.md`:

| Type | Host | Value |
|---|---|---|
| MX | `@` | `mail.trustincomeidea.com` (priority 10) |
| TXT | `@` | `v=spf1 include:_spf.hostinger.com ~all` |
| TXT | `default._domainkey` | the DKIM key from hPanel, copied verbatim |
| TXT | `_dmarc` | `v=DMARC1; p=none; rua=mailto:dmarc-reports@trustincomeidea.com; fo=1; pct=100` |

The DKIM selector must match the one hPanel shows. Then test:

```bash
php artisan mail:check
```

Start with `p=none` in DMARC and tighten to `quarantine` and then `reject`
after a week of clean reports.

---

# Part F — Final checklist

```bash
# Site responds
curl -I https://trustincomeidea.com/

# No PHP version is leaked
curl -sI https://trustincomeidea.com/ | grep -i x-powered-by   # expect nothing

# Security headers are present
curl -sI https://trustincomeidea.com/ | grep -iE 'strict-transport|content-security|referrer-policy|x-frame'

# The scheduler and the queue worker are running
supervisorctl status
php artisan schedule:list

# A backup runs and can be verified
php artisan backup:run
php artisan backup:verify --file=<the file it just wrote>

# Certificate renewal works
certbot renew --dry-run
```

Then check these by hand:

- [ ] `https://trustincomeidea.com` loads and `http://` redirects to it
- [ ] `https://www.trustincomeidea.com` works
- [ ] Log in as the admin, change **Settings → Brand → brand.name**, and the
      title updates
- [ ] A student sees **Billing → View receipt** and can print it
- [ ] A certificate downloads and the printed verification URL points at
      `trustincomeidea.com`
- [ ] A push to `main` deploys on its own
