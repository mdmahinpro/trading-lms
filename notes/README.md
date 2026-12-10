# Notes

Project knowledge for developers and AI coding assistants.

| File | Contents |
|---|---|
| [`PROJECT-SPEC.md`](PROJECT-SPEC.md) | Full product specification: pages, features, confirmed decisions, open items |
| [`HANDOVER.md`](HANDOVER.md) | How to run a clone, move the database, find things, and make safe changes |
| [`../docs/`](../docs) | Feature notes: AI assistant, video & playlist, knowledge base |

## Quick start
```bash
composer install && npm install && npm run build
cp .env.example .env && php artisan key:generate
php artisan migrate --seed && php artisan serve --port=8010
```
Windows shortcuts: `start-database.bat` (MariaDB on 3307) and `start-website.bat` (port 8010).

## At a glance
- **Stack:** Laravel 12 · Blade + Alpine 3 + Tailwind 4 · MySQL/MariaDB · PHPUnit 11
- **Theme:** black & gold
- **Learner path:** register → admin approval → enroll on course page → admin approval → My Courses → lessons with progress
- **Video:** YouTube unlisted playlists, custom Vimeo-style player (no YouTube chrome)
- **AI chat:** RAG grounded in one knowledge-base document
- **Public-repo rule:** no secrets, no DB dumps, no client financial data.
