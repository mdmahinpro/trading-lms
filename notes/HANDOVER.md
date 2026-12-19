# Handover & AI-assistant guide

Everything a new developer (or an AI coding agent like Claude) needs to run this repo and
make safe changes. Read this before touching code.

---

## 1. What is committed vs. local-only

| Committed | Local only (gitignored) |
|---|---|
| `app/`, `resources/`, `routes/`, `config/`, `database/migrations+seeders` | `.env` (real keys: DB, AWS, mail, YouTube/OpenAI) |
| `public/` (assets, `poppins.css`), `certs/cacert.pem` | `vendor/`, `node_modules/` |
| `tests/`, `docs/`, `notes/` | `public/build/` (compiled CSS/JS) |
| `start-*.bat`, `.devdb/my.cnf` | `.devdb/data/`, `.devdb/logs/` (local MariaDB, holds DB keys) |
| `.env.example` | `storage/` caches and logs |

> A fresh clone has **no `.env`, no database, and no compiled assets**. Those must be set up.

---

## 2. Getting a clone running (first time)

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
```

Edit `.env` for local development:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8010
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306        # 3307 if you use the bundled .devdb MariaDB
DB_DATABASE=trading_academy
DB_USERNAME=root
DB_PASSWORD=
```

Then:

```bash
php artisan migrate --seed
php artisan serve --port=8010
```

**If the site looks unstyled → you forgot `npm run build`.** This is the most common
mistake after cloning.

### Windows
- `start-website.bat [port]` — starts the dev server (default 8010); finds PHP on PATH.
- `start-database.bat` — starts the bundled MariaDB on **port 3307** from `.devdb/my.cnf`.
  Needs a local MariaDB/MySQL install (auto-detected in `C:\Program Files\MariaDB*` or PATH).
- If you use `start-database.bat`, set `DB_PORT=3307`.

### Where PHP / Node are expected
- PHP 8.2+ (`pdo_mysql`, `mbstring`, `openssl`, `fileinfo`) on PATH.
- Node 20+ / npm on PATH.
- Composer 2.

---

## 3. Moving the existing data

The local database is **not** in git. To copy it to another machine:

```bat
:: export
"C:\Program Files\MariaDB 13.1\bin\mariadb-dump.exe" -u root -proot -P 3307 trading_academy > trading_academy.sql

:: import (on the new machine)
mysql -u root -p trading_academy < trading_academy.sql
```

Keeping a dump in `notes/` or as a private release asset is fine — **never commit it** if it
contains real student data.

---

## 4. Map of the codebase

| Path | Responsibility |
|---|---|
| `routes/web.php` | Public pages, student area, progress endpoint |
| `routes/admin.php` | Admin CRUD + playlist import |
| `routes/auth.php` | Login/register |
| `app/Http/Controllers/LearnController.php` | Lesson page + watch-time progress (95% auto-complete) |
| `app/Http/Controllers/Admin/LessonController.php` | Lesson save + one-click YouTube import |
| `app/Services/YouTubeService.php` | URL/ID parsing, playlist fetch, durations |
| `resources/views/app/learn/lesson.blade.php` | **Custom Vimeo-style video player** + progress logic |
| `resources/css/app.css` | Design tokens (`--color-gold`, etc.) + `.vb-*` player styles |
| `resources/views/public/*` | Marketing site |
| `resources/views/admin/*` | Back office |
| `docs/` | Feature notes (AI assistant, video/playlist, knowledge base) |

### The lesson player (important)
- YouTube iframe is hidden behind an **opaque click shield** (no YouTube branding).
- **The shield must never paint over the picture.** It masks YouTube's own chrome with two
  flat black bands — 4rem at the top, 4.5rem at the bottom — drawn once each with
  `background-size` and `no-repeat`. The middle of the frame carries no paint at all, so
  the colours are exactly what YouTube renders. A band that fades to transparent dims the
  video underneath it and reads as a dark, soft-edged band across the frame.
- The **control bar** (`.vb-chrome`) sits on top of the shield's bottom band, so it must
  stay translucent — it must not paint solid black again, or the strip is darkened twice.
- The **watermark** is upright text inside the top black band. Rotated columns with a soft
  shadow sat on the picture and read as a blurred smear down both edges. Keep it upright,
  keep it inside the band, and give it a tight one-pixel shadow — never a blur.
- The old `yt-cover-top` / `yt-cover-bottom` plates are gone; the shield owns the masking.
- All controls are ours: play, ±10 s, volume (persisted), quality menu, speed menu,
  progress with buffered track, fullscreen, keyboard shortcuts.
- **Quality menu is honest:** YouTube may only offer `auto`; the UI shows what actually plays.
  Guaranteed 480/720/1080 needs self-hosted HLS or Vimeo/Mux/Bunny.
- Do **not** break: click shield, `watched` accumulation (forward playback only), the 95%
  auto-complete, or "Mark as complete".
- **The video autoplays.** The embed starts muted (`autoplay: 1`, `mute: 1`) because
  browsers block unmuted autoplay, and the student's own volume is restored in the
  `onStateChange` handler when the player reports `PLAYING`. Turning autoplay off again
  means every student has to press play.
- **Player errors are specific.** `showPlayerError(code)` translates the YouTube error
  code (100 / 101 / 150 / 153 / 2 / 5) into a sentence the student can act on. Do not
  replace it with one blanket "could not load" box — that is what hid the real reason.
  The `window.YT` fallback waits 15 s, not 6 s, so a slow download is not a failure.
- The admin course editor has one **Save course** button that commits the whole course
  (fields + playlist link) in a single request. The fields still autosave on their own.

---

## 5. Rules for making changes

1. **Never commit secrets.** `.env`, DB dumps, `vendor/`, `node_modules/`, `public/build/`,
   `.devdb/data/` stay out.
2. **Rebuild assets** (`npm run build`) whenever you touch Blade classes or CSS, then hard-refresh.
3. **Run tests:** `php artisan test`.
4. **Don't rename public routes** without updating `route()` calls and tests.
5. **Keep the player provider-agnostic** so a future Vimeo/HLS switch stays easy.
6. Migrations only — no manual schema edits.

### 5.1 Background mail (queued)

All transactional mail is queued (`QUEUE_CONNECTION=database`) and sent by a
worker, so a slow or failing SMTP provider never blocks a request and never
silently drops a message.

```bash
# run the worker (or use a cron entry — see below)
php artisan queue:work --stop-when-empty --tries=3

# cron, once a minute (shared hosting / cPanel)
* * * * * cd /home/user/domain && php artisan queue:work --stop-when-empty --tries=3 >> /dev/null 2>&1
```

- **Mailer:** set `MAIL_MAILER=failover` in production. It tries SMTP first and
  falls back to the `log` driver if the provider is down or out of quota, so a
  message is never lost. `MAIL_PORT=465` with `MAIL_SCHEME=smtp` (implicit SSL).
- `MAIL_FROM_ADDRESS` **must equal** `MAIL_USERNAME` or Gmail/Outlook will
  junk the mail.
- **Failures are visible:** jobs that cannot be delivered land in `failed_jobs`
  and are listed on the admin dashboard. Retry with `php artisan queue:retry`.
- Mail bodies are plain text (`app/Mail/PlainTextMail.php`). `Mailable::text()`
  expects a Blade view path, so raw bodies are passed as an `HtmlString`.
- Route URLs are resolved in the controller and passed into the mailable — the
  body is rendered when the job runs, outside a request context.

---

## 6. Deployment (shared hosting)
- `composer install --no-dev --optimize-autoloader`
- `npm ci && npm run build`
- `.env` with `APP_ENV=production`, `APP_DEBUG=false`, real `APP_KEY`, DB + mail creds
- `php artisan migrate --force` then `config:cache route:cache view:cache`
- No queue worker/websocket needed (`QUEUE_CONNECTION=sync`, `BROADCAST_CONNECTION=log`).

---

## 7. Open items
See `notes/PROJECT-SPEC.md` → **Open**: payment method, support-ticket decision,
monthly-giveaway details.
