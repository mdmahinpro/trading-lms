# Auto-deployment to the client's VPS using GitHub

**Your question:** "no GitHub repo? As I want auto deployment to the server without asking the client, isn't GitHub setup better?"

**Yes — you are right.** GitHub Actions is the better setup, and the workflow
that does it is already written (`.github/workflows/deploy.yml`). This guide
covers making it work with a client-owned VPS.

Here is the key thing to understand first.

---

## The one thing that needs deciding: whose GitHub?

The workflow lives in a GitHub repository and pushes to the server over SSH.
That means **GitHub needs an SSH key for the client's server.**

There are two sensible ways to set this up. Both give you full auto-deploy.

### Option A — The repository stays in your GitHub (recommended)

The code sits in **your** GitHub account. The client never needs a GitHub
account, and you never need access to theirs.

```
Your PC ──push──▶ Your GitHub ──Actions──SSH──▶ Client's VPS
```

**How the client's server gets the key:** you generate one, and you or the
client adds the *public* half to the server. That is a single one-time step —
after it, you deploy with a `git push` and the client is never involved.

**Who owns what:**

| | Owned by |
|---|---|
| The GitHub repository | You |
| The GitHub Actions secrets (the SSH key) | You |
| The server | The client |
| The domain and DNS | The client |
| The database | The client |

**This is the normal arrangement** for an agency or freelancer. The client
owns the server and the domain; you own the code and the deployment pipeline.
If the relationship ends, you hand over the code and the client can put it
under their own GitHub — the workflow is portable.

### Option B — The client creates the GitHub repository

The client owns the repository and you are given collaborator access.

**Choose this if:** the client explicitly wants the code in their account, or
their hosting provider offers a one-click GitHub deploy (Hostinger does).

**The downside:** you need the client to create the repo and invite you, and
if their account is later inaccessible to you, your deployment pipeline goes
with it.

### What the client actually has to do either way

Exactly **one thing, once:**

> Add a public SSH key to the server so the deployment pipeline can connect.

They can do it themselves in two minutes, or you can do it in one command if
you have SSH access (you will). Nothing else. No GitHub account, no hPanel
access, no involvement in any future deploy.

---

## Why this is better than uploading a ZIP

| | ZIP upload | GitHub Actions |
|---|---|---|
| Deploy command | `scp` + a shell script | `git push` |
| Tests before going live | You remember to run them | **Automatic** — a failing test blocks the deploy |
| Who can deploy | Anyone with SSH | Anyone with push access to `main` |
| What went live | You check the log | GitHub records the commit, the logs and the result |
| Rollback | Manual | Automatic — the script restores the previous release |
| History of deployments | None | Every run is logged |

The test gate is the important one. `deploy.yml` runs `php artisan test`
before it touches the server, so a broken change can never reach the live
site.

---

## Step-by-step setup

### Step 1 — Commit and push everything

You have no Git identity set and the code has never been pushed. Do that
first.

```powershell
cd d:\Trading-LMS

# Set who you are (first time only)
git config user.name "Your Name"
git config user.email "you@example.com"

# Check what is about to be committed
git status

# Add everything — .env and the database dumps are excluded by .gitignore
git add -A

# Review before committing
git diff --cached --stat
```

**Before you commit, check no secrets are staged:**

```powershell
git diff --cached --name-only | ForEach-Object {
  if (Test-Path $_) { Select-String -Path $_ -Pattern "APP_KEY=\S|MAIL_PASSWORD=\S|DB_PASSWORD=\S|BACKUP_ENCRYPTION_KEY=\S" -ErrorAction SilentlyContinue }
}
```

*Expected:* only placeholders like `base64:...` or `CHANGE_THIS`, never a
real value.

```powershell
git commit -m "feat: Laravel 13, certificates, POS receipt, security headers, owner tools"
git push origin main
```

*Expected:* the push succeeds. If it asks for a username and password, use
your GitHub username and a **Personal Access Token** as the password (not your
account password).

> **If the push is rejected** because the remote has commits you do not have:
> ```powershell
> git pull --rebase origin main
> git push origin main
> ```
> Resolve any conflict in the files it names, then `git add` and continue.

### Step 2 — Make sure the workflow is committed

```powershell
git add .github/workflows/deploy.yml deploy/deploy.sh notes/HOSTING-CLIENT-VPS.md notes/OWNER-RUNBOOK.md notes/TECH-ROADMAP.md
git commit -m "ci: add auto-deploy workflow and hosting guides"
git push origin main
```

The workflow only runs once it is in the repository.

### Step 3 — Create the deploy key

Generate a key **for the pipeline**. Do not reuse your personal login key.

```powershell
ssh-keygen -t ed25519 -C "tii-deploy" -f $env:USERPROFILE\.ssh\tii_deploy
```

Press Enter twice for an empty passphrase — a passphrase would block the
automated run, and the key is only used to reach the client's own server.

This creates:

| File | What it is |
|---|---|
| `~/.ssh/tii_deploy` | The **private** key. Goes into GitHub as a secret. Never share it. |
| `~/.ssh/tii_deploy.pub` | The **public** key. Goes onto the server. Safe to share. |

### Step 4 — Put the public key on the client's server

**If you have SSH access** (you will — the client gave you the root
password), do it yourself:

```powershell
Get-Content $env:USERPROFILE\.ssh\tii_deploy.pub | ssh root@THE_VPS_IP "mkdir -p /home/tii/.ssh && cat >> /home/tii/.ssh/authorized_keys && chown -R tii:tii /home/tii/.ssh && chmod 700 /home/tii/.ssh && chmod 600 /home/tii/.ssh/authorized_keys"
```

**If the client does it instead**, send them this — it is one command:

```bash
mkdir -p /home/tii/.ssh && echo "ssh-ed25519 AAAA...YOUR_PUBLIC_KEY... tii-deploy" >> /home/tii/.ssh/authorized_keys && chown -R tii:tii /home/tii/.ssh && chmod 700 /home/tii/.ssh && chmod 600 /home/tii/.ssh/authorized_keys
```

> The `tii` user is the deploy account. If it does not exist yet on the
> server, create it first:
> ```bash
> adduser --disabled-password --gecos "" tii
> usermod -aG www-data tii
> ```
> Give it permission to run the deploy script — see step 5.

### Step 5 — Let the deploy account run the deploy script

The workflow's SSH step runs exactly this command:

```
sudo /var/www/shared/deploy.sh
```

The script itself drops to `www-data` for the Composer, npm and Artisan
steps, because those must not run as root. Running the script as root is
what lets it create the release directory and move the live symlink.

So the sudoers rule must match that exact command:

```bash

ssh root@THE_VPS_IP "echo 'tii ALL=(root) NOPASSWD: /var/www/shared/deploy.sh' > /etc/sudoers.d/tii-deploy && chmod 440 /etc/sudoers.d/tii-deploy && visudo -c"
```

*Expected:* `/etc/sudoers.d/tii-deploy: parsed OK`.

Test the whole chain exactly as the workflow will run it:

```bash
ssh -i ~/.ssh/tii_deploy tii@THE_VPS_IP "sudo /var/www/shared/deploy.sh"
```

*Expected:* the deploy log. If it says `sudo: a password is required`, the
sudoers entry is wrong.

### Step 6 — Add the four GitHub secrets

**The easy way.** Run the script that does all of it:

```powershell
cd d:\Trading-LMS
deploy\set-github-secrets.cmd
```

Double-clicking `deploy\set-github-secrets.cmd` works too. Use the `.cmd`
file rather than the `.ps1` file beside it — many Windows machines have no
file association for `.ps1`, so opening the `.ps1` file falls through to
Notepad instead of running it.

The script:

1. finds the GitHub CLI, wherever it is installed;
2. reads the deploy key from `~/.ssh/tii_deploy`;
3. reads the server's host key with `ssh-keyscan`, so the server's identity
   is pinned;
4. signs in to GitHub if you are not signed in already — it asks for a
   personal access token with the `repo` scope;
5. sets the four secrets.

To make the token: **Settings → Developer settings → Personal access
tokens → Tokens (classic) → Generate new token**, tick **`repo`**, and copy
it. The token is used once and is never stored by the script.

It prints the four secrets as it sets them:

```
  set VPS_USER
  set VPS_HOST
  set VPS_KNOWN_HOSTS
  set VPS_SSH_KEY
```

**The manual way**, if you prefer. On GitHub: **repository → Settings →
Secrets and variables → Actions → New repository secret**. Add these four.

| Secret | Value | Where to get it |
|---|---|---|
| `VPS_HOST` | The VPS IP address | hPanel → VPS |
| `VPS_USER` | `tii` | The deploy account you created |
| `VPS_SSH_KEY` | The **entire contents** of the private key | See below |
| `VPS_KNOWN_HOSTS` | The output of `ssh-keyscan` | See below |

**`VPS_SSH_KEY`** — open the private key and copy everything, including the
first and last lines:

```powershell
Get-Content $env:USERPROFILE\.ssh\tii_deploy -Raw
```

```
-----BEGIN OPENSSH PRIVATE KEY-----
b3BlbnNzaC1rZXktdjEAAAAABG5vbmUAAAAEbm9uZQAAAAAAAAABAAAAMwAAAAtzc2gt
...
-----END OPENSSH PRIVATE KEY-----
```

**`VPS_KNOWN_HOSTS`** — this pins the server's identity so the pipeline
refuses to connect to an impostor:

```powershell
ssh-keyscan -H THE_VPS_IP | Out-String -Width 200
```

Copy the whole output, including the `|1|...` base64 lines.

> These four are the only secrets the workflow reads.
>
> Check that all four are set with:
> ```powershell
> gh secret list --repo mdmahinpro/trading-lms
> ```

### Step 7 — Watch the first automated deploy

On GitHub: **Actions → Deploy to VPS**.

*Expected:* a green run with this at the end:

```
site is healthy
deploy complete — live at commit abc1234
```

If it fails, open the run and read the failing step. The most common causes:

| Message | Cause | Fix |
|---|---|---|
| `Permission denied (publickey)` | The public key is not on the server | Redo step 4 |
| `sudo: a password is required` | The sudoers rule does not match | Redo step 5 |
| `Host key verification failed` | `VPS_KNOWN_HOSTS` is wrong or missing | Redo step 6 |
| `composer is not installed` | The server script is an old copy | Re-upload `deploy/deploy.sh` |
| `site did not come up healthy` | The app is broken on the server | Read the server logs |

### Step 8 — Prove the loop works

```powershell
cd d:\Trading-LMS
echo "<!-- deployed $(date) -->" >> resources/views/public/home.blade.php
git add -A
git commit -m "chore: touch"
git push origin main
```

The site updates within about two minutes with no manual step and **without
asking the client**.

---

## What the client is asked to do — the complete list

One time only, during setup:

1. **Give you the VPS IP and root password** (or a sudo user)
2. **Add the public SSH key** to the server — one command, shown above
3. **Make the DNS changes** — four records, or give you hPanel access

That is all. After that, **you deploy with `git push` and the client is never
involved again.**

If the client prefers to do step 2 themselves, this is the complete message
to send them:

> Hi — one last setup step for the website deployment.
>
> Please run this on the server (SSH in as root and paste it):
>
> ```
> mkdir -p /home/tii/.ssh && echo "ssh-ed25519 AAAA...YOUR_PUBLIC_KEY... tii-deploy" >> /home/tii/.ssh/authorized_keys && chown -R tii:tii /home/tii/.ssh && chmod 700 /home/tii/.ssh && chmod 600 /home/tii/.ssh/authorized_keys
> ```
>
> This lets the automated deployment connect. It does not give anyone access
> to your hosting account, and you can remove it at any time by deleting that
> one line from the file.
>
> Everything else I handle. You will not need to do anything for future
> updates.

---

## Keeping the deployment safe

**The pipeline only runs on `main`.** A branch or a pull request never
touches the server:

```yaml
if: github.ref == 'refs/heads/main'
```

**A failing test blocks the deploy.** The workflow runs the test suite before
it SSHes into anything:

```yaml
- name: Run the test suite
  run: php artisan test
```

**Two deploys never run at once**, so a half-finished release cannot fight
the symlink swap:

```yaml
concurrency:
  group: deploy-production
  cancel-in-progress: false
```

**A failed deploy rolls itself back.** The script builds the release first,
health-checks it, and restores the previous release if the site does not come
up. The live site never goes down because of a bad push.

**Your data is never replaced.** The database is migrated, never recreated,
and the `.env` and the `storage` folder live outside the release folders, so
uploaded files and generated certificates survive every deploy.

---

## Which approach do I actually use?

| Situation | Use |
|---|---|
| The client wants their code in their own GitHub | Option B |
| The client does not care where the code lives | **Option A** (recommended) |
| You are still deciding | **Option A** — you can move it later |

**Either way, do the setup above.** The only difference between the options is
whose account holds the repository. The workflow, the deploy script and the
server configuration are identical.

---

## If you would rather not use GitHub at all

The ZIP approach in `notes/HOSTING-CLIENT-VPS.md` still works and still needs
no client involvement after setup:

```powershell
scp $zip root@THE_VPS_IP:/var/www/shared/tii-release.zip
```
```bash
sudo /var/www/shared/deploy.sh
```

The trade-off is real though: **you lose the automatic test gate**, so a
broken change reaches the live site until you notice. For a site handling
student payments and enrollments, that is the main reason to prefer the
GitHub pipeline.
