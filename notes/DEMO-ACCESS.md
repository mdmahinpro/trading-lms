# Client demo — access details and walkthrough

The site is live over HTTPS at the address below. Everything below has been
verified in a real browser against the live URL.

## Live URL

```
https://poor-hereby-piano-advisors.trycloudflare.com
```

> This is a Cloudflare **quick tunnel** — a temporary public URL used for the
> demo. It is not the permanent home of the site. When the site is deployed to
> the Hostinger KVM VPS, the domain `trustincomeidea.com` is pointed at that
> server instead (see `notes/VPS-DEPLOYMENT.md`, Section 0).

## Demo accounts

| Role | Email | Password | Lands on |
|---|---|---|---|
| Student | `user@techely.com` | `user@techely.com` | `/dashboard` |
| Admin | `admin@techely.com` | `admin@techely.com` | `/admin` |

Each account uses its own email address as the password. The student owns two
issued certificates and a paid course with a receipt, so every feature below is
populated and clickable.

## Suggested walkthrough

### 1. Public site

- `/` — the home page, brand, hero, course highlights.
- `/courses` — the catalogue. Two published courses and one "coming soon".
- `/courses/forex-trading-advance-course` — a paid course, priced at $99.
- `/reviews`, `/faq`, `/contact` — supporting pages.

### 2. Student account

Log in as `user@techely.com`.

- `/dashboard` — progress overview and enrolled courses.
- `/my-courses` — the three approved enrollments.
- `/billing` — **the POS-style receipt**. The paid course shows a green
  "Paid & verified" badge and a `View receipt` link. Open it to see the
  thermal-printer slip: brand logo, receipt number, the course line, subtotal,
  tax, total, payment method, transaction id, a barcode and a green `PAID`
  stamp. Use **Print / Save PDF** — the print stylesheet drops the page chrome
  and sizes the slip to 80 mm.
- `/certificates` — two issued certificates. Download either as a PDF: one
  landscape page with the brand mark, the student's name in 34 pt, the course
  title, a gold rosette seal, and the public verification URL.
- `/verify/certificate/TII-2026-172970` — the public verification page. It is
  **not** behind a login, so an employer or partner can check a certificate
  without an account.

### 3. Admin account

Log in as `admin@techely.com`.

- `/admin` — dashboard with pending-enrollment and payment counters.
- `/admin/enrollments` — the payment workflow. Each row can be verified,
  rejected, approved or rejected. This is where an admin checks a student's
  bKash/Nagad transaction and unlocks their course.
- `/admin/settings` — **rename the site from the admin panel**. The `Brand`
  group holds `brand.name`; changing it updates the page title and the header
  immediately, with no deploy. Each group on this page saves with its own
  button.
- `/admin/pages/about/edit` — the content-page editor, with tabs to switch
  between About, Terms and Privacy.
- `/admin/users`, `/admin/faqs`, `/admin/testimonials`, `/admin/vip`,
  `/admin/rag` — the remaining admin sections.

## Things worth pointing out

- **The application name is admin-editable.** `Admin → Settings → Brand →
  brand.name`. It drives the page title, the header, outgoing email and the
  certificate PDF.
- **A receipt only appears once a payment is verified and the enrollment is
  approved** — the same moment the course unlocks. A student cannot pull a
  receipt for a payment the admin has not checked, and cannot open another
  student's receipt.
- **Certificates are publicly verifiable** by number, and are revoked by
  timestamp rather than deleted, so the audit trail survives.
- **The brand logo prints correctly.** The site logo is a dark-background
  wordmark, so the certificate and receipt use a mark-only asset and set the
  brand name as styled text — otherwise the white wordmark would be invisible
  on white paper.

## Verifying the demo is healthy

```bash
# Public pages
curl -sI https://<demo-url>/ | head -1
curl -sI https://<demo-url>/up | head -1

# Security headers
curl -sI https://<demo-url>/ | grep -iE 'strict-transport|content-security|referrer-policy|x-frame'
```

The last suite run was **90 tests, 264 assertions, 0 failures**.

## Known limitations of this demo environment

| Item | State |
|---|---|
| `X-Powered-By` header | Shows `PHP/8.3.37`. The PHP built-in server adds it after the app's response, so the app cannot strip it. Nginx + `expose_php=Off` on the VPS fixes it — the runbook covers it. |
| Outbound email | `MAIL_MAILER=log`. Nothing is sent; messages are written to the log. Real SMTP needs `MAIL_PASSWORD` from Hostinger hPanel. |
| DNS | `trustincomeidea.com` still points at the old AWS host, has no TLS, and has no MX/SPF/DKIM/DMARC records. The cutover procedure is in `notes/VPS-DEPLOYMENT.md`, Section 0. |
| Backups | No `BACKUP_DESTINATIONS` or `BACKUP_ENCRYPTION_KEY` set yet, so the scheduled job has nowhere to push to. |
| Tunnel lifetime | A quick tunnel lasts until the process stops and has no uptime guarantee. |
