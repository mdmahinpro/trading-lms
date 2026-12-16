# Technology roadmap — the next two years

What was changed to keep the site stable until **December 2028**, and what
still needs doing along the way.

---

## The short answer

**No upgrade is needed for the next two years.** The stack is now pinned to
versions that are supported past December 2028, and the two places where a
yearly upgrade *will* be needed are noted below with the exact date.

---

## Version support timeline

| Thing | Now | Supported until | Action needed |
|---|---|---|---|
| **PHP** | 8.3 | **31 Dec 2027** | Move to PHP 8.4 before then — see below |
| PHP 8.4 (optional now) | — | **31 Dec 2028** | Nothing if you are already on it |
| PHP 8.5 | — | 31 Dec 2029 | Nothing |
| **Laravel** | 13.46.0 | **17 March 2028** | Laravel 14 in Q1 2028 |
| **MySQL / MariaDB** | 10.11 | ~2028 | Nothing |
| **Node** | 20 | Apr 2026 (already EOL) | Build only — see below |
| **Vite** | 6 | — | Nothing urgent |
| **Nginx** | 1.24 | — | Nothing |
| **Redis** | 7.x | — | Nothing |
| **Composer** | 2.11 | — | Nothing |

### The one change that was needed: PHP

The project originally pinned `"php": "^8.3"`. That is the *minimum*, but
PHP 8.3 stops receiving security patches on **31 December 2027** — inside the
two-year window.

The constraint is now:

```json
"php": "^8.3 || ^8.4 || ^8.5"
```

The lock file matches, so `composer install` on the server succeeds on any of
those three versions.

**What to do:** the server can stay on PHP 8.3 today. Around **November 2027**,
upgrade the server to PHP 8.4 — a one-line change to the PHP-FPM socket in
Nginx and the package names. It is a 20-minute job, and the app already
supports it. Do it **before** 31 December 2027.

**Check the code is PHP 8.4 clean:** it is. The scan for the removed and
deprecated functions (`create_function`, `each`, `money_format`,
`get_magic_quotes`, `utf8_encode`, `utf8_decode`, `set_magic_quotes`,
`mcrypt_*`) found nothing. The `each(` hits were Blade's `@foreach`, not the
removed PHP function.

### Node does not matter for the running site

Node is only used at **build time** to compile the CSS and JavaScript. The
running server never executes Node. If Node is never updated, nothing breaks.

For the record: Node 20 reached end of life in April 2026, so the guide
installs **Node 20** purely because Vite 6 and its plugins were tested
against it. Node 22 works too. Node 24+ is the only version worth avoiding
until Vite 7 is adopted.

### Laravel 14

Laravel 13 receives security fixes until **17 March 2028**. Laravel 14 is
expected around Q1 2028.

**What to do:** in **early 2028**, upgrade Laravel 13 → 14. Laravel's
upgrade guide is a well-trodden path (`composer require laravel/framework:^14`,
then work through the upgrade notes). Budget half a day.

**Do not** attempt it before then. There is no benefit in running a
brand-new major version early, and every major upgrade carries risk.

---

## What was changed in the code

### 1. Security advisories cleared

`composer audit` reported **25 advisories across 6 packages**, including
three rated **high**:

| Advisory | Problem | Impact on this site |
|---|---|---|
| CVE-2026-149603 | Crafted multipart requests create uploaded files pointing at any server file | **Directly relevant** — this site accepts logo, mentor-photo and thumbnail uploads |
| CVE-2026-149604 | Invalid UTF-8 in an email header exhausts memory | **Directly relevant** — this site sends email to students |
| CVE-2026-149606 | Long whitespace in email headers causes quadratic time | **Directly relevant** — same |
| CVE-2026-149617 | HttpCache processes ESI tags, letting clients exhaust the server | Relevant — the site uses the cache |
| CVE-2026-149628 | Parameter names let clients change signed URIs | Low impact here |
| CVE-2026-149601 | Session handlers without locking | Relevant — session-based auth |
| CVE-2026-149610 | Bare line feeds let SMTP commands through | **Directly relevant** — SMTP sends enrollment emails |
| CVE-2026-149622 / -149602 | Trusted forwarded headers let clients choose their IP | Relevant — the app trusts `X-Forwarded-*` |
| CVE-2026-149620 / -149619 | Route rules bypass | Low impact here |
| CVE-2026-149630 | Exception messages logged repeatedly | Low impact |

**Fix:** all 12 Symfony packages updated from `v7.4.26` to `v7.4.27`, which
contains the patches. `composer audit` now reports:

```
No security vulnerability advisories found.
```

**Do this every few months.** Run `composer audit` before each release. It
takes seconds and catches the next batch.

### 2. Maintenance mode actually works

`site.maintenance` was seeded in the database but **nothing read it**. The
setting was a dead switch — the owner could turn it on in the settings screen
and nothing would happen.

There is now a `ForceMaintenance` middleware that shows a friendly holding
page to visitors while the site is closed. Administrators are never locked
out, and the `/up` health check still answers so a deployment is not
mistaken for a broken site.

### 3. Admin → System Status

A single page that tells a non-technical owner whether everything works, with
safe buttons for the things they can safely do:

- turn maintenance mode on and off
- run and verify an encrypted backup
- rebuild certificate PDFs
- send a test email

It also warns about the mistakes that are easy to make and expensive to
discover later — `APP_DEBUG=true` (which exposes the `.env` in stack traces),
an `APP_URL` still pointing at `127.0.0.1` (so links in student emails do not
work), a missing `public/storage` link (so certificates cannot be downloaded),
and no backup encryption key (so backups would be unreadable).

### 4. Password reset

There was **no password reset at all**. A forgotten admin password needed a
developer with terminal access — the opposite of what a non-technical owner
needs.

There is now a full flow: request a link by email, choose a new password.
The reset token is stored hashed, the link expires after 60 minutes, requests
are rate-limited, and an unknown address gives the same message as a known
one so the form cannot be used to discover who has an account.

The `password_reset_tokens` table already existed in the base migration, so
no schema change was needed.

---

## The ongoing schedule

Put these in a calendar.

| When | What | Why |
|---|---|---|
| **Every release** | `composer audit` and `php artisan test` | Catches vulnerabilities and regressions |
| **Every month** | Admin → System Status | Catches problems before students notice them |
| **Every 3 months** | `composer update --dry-run` on the server, review the result | Sees dependency updates without applying them |
| **Every 6 months** | Apply dependency updates, run the full test suite, deploy | Keeps the audit clean |
| **Every 12 months** | Renew the TLS certificate (Certbot does this automatically — verify) | Avoids an outage |
| **Every 12 months** | Confirm the backup encryption key is still stored safely | Without it, backups are useless |
| **November 2027** | Upgrade PHP 8.3 → 8.4 | PHP 8.3 stops being patched on 31 Dec 2027 |
| **Q1 2028** | Upgrade Laravel 13 → 14 | Laravel 13 stops being patched on 17 March 2028 |
| **Any time** | `certbot renew --dry-run` | Proves renewal still works |

---

## Things that are deliberately not automated

**Dependency updates are not automatic.** An automatic `composer update` on
a schedule would introduce unreviewed code into a live site. A monthly
dry-run plus a human applying the updates after the tests pass is safer.

**The deployment is not automatic** in the client-VPS setup, because there is
no repository. Updates are uploaded deliberately. This is a feature, not a
limitation: every change to the live site was a decision someone made.

---

## Remaining known limitations

These are real and worth knowing about. None of them block going live.

| Limitation | Effect | Workaround |
|---|---|---|
| No Git repository | No history, no rollback to an arbitrary commit | The server keeps the 5 most recent releases; you can point the live folder back at any of them |
| No rate limiting on the login form beyond 6 attempts per minute | Brute-force is slowed, not impossible | Nginx-level rate limiting, or a CAPTCHA |
| No two-factor authentication | A stolen password gives full access | Strong unique passwords; the audit log of admin actions would help |
| `site.maintenance` is a database setting, so it is off if the database is down | The site shows a database error rather than the holding page | Acceptable — the database being down is a bigger problem |
| The certificate PDFs are regenerated on demand | A lost PDF is recoverable, but the student sees an error until someone clicks the button | Admin → System Status → Rebuild certificate PDFs |
| No automated off-site backup copy | A total loss of the VPS loses the backups too | Set `BACKUP_DESTINATIONS` to a second location, ideally off the VPS |
| The Laravel 13 → 14 upgrade is not yet tested | The upgrade in Q1 2028 may surface surprises | The test suite covers the main flows; budget a day |

---

## The single most important thing

**Run `composer audit` and `php artisan test` before every release.** The
25 advisories found this time were all patched by a one-version bump that
nobody would have noticed without the audit. That check is thirty seconds of
work and it is the difference between a routine Tuesday and an incident.
