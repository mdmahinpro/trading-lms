# Giving your developer access to update the website automatically

**Who this is for:** you own the server, and your developer has asked you to
allow one special key to connect to it, so that updates to the website arrive
by themselves.

**How long it takes:** about 10 minutes.

**What you need:**
- The server's IP address and root password.
- The public key from your developer (given in section 1 below).
- This guide, open on your computer.

---

## The short version

There are three things to do, all on the server:

| # | What | Section |
|---|------|---------|
| 1 | Create the `tii` user and let the deploy key in | Section 2 |
| 2 | Let that user run the deploy script without a password | Section 3 |
| 3 | Check the database login works | Section 4 |
| 3 | Put your mail provider's password into the settings file | Section 5 |
| 4 | Issue the HTTPS certificate (after the site is live) | Section 6 |

Then your developer does the rest.

> **Everything in this guide is run on your server**, not on your own
> computer and not on your developer's computer. You connect to the server
> first, and then run the commands there.

---

## Before you start: connect to the server

Open a terminal on your computer.

**On Windows:** press the Windows key, type `PowerShell`, press Enter.
**On Mac or Linux:** open the app called `Terminal`.

Then connect:

```bash
ssh root@191.215.51.187
```

Press Enter, then type your root password. It will not show anything as you
type — that is normal and is a security feature. Press Enter anyway.

You should now see a prompt ending in `#`. That means you are in.

> **Pasting into a terminal is different from pasting into a document.**
> - **On Mac:** press `Ctrl` then `V` (not `Cmd` then `V`).
> - **On Windows PowerShell:** right-click with the mouse, or press `Ctrl`
>   then `Shift` then `V`.
> - **On Linux:** `Ctrl` then `Shift` then `V`.

---

## Section 1 — The key your developer gives you

Your developer has sent you a public key. It looks like this:

```
ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIIaOzxkGEkxhrz13KtcgD8Hn7Quhp0w7yKZtYEEmDoyn tii-deploy
```

**This is safe to share and safe to paste.** It is the public half of a key
pair. It cannot unlock anything, cannot be used to read your server, and
cannot be used to guess your password. The secret half never leaves your
developer's computer.

You will use this exact line in section 2. Copy the whole line, including the
`ssh-ed25519` at the start and the `tii-deploy` at the end.

---

## Section 2 — Create the deploy account and let the key in

The website will be updated by a special account called `tii`. It is not the
root account, and it is not a normal login you would use by hand.

### 2.1 Create the account

Copy this block, paste it into the terminal, and press Enter. You can paste
all five lines at once.

```bash
id -u tii >/dev/null 2>&1 || useradd --create-home --shell /bin/bash tii
mkdir -p /home/tii/.ssh
echo 'ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIIaOzxkGEkxhrz13KtcgD8Hn7Quhp0w7yKZtYEEmDoyn tii-deploy' >> /home/tii/.ssh/authorized_keys
chown -R tii:tii /home/tii/.ssh
chmod 700 /home/tii/.ssh
chmod 600 /home/tii/.ssh/authorized_keys
```

**Expected:** nothing is printed. That means it worked.

### 2.2 Check that it worked

Run these three lines:

```bash
cat /home/tii/.ssh/authorized_keys
ls -ld /home/tii/.ssh
ls -l /home/tii/.ssh/authorized_keys
```

You should see all three of these:

| Command | What you should see |
|---|---|
| `cat` | the one `ssh-ed25519 ... tii-deploy` line |
| `ls -ld` | `drwx------` — nobody else can even look inside the folder |
| `ls -l` | `-rw-------` — only `tii` can read the key file |

### 2.3 If the key appears more than once

If `cat` shows the same `ssh-ed25519` line twice, that is harmless but
untidy. It can happen if this guide is followed twice. Leave it — it works
either way — or remove the duplicate:

```bash
awk '!seen[$0]++' /home/tii/.ssh/authorized_keys > /tmp/ak && mv /tmp/ak /home/tii/.ssh/authorized_keys
chown tii:tii /home/tii/.ssh/authorized_keys
chmod 600 /home/tii/.ssh/authorized_keys
```

---

## Section 3 — Let that account run the deploy script

The deploy script has to install packages, move files and restart services.
Those things need root permission. Your developer wants this to happen
without anyone typing a password, because the update runs by itself.

**The permission is deliberately narrow.** The `tii` account is allowed to
run one command — the deploy script — and nothing else. It cannot run `rm`,
cannot read your files, cannot edit configuration and cannot become root.
This is the arrangement the setup script creates, and you should keep it.

### 3.1 Check whether the setup script already did this

If you ran the setup script from the other guide, this is already done.
Check first:

```bash
ls -l /etc/sudoers.d/tii-deploy
cat /etc/sudoers.d/tii-deploy
```

If the file exists and shows a rule for `tii` and `/var/www/shared/deploy.sh`,
**section 3 is already complete.** Skip to section 4.

### 3.2 Give the permission, if it is missing

```bash
cat > /etc/sudoers.d/tii-deploy <<'SUDO'
tii ALL=(root) NOPASSWD: /var/www/shared/deploy.sh
SUDO
chmod 440 /etc/sudoers.d/tii-deploy
```

**Expected:** nothing is printed.

### 3.3 Check the permission file is not broken

A broken sudoers file can lock you out of the whole server, so check it
before you go any further:

```bash
visudo -cf /etc/sudoers.d/tii-deploy
```

You should see:

```
/etc/sudoers.d/tii-deploy: parsed OK
```

If it says anything else — especially "syntax error" — remove the file
straight away and tell your developer:

```bash
rm -f /etc/sudoers.d/tii-deploy
```

### 3.4 Check the account can use it

```bash
sudo -u tii sudo -n -l /var/www/shared/deploy.sh
```

You should see the deploy script listed as something `tii` may run.

---

## Section 4 — The database login

The website keeps everything in MySQL. MySQL matches a user account by the
address it connects from, so the account has to be allowed from both `localhost`
and `127.0.0.1` — the settings file uses `127.0.0.1`.

If your developer tells you the site cannot reach its database, run this. It
reads the password from the settings file, so you never have to type it, and
it never prints it.

```bash
PW=$(grep -E '^DB_PASSWORD=' /var/www/shared/.env | head -1 | cut -d= -f2-)
DBU=$(grep -E '^DB_USERNAME=' /var/www/shared/.env | head -1 | cut -d= -f2-)
DBN=$(grep -E '^DB_DATABASE=' /var/www/shared/.env | head -1 | cut -d= -f2-)

mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`${DBN}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DBU}'@'localhost' IDENTIFIED BY '${PW}';
GRANT ALL PRIVILEGES ON \`${DBN}\`.* TO '${DBU}'@'localhost';
CREATE USER IF NOT EXISTS '${DBU}'@'127.0.0.1' IDENTIFIED BY '${PW}';
GRANT ALL PRIVILEGES ON \`${DBN}\`.* TO '${DBU}'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL
```

**Expected:** nothing is printed.

Then check it worked:

```bash
mysql -u "$DBU" -p"$PW" -h 127.0.0.1 "$DBN" -e 'SELECT 1;' 2>&1
```

You should see a column heading and the number `1`.

```bash
unset PW
```

That clears the password from the shell's memory so it is not left lying
around.

---

## Section 5 — The mail password on the server

The website sends email: password resets, receipts, and a note when someone
enrols. For that it needs your mail provider's password, which lives in one
file on the server.

If your developer has already put it there, skip this section.

### 4.1 Open the settings file

```bash
nano /var/www/shared/.env
```

### 4.2 Add the password

Find the line that starts with `MAIL_PASSWORD=` and put your mail provider's
password after the `=` and nothing else. The line should look like:

```
MAIL_PASSWORD=your-password-here
```

To save: press `Ctrl` then `X`, then `Y` to confirm, then Enter.

### 4.3 Check it is safely saved

```bash
grep '^MAIL_PASSWORD=' /var/www/shared/.env | sed 's/=.*/=<set>/'
```

It should print `MAIL_PASSWORD=<set>`. That way you can confirm it is there
without ever showing the password on your screen.

### 4.4 Keep the file safe

The settings file holds passwords, so it should not be readable by other
accounts on the server:

```bash
chown root:www-data /var/www/shared/.env
chmod 640 /var/www/shared/.env
ls -l /var/www/shared/.env
```

It should show `-rw-r-----` and be owned by `root` and `www-data`.

---

## Section 6 — The HTTPS certificate

Do this **after** your developer has put the website on the server and told
you the site is live. A certificate can only be issued once something is
being served.

```bash
certbot --nginx -d trustincomeidea.com -d www.trustincomeidea.com
```

Follow the questions it asks. Choose to redirect traffic to HTTPS.

If the command is not found:

```bash
apt-get install -y certbot python3-certbot-nginx
```

then run the `certbot` command again.

---

## What happens next

Your developer will now:

1. Trigger the first deployment.
2. The website code is copied to your server, the database is updated, and
   the site switches over to the new version.
3. The developer checks the site is working and tells you.

**After that, updates are automatic.** Every time your developer publishes a
change, the server picks it up by itself. You do not need to do anything.

**If a future update goes wrong, the server rolls itself back** to the
version that was working. Your site stays up either way.

---

## How to undo all of this

If you ever want to stop the automatic updates — for example, if you decide
to manage the server differently — remove the one key line. The website
keeps running; it just stops updating by itself.

```bash
sed -i '/tii-deploy$/d' /home/tii/.ssh/authorized_keys
```

To undo the sudo permission as well:

```bash
rm -f /etc/sudoers.d/tii-deploy
```

To remove the account completely:

```bash
userdel -r tii
```

---

## If something goes wrong

| What you see | What it means | What to do |
|---|---|---|
| `visudo -cf` says "syntax error" | The sudo permission file is wrong | `rm -f /etc/sudoers.d/tii-deploy` and tell your developer |
| `sudo -u tii sudo -n -l` says "password required" | The permission was not applied | Redo section 3.2 |
| `cat` shows nothing | The key was not added | Redo section 2.1 |
| `ls -l` shows `-rw-r--r--` | The key file is too open | Redo section 2.1 (the `chmod` lines) |
| Your developer gets `Permission denied (publickey,password)` | The key is not installed, or the permissions are wrong | Redo section 2.1 and 2.2 |
| `certbot` says the domain is not resolving | The domain does not point at the server yet | Wait for the DNS to spread, then try again |
| "Access denied for user ... @'localhost'" | The database account is not allowed to connect from `127.0.0.1` | Run section 4 |

### If you are locked out of the server

If the sudoers file broke the server, your provider's web console can still
get you in. Almost every hosting provider has a "Console" or "VNC" button in
their control panel that opens a terminal on the server directly.

---

## A note on security

**Never share your root password with anyone.** Your developer does not need
it. The `tii` account is enough, and it is what lets updates arrive without
you being involved.

The key you pasted in section 2 can do one thing only: run the deploy script.
It cannot look around your server, read your files, or change anything else.

**Never paste a command you do not understand.** This guide shows you what
each command does:

- `useradd` — creates the `tii` account
- `mkdir -p` — creates the `.ssh` folder if it is not there
- `echo ... >>` — adds the key line to the allowed-keys file
- `chown` — sets who owns a file
- `chmod` — sets who may read a file
- `visudo -cf` — checks the sudo permission file for mistakes
- `nano` — opens a file in a simple text editor

---

## Quick reference

```bash
# Am I connected?
whoami                                  # should say root

# Is the key installed?
cat /home/tii/.ssh/authorized_keys
ls -ld /home/tii/.ssh
ls -l /home/tii/.ssh/authorized_keys

# Is the sudo permission sound?
ls -l /etc/sudoers.d/tii-deploy
visudo -cf /etc/sudoers.d/tii-deploy
sudo -u tii sudo -n -l /var/www/shared/deploy.sh

# Is the mail password set?
grep '^MAIL_PASSWORD=' /var/www/shared/.env | sed 's/=.*/=<set>/'

# Does the database answer?
PW=$(grep -E '^DB_PASSWORD=' /var/www/shared/.env | head -1 | cut -d= -f2-)
DBU=$(grep -E '^DB_USERNAME=' /var/www/shared/.env | head -1 | cut -d= -f2-)
DBN=$(grep -E '^DB_DATABASE=' /var/www/shared/.env | head -1 | cut -d= -f2-)
mysql -u "$DBU" -p"$PW" -h 127.0.0.1 "$DBN" -e 'SELECT 1;' && echo "database answers"
unset PW

# Is the settings file safely locked down?
ls -l /var/www/shared/.env

# Is the site running?
sudo systemctl status nginx
sudo systemctl status php8.3-fpm
sudo systemctl status mysql

# Recent errors
sudo tail -50 /var/www/shared/storage/logs/laravel.log

# Disk space
df -h
```
