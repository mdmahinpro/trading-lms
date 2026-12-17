# Owner's runbook — Trust Income Idea

For the person who runs the site day to day. **No technical knowledge needed.**

Everything here is done in your web browser, from the admin panel. If something
is not in this guide, it needs a developer.

---

## Your login

**Address:** `https://trustincomeidea.com/admin`

Ask the developer for your username and password if you do not have them.

> If you get locked out, the password can be reset on the server by the
> developer. There is no self-service reset yet.

---

## First thing: check the site is healthy

Go to **Admin → System Status**.

You will see one of three headlines:

| Headline | Meaning | What to do |
|---|---|---|
| **Everything is working** | Green. Nothing to do. | Carry on |
| **Everything works, with N warnings** | Yellow. Something needs attention soon. | Read the yellow items below |
| **N problems need attention** | Red. Something is broken. | Read the red items below |

Each item explains itself in plain language, and each one that is wrong tells
you **what to do about it**. If the fix says "ask your developer", send them
the exact wording — it tells them precisely what is wrong.

**Check this page once a week.** It takes 30 seconds and catches problems
before students notice them.

---

## The four buttons

All four are safe to press. Each does one thing and tells you the result.

### Turn maintenance mode ON — close the site

**Use it when:** you are making a big change and do not want students
mid-enrollment while you work.

**What happens:** visitors see a polite "we are working on it" page. The
courses, forms and logins are hidden. **You can still sign in** and use
everything below.

**To reopen the site:** press **Turn maintenance mode OFF**.

> The holding message can be changed in **Admin → Settings → system**.

### Run a backup now

**Use it when:** before anything big — importing courses, changing prices,
bulk-editing lessons, or anything you would be upset to lose.

**What happens:** the database and every uploaded file are copied into an
encrypted backup on the server. Old backups are removed automatically after
14 days.

**To check a backup is real:** press **Verify** next to any backup listed. If
it says "Backup verified", that backup can be restored.

> The backups are encrypted with a key that only the developer has. Without
> that key the files cannot be opened. Do not ask the developer to delete it.

### Rebuild certificate PDFs

**Use it when:** a student says their certificate will not download, or you
deleted files by accident.

**What happens:** the PDF files for issued certificates are generated again
from the database. Certificates are never lost — the record is in the
database; this just rebuilds the downloadable file.

Leave the student email blank to rebuild all of them, or type one email to
rebuild just that student's.

### Send a test email

**Use it when:** you are about to tell a student they will receive something
by email, and you want to be sure it works first.

**What happens:** a short test message goes to the address you type. If it
arrives, outgoing email is working. **Check the spam folder** too.

---

## Shipping an update

The website updates itself when the code is pushed to the `main` branch on
GitHub. Nothing has to be done on the server.

**What happens when you push:**

1. GitHub runs the test suite. If any test fails, **the update stops there**
   and the live website is untouched.
2. GitHub connects to the server and builds the new version in a folder of
   its own. The live website keeps serving the old version while this
   happens.
3. The new version is checked. If the site does not come up healthy, the
   previous version is put back automatically.
4. The new version goes live.

**To watch it happen:** GitHub → the repository → **Actions** → **Deploy to
VPS**. Each run shows which commit went live and whether the site came up
afterwards.

**To undo an update:** the site keeps the last five versions. Roll back by
reverting the commit on GitHub and pushing it — the next run redeploys the
previous state.

**If a run fails:** open it and read the step that failed. The most common
reason is that the server cannot be reached, which means the deploy key is
no longer in `/home/tii/.ssh/authorized_keys`.

**First-time setup:** the four deployment secrets are set by running
`deploy/set-github-secrets.ps1` on the computer that holds the deploy key.
See `notes/AUTO-DEPLOY-GITHUB.md`.

---

## Everyday tasks

### Change a course price or description

**Admin → Courses** → open the course → edit the fields → **Save**.

**Admin → Settings** holds the batch date, statistics, contact details and
social links.

### Add a lesson

**Admin → Courses** → open the course → **Modules** → open the module →
**Lessons** → **Add lesson**.

The lesson can be a YouTube video (paste the link) or a document. To sync a
whole YouTube playlist at once, use **Sync YouTube** on the course.

### Publish or hide a course

Every course has a **status**: `draft`, `published` or `coming_soon`.

- `draft` — only admins can see it. Students cannot find or enroll in it.
- `published` — live on the public site and students can enroll.
- `coming_soon` — shown to the public as "coming soon", but students cannot
  enroll yet.

Change it on the course edit screen and press **Save**.

### Approve a student who paid

**Admin → Enrollments** → find the student → **Approve**.

Students see the course content once you approve them. Until then they see a
"waiting for approval" message.

**Admin → Users** does the same for new sign-ups.

### Confirm a payment

**Admin → Payments** → find the payment → **Verify**.

Only verify a payment when the money has actually arrived. A verified payment
lets the student download their receipt.

### Issue a certificate

Certificates are issued automatically when a student completes every lesson in
a course. If one is missing, use **Admin → System Status → Rebuild certificate
PDFs**.

To issue one early, ask the developer.

### Change the site logo or the mentor photo

**Admin → Settings** → find the image → upload the new file → **Save**.

The logo mark (the small symbol) is used on receipts and certificates.

### Edit the About, Terms or Privacy pages

**Admin → Pages** → pick the page → edit the text → **Save**.

---

## What to tell students

| Situation | What you can tell them |
|---|---|
| The site says "we are working on it" | The site is being updated. It will be back shortly. |
| They cannot log in | Check the password first — the **Forgot your password?** link on the login page emails a reset link. If that email does not arrive, use **Send a test email** on System Status to check email is working. |
| They paid but cannot see the course | You need to approve the enrollment and verify the payment. |
| Their certificate will not download | Use **Rebuild certificate PDFs** on System Status. |
| Their receipt will not download | The receipt is generated from a verified payment. Verify the payment first. |
| No email arrives at all | Use **Send a test email**. If it fails, ask the developer to check the mail settings. |

---

## Monthly checklist

- [ ] Open **Admin → System Status** — no red items
- [ ] Press **Run a backup now**, then **Verify** the newest backup
- [ ] Press **Send a test email** and confirm it arrives
- [ ] Check the disk space reading on System Status is not red
- [ ] Skim the student list for anyone who paid but is still waiting for approval

---

## Yearly checklist

- [ ] Confirm the domain and SSL certificate are still valid (ask the developer)
- [ ] Confirm the backups are still being written (System Status → recent backups)
- [ ] Confirm the **backup encryption key** still exists in your password manager — **if you lose it, the backups cannot be restored**

---

## Who to contact

| Problem | Who |
|---|---|
| System Status shows a red item | Developer |
| The whole site is down | Developer — and say which page is broken |
| A student lost money or has a payment dispute | Developer, and keep the receipt |
| You want to change how the site works (a new feature, a new page type) | Developer |
| You want a new course template or a new certificate design | Developer |

**When you contact the developer, send them a screenshot of Admin → System
Status.** It shows exactly what is wrong and saves a round of questions.

---

## Things you should never do

- Never delete the backup encryption key from your records
- Never put a real student's payment details into a free-text box
- Never share the admin password — make a separate account for each person who
  needs access
- Never publish a course before checking the price and the description
- Never delete an enrollment to "undo" it — reject it instead, so the record
  stays
