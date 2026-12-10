# Trading LMS — Trading Path Academy

A Laravel 12 learning-management platform for a trading academy: public marketing
site, enrolled-student area with a custom video player, and an admin back office for
courses, lessons, memberships, support and site content.

- **Public site** — landing page, courses, reviews, FAQ, contact.
- **Student area** — course enrolment, lesson player with watch-progress tracking,
  95 % auto-completion, personalised AI assistant.
- **Admin** — courses/modules/lessons (incl. one-click YouTube playlist import),
  enrolments, VIP membership, tickets, testimonials, FAQs, settings.

> **Handover status:** see [`notes/HANDOVER.md`](notes/HANDOVER.md) to run a clone and make
> safe changes, [`notes/PROJECT-SPEC.md`](notes/PROJECT-SPEC.md) for the full specification,
> and [`docs/`](docs) for AI-assistant, video and knowledge-base notes.

---

## Tech stack

| Layer | Choice |
|---|---|
| Framework | Laravel 12 (PHP ^8.2) |
| Front end | Blade + Alpine.js 3 + Tailwind CSS 4 (Vite 6) |
| Database | MySQL / MariaDB (dev: local MariaDB 13 on port 3307) |
| Auth | Laravel session + Breeze-style controllers |
| Video | YouTube IFrame API behind a custom Vimeo-style control layer |
| Tests | PHPUnit 11 |

---

## Local setup

### 1. Requirements
- PHP 8.2+ with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`
- Composer 2, Node 20+, npm
- MySQL or MariaDB (any recent version)

### 2. Install
```bash
composer install
npm install
cp .env.example .env        # Windows: copy .env.example .env
php artisan key:generate
```

### 3. Configure `.env` for local development
`.env.example` is production-oriented. For local use set at least:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8010

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306                # use 3307 if you run the bundled .devdb MariaDB
DB_DATABASE=trading_academy
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Database + assets
```bash
php artisan migrate --seed
npm run build               # or: npm run dev  (live reload)
php artisan serve --port=8010
```

Open **http://127.0.0.1:8010**. Admin routes live under `/admin`.

> Compiled assets (`public/build`) are **gitignored** — a fresh clone has no CSS
> until you run `npm run build` or `npm run dev`. This is the #1 cause of an
> "unstyled site" after cloning.

### Windows convenience scripts
- `start-database.bat` — starts the bundled local MariaDB with `.devdb/my.cnf`
  (port **3307**). Requires MariaDB installed at `C:\Program Files\MariaDB 13.1`;
  adjust the path if yours differs.
- `start-website.bat` — serves the app on **port 8010**.
- If you use those scripts, also set `DB_PORT=3307` in `.env`.

---

## The lesson video player

`resources/views/app/learn/lesson.blade.php` + `.vb-*` styles in
`resources/css/app.css`.

A YouTube iframe is placed behind an opaque **click shield**, so none of YouTube's
own chrome (title, share, "Watch on YouTube") is visible; every control is ours.

| Control | Behaviour |
|---|---|
| Centre play / click video | Play / pause; replay icon when ended |
| Seek bar | Gold played track, grey buffered track, hover time tooltip |
| Volume | Expanding 0–100 slider, mute restores last level, remembered in `localStorage` |
| Quality | Gear → Quality: **Auto** plus the real levels YouTube reports (1080p/720p/480p/360p). Checkmark mirrors the quality that is *actually* playing |
| Speed | Gear → Speed: 0.5×–2× |
| Skip | ±10 seconds |
| Fullscreen | Real fullscreen on the whole player wrapper |
| Keyboard | `Space`/`K` play, `←`/`→` ±10 s, `↑`/`↓` volume, `M` mute, `F` fullscreen, `0`–`9` seek, `Esc` close menus |

**Important:** YouTube treats a requested quality as a *suggestion* and may return
only `auto`, so manual 480/720/1080 cannot be guaranteed inside a YouTube embed.
The UI reflects what actually plays rather than pretending. Guaranteed resolutions
require self-hosting (HLS ladder) or a provider such as Vimeo/Mux/Bunny.

Progress tracking lives in `LearnController@progress`: only genuine forward playback
counts, lessons auto-complete at **≥ 95 %**, and *Mark as complete* is a manual
fallback that works even when the video cannot load.

---

## Testing

```bash
php artisan test
```

Suites cover the LMS flow, lesson progress + RAG, public site and YouTube URL parsing.

---

## Project layout

```
app/Http/Controllers/        Web, Admin and Auth controllers
app/Services/                YouTubeService (IDs, playlists, durations)
app/Support/helpers.php      setting() etc.
resources/css/app.css        Design tokens + .vb-* player styles
resources/views/
  layouts/                   public / app / admin shells
  app/learn/lesson.blade.php Custom video player
  public/  admin/            Public site and back office
routes/                      web.php, admin.php, auth.php
docs/                        AI assistant, video and knowledge-base notes
```

---

## Deployment notes

- Run `composer install --no-dev --optimize-autoloader` and `npm ci && npm run build`.
- Set `APP_ENV=production`, `APP_DEBUG=false`, and a real `APP_KEY`.
- `php artisan migrate --force`, then cache config/routes/views.
- Because the queue is `sync` and broadcast is `log`, no queue worker or websocket
  server is required (shared hosting friendly).
- Never commit `.env`, `vendor/`, `node_modules/`, `public/build/`, `storage/*` caches
  or the local `.devdb/data` database.
