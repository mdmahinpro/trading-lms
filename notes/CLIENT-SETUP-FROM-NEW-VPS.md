# Setting up the website on a new VPS — a guide for the client

**Who this is for:** you have just bought a KVM VPS. You have never used a
server before. You may not know what SSH, Nginx or a database is. That is
fine — you do not need to. This guide walks you through it, and most of the
work is done by pasting one command.

**How long it takes:** about 30–45 minutes, most of it waiting for the
internet and for DNS to spread.

**What you need:**
- The VPS details from the email the provider sent you (IP address, username, password).
- A domain name you own, or one you are about to buy.
- This guide, open on your computer.

---

## The short version

Here is the whole job in four steps. Read the rest of the guide when you
want to understand what is happening.

| # | What | Who | Time |
|---|------|------|------|
| 1 | Log in to the server for the first time | You | 2 min |
| 2 | Run the setup script that installs everything | You | 10 min |
| 3 | Point the domain at the server | You | 5 min + waiting |
| 4 | Add one SSH key so updates can arrive by themselves | You | 1 min |
| 5 | Give your email provider's details to your developer | You | 5 min |
| 6 | Your developer puts the website on the server | Your developer | 10 min |

After step 6, updating the website is automatic: your developer pushes code
to GitHub and the server updates itself.

> **If you have already run the setup script**, you have finished steps 1, 2
> and 3. Steps 4 and 5 are the ones left. Step 6 is your developer's part.

---

## Before you start: what a VPS actually is

A VPS is a computer that lives in someone else's data centre. It is always
on, it has its own address on the internet, and it runs your website 24
hours a day. You rent it by the month.

You do not need to understand the parts. You need to know three things:

- **The IP address** — the server's address on the internet, like
  `203.0.113.45`.
- **The login details** — a username (usually `root`) and a password.
- **The domain** — the name people type, like `trustincomeidea.com`.

The IP address is what the domain will point at. The domain is the friendly
name; the IP address is the actual location.

---

## Step 1 — Log in to the server for the first time

### 1.1 Open a terminal

**On Windows:** press the Windows key, type `PowerShell`, press Enter.

**On Mac or Linux:** open the app called `Terminal`.

### 1.2 Connect to the server

Type this, replacing the address with your server's IP address:

```bash
ssh root@203.0.113.45
```

Press Enter. It will ask for a password.

> **It will not show anything as you type.** This is normal and is a
> security feature. Type the password and press Enter, even though the
> screen appears to be waiting.

You should now see a prompt ending in `#`. That means you are in.

### 1.3 If it says the host is not verified

If you see a warning about the key not being verified, type `yes` and press
Enter. This happens the first time you connect to a new server.

### 1.4 If it says the password is wrong

This is the most common problem. Check that you copied the password
correctly from the provider's email — passwords are case-sensitive, and
some providers require you to **reset the password in their control panel
first** before it works.

If it still fails, ask the provider to reset it.

### 1.5 Copy and paste in the terminal

Pasting into a terminal is different from pasting into a document.

- **On Mac:** press `Ctrl` then `V` (not `Cmd` then `V`).
- **On Windows PowerShell:** right-click with the mouse, or press `Ctrl`
  then `Shift` then `V`.
- **On Linux:** `Ctrl` then `Shift` then `V`.

---

## Step 2 — Run the setup script

This is the big one. It installs everything the website needs: PHP, the
database, the web server, the background workers and the security settings.

### 2.1 Get the script onto the server

Your developer will send you the setup script as a file called
`setup-server.sh`. The easiest way to put it on the server is to paste its
address into the terminal:

```bash
curl -fsSL https://raw.githubusercontent.com/mdmahinpro/trading-lms/main/deploy/setup-server.sh -o /root/setup-server.sh
```

### 2.2 Check the connection first

Before installing anything, check that the server can reach the internet.
This takes a minute and changes nothing:

```bash
curl -fsSL https://raw.githubusercontent.com/mdmahinpro/trading-lms/main/deploy/check-connection.sh -o /root/check-connection.sh
bash /root/check-connection.sh
```

If everything is marked `OK`, carry on to step 2.3. If something is marked
`FAIL`, send the output to your developer — that problem is easier to fix
before half the server is set up.

### 2.3 Look at the setup script before you run it

This is a good habit with any script you are given:

```bash
less /root/setup-server.sh
```

Press the space bar to page down, and `q` to quit.

### 2.4 Run it

```bash
bash /root/setup-server.sh
```

Now wait. It will print a line for each thing it does, and each line should
turn green with `OK` next to it.

**It takes 5–15 minutes.** Most of that is downloading and installing
software. The screen may sit still for a minute or two at a time — that is
normal, it is downloading.

While the script waits it keeps a slow step alive. Every few seconds it
prints either the output of the step or a line saying `Still working,
please wait...`. If you see either of those, the script is moving and you
should let it run.

**Every step has a time limit.** If a download or a package install stalls,
the script stops it, says which step failed and why, and stops there. It
never sits on one line for more than a few minutes.

> **If it seems stuck for more than 5 minutes with nothing happening**, see
> section 2.6 below. There is a quick way to find out whether the problem is
> the script or the server's internet connection.

### 2.5 When it finishes

You should see a box that says **The server is ready.** It also prints your
server's IP address and, if it generated one, the database password.

**Write the database password down now.** It is shown only once. If you
lose it, tell your developer and they can reset it.

### 2.6 If it seems to hang

Press `Ctrl` and `C` together to stop it. Nothing is broken — the script is
safe to run again and skips whatever it already did.

**Before you run it again, download the newest copy.** The setup script is
corrected regularly, and the newest version never waits longer than it
should:

```bash
curl -fsSL https://raw.githubusercontent.com/mdmahinpro/trading-lms/main/deploy/setup-server.sh -o /root/setup-server.sh
```

Then run the quick check:

```bash
curl -fsSL https://raw.githubusercontent.com/mdmahinpro/trading-lms/main/deploy/check-connection.sh -o /root/check-connection.sh
bash /root/check-connection.sh
```

It takes about a minute, changes nothing, and tells you which of these it is:

- **A line marked FAIL with an address** — the server cannot reach the
  internet, or that one address is blocked. This is the most common cause.
  Send the output to your developer.
- **Everything marked OK** — the server's connection is fine, so run the
  setup script again:

  ```bash
  bash /root/setup-server.sh
  ```
  This time it will show what it is doing instead of waiting silently.

### 2.7 If it fails

The script stops at the first problem and says what went wrong. Nothing is
half-finished — you can fix the problem and run it again. It is safe to run
twice: every step checks whether it is already done.

The failure message tells you which kind of problem it is:

- **"the server could not reach the package servers"** — this is a
  connection problem. Check the network, then run the script again. If you
  are behind a firewall or proxy, make sure it allows outgoing connections.
- **"the setup script hit a problem of its own"** — this is a fault in the
  script, not in your server. Please send the output to your developer.
- **"it did not finish within the time allowed for it"** — the download was
  too slow. Run the script again to carry on from there.

The message always shows the last lines the step printed, so you can see
what happened for yourself. Send your developer those lines — they are
usually enough to see what went wrong.

### 2.8 If it stopped at "Installing Composer and Node.js"

This was a known fault. An older version of the script could sit on that
line for a long time without saying anything. It is fixed in the current
version.

If you see it, stop the script with `Ctrl` and `C`, download the newest
copy as shown in section 2.6, and run it again:

```bash
curl -fsSL https://raw.githubusercontent.com/mdmahinpro/trading-lms/main/deploy/setup-server.sh -o /root/setup-server.sh
bash /root/setup-server.sh
```

The newest version prints what it is downloading, keeps a `Still working,
please wait...` line alive while it waits, and gives that step ten minutes
before it gives up and explains what happened.

### 2.9 If it says "apt_quiet: command not found"

This was another known fault. An older version of the script ran a step in a
separate shell that could not see the script's own helper commands, so it
failed on the very first step and wrongly blamed your internet connection.

It is fixed in the current version. Stop the script with `Ctrl` and `C`,
download the newest copy, and run it again:

```bash
curl -fsSL https://raw.githubusercontent.com/mdmahinpro/trading-lms/main/deploy/setup-server.sh -o /root/setup-server.sh
bash /root/setup-server.sh
```

The newest version does not lose your connection to the helper commands, so
the step will work. Nothing was installed wrongly, so it is safe to run
again.

### 2.10 If it says "Nginx did not accept the configuration"

This was a known fault. The script asked Nginx to serve the website from a
folder that had not been made yet, so Nginx refused the configuration.

It is fixed in the current version, which makes the folder first and shows
you what Nginx actually said when something goes wrong.

Stop the script with `Ctrl` and `C`, download the newest copy, and run it
again:

```bash
curl -fsSL https://raw.githubusercontent.com/mdmahinpro/trading-lms/main/deploy/setup-server.sh -o /root/setup-server.sh
bash /root/setup-server.sh
```

If Nginx still says no, the message includes the reason. Please send that
to your developer.

---

## Step 3 — Point the domain at the server

A domain name is like a phone book entry. You have to tell the internet
where your website lives.

### 3.1 Find the nameservers

Log in to wherever you bought the domain (Namecheap, GoDaddy, Cloudflare,
Hostinger — whatever it is). Look for "Nameservers" or "DNS" in the
settings.

Write down the two nameservers. They look like `ns1.example-host.com` and
`ns2.example-host.com`.

### 3.2 Set the nameservers at the VPS provider

Log in to the VPS provider's control panel. Find "Nameservers", "DNS" or
"Hostname" for your server.

Change them from the provider's own nameservers to the two you just wrote
down. Save.

> **Why both places?** Your domain provider holds the phone book entry. The
> nameservers are the phone book itself. Moving the nameservers tells the
> internet "look in this phone book instead of the old one".

### 3.3 Wait

This takes a few hours, sometimes up to a day. You do not have to do
anything while you wait.

You can check it from your own computer:

```bash
nslookup trustincomeidea.com
```

You want to see your server's IP address in the answer. When it appears, the
domain points at your server.

### 3.4 Add the website's DNS records

Inside the domain provider's DNS settings, add these records. Some
providers have a "Website" section that does this for you.

| Type | Name | Value |
|------|------|-------|
| A | `@` | your server's IP address |
| A | `www` | your server's IP address |
| CNAME | `www` | `trustincomeidea.com` |

> Use **one** of the two `www` rows. If your provider's form accepts a
> CNAME, use that. Otherwise use the A record.

---

## Step 4 — Put the website on the server

The server is now ready but empty. Your developer puts the actual website
on it, either by uploading a release or through GitHub. They will handle
this part and confirm when the site is live.

### 4.1 Allow the automatic deployment to connect

This is the last thing you have to do, and it is one command.

The deployment works by letting a special key on your developer's computer
open a door to your server. Only that key can get in, and it can only run
one specific command — the one that publishes the website. It cannot look
around your server, and it cannot change anything else.

SSH in as `root` and run this one line:

```bash
mkdir -p /home/tii/.ssh && echo "ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIIaOzxkGEkxhrz13KtcgD8Hn7Quhp0w7yKZtYEEmDoynn tii-deploy" >> /home/tii/.ssh/authorized_keys && chown -R tii:tii /home/tii/.ssh && chmod 700 /home/tii/.ssh && chmod 600 /home/tii/.ssh/authorized_keys
```

**Expected:** nothing is printed. That means it worked.

> You can remove this at any time by deleting that one line from
> `/home/tii/.ssh/authorized_keys`. The website then simply stops
> updating by itself, and nothing else is affected.

Your developer will tell you when the site is live.

### 4.2 The HTTPS certificate

Once the code is on the server, the HTTPS certificate (the padlock in the
address bar) is issued with:

```bash
certbot --nginx -d trustincomeidea.com -d www.trustincomeidea.com
```

If that command is not found:

```bash
apt-get install -y certbot python3-certbot-nginx
```

then run it again.

---

## Step 5 — Email (your developer needs this from you)

The website sends email: password resets, receipts, and notifications when
a student enrols. For that it needs an email sending service.

Ask whoever you want to use — the most common ones are **Mailgun**,
**SendGrid**, **Amazon SES** or **Brevo** — for these three things:

1. The **SMTP host** (for example `smtp.mailgun.org`)
2. The **SMTP port** (usually `587`)
3. The **SMTP username and password**
4. The **sending domain** (for example `trustincomeidea.com`)

Also make sure the sending domain's DNS records are set, as that provider
instructs — usually two TXT records and two CNAME records.

Your developer will put these into the server's settings. You never need to
see the password yourself.

---

## Step 5b — The mail password on the server

The website sends email through your mail provider. The password for that
is stored in one file on the server.

Your developer will fill this in for you. If you are doing it yourself,
SSH in as `root` and run:

```bash
nano /var/www/shared/.env
```

Find the line that starts with `MAIL_PASSWORD=` and put your mail
provider's password after the `=` and nothing else. Then save the file and
press `Ctrl` and `X` to leave, and `Y` to confirm.

To check it worked, your developer can send a test email from the admin
area.

---

## Step 6 — Everyday use

After the setup, you will rarely need to log into the server at all.

- **Adding courses, students, payments and certificates** — done in the
  website's admin area, in a browser. See the owner's runbook.
- **Checking the site is healthy** — your developer shows you the one
  command that reports it.
- **Updating the website** — your developer pushes the code; the server
  updates itself.
- **Backups** — taken automatically. Your developer shows you how to
  restore one if it is ever needed.

---

## If something goes wrong

| What you see | What it means | What to do |
|---|---|---|
| `Permission denied` when logging in | Wrong password | Reset it in the provider's panel |
| `Host key verification failed` | The server was reinstalled | See below |
| Website shows "502 Bad Gateway" | PHP is not running | `sudo systemctl restart php8.3-fpm` |
| Website shows "502" after a deploy | The deploy rolled back | Tell your developer; the old version is live |
| Website loads but looks unstyled | The front-end files are missing | Tell your developer |
| Emails are not arriving | SMTP is not set up yet | Section 5 |
| Certificate will not download | DNS has not spread yet | Wait, then try again |

### "Host key verification failed"

This happens when a server is reinstalled, so its identity changes. Run:

```bash
ssh-keygen -R 203.0.113.45
```

then connect again and type `yes`.

### Everything is broken and you want to start over

This is only worth doing if the server is badly configured. It deletes
everything on the server, so do not do it casually:

```bash
rm -rf /var/www/trustincomeidea /var/www/releases /var/www/shared
bash /root/setup-server.sh
```

---

## A note on security

Three things protect this server, and all three are already set up for you:

1. **Only key-based login for the deploy account.** The website updates
   through a specific key, not a password that can be guessed.
2. **A firewall.** Only web traffic and SSH can reach the server.
3. **A fresh, random database password.** Generated during setup.

Two habits worth keeping:

- **Never share the root password.** Give your developer the deploy
  account instead.
- **Never paste a command you do not understand.** Look at a script with
  `less` first, as in step 2.2. If something asks you to type a password
  or delete files, that is a reason to check with your developer.

---

## Quick reference

```bash
# Am I connected?
whoami                                  # should say root

# Get the newest setup script again
curl -fsSL https://raw.githubusercontent.com/mdmahinpro/trading-lms/main/deploy/setup-server.sh -o /root/setup-server.sh

# Check the server's connection
curl -fsSL https://raw.githubusercontent.com/mdmahinpro/trading-lms/main/deploy/check-connection.sh -o /root/check-connection.sh
bash /root/check-connection.sh

# Is the site running?
sudo systemctl status nginx
sudo systemctl status php8.3-fpm
sudo systemctl status mysql

# Recent errors
sudo tail -50 /var/www/shared/storage/logs/laravel.log

# Disk space
df -h

# Restart everything
sudo systemctl restart nginx php8.3-fpm mysql
```
