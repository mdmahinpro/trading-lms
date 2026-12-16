# VPS details to send your developer

Fill this in and send it to your developer. It is the only information they
need to configure the server and put the website on it.

**Do not send your root password.** If they need it, they will ask you for
it separately and you can change it afterwards.

---

## 1. The server

| Item | Value |
|------|-------|
| Server IP address | `_______________________` |
| Server location (region) | `_______________________` |
| Server plan | e.g. KVM 1 |
| Operating system | `Ubuntu 22.04` / `Ubuntu 24.04` / `________________` |
| Username (usually `root`) | `_______________________` |

## 2. The domain

| Item | Value |
|------|-------|
| Domain name | `trustincomeidea.com` |
| Domain registrar | `_______________________` |
| Nameserver 1 | `_______________________` |
| Nameserver 2 | `_______________________` |

> If you have not bought the domain yet, leave this section empty and buy it
> first. The website cannot go live without it.

## 3. After running the setup script

The setup script prints these at the end.

| Item | Value |
|------|-------|
| Database name | `trustincomeidea` |
| Database user | `trustincomeidea` |
| Database password | `_______________________` |

> The password is shown **once**. If you did not save it, run this on the
> server to make a new one:
>
> ```bash
> NEW_PASSWORD=$(head -c 18 /dev/urandom | base64 | tr -d '/+=' | head -c 24)
> mysql -e "ALTER USER 'trustincomeidea'@'localhost' IDENTIFIED BY '${NEW_PASSWORD}';"
> sed -i "s|^DB_PASSWORD=.*|DB_PASSWORD=${NEW_PASSWORD}|" /var/www/shared/.env
> echo "New password: ${NEW_PASSWORD}"
> ```
>
> Then send the new password to your developer.

## 4. The deploy key

The setup script creates the key. Get its **public** half with:

```bash
cat /var/www/shared/tii_deploy.pub
```

Send the output to your developer. It looks like this:

```
ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAI... tii_deploy
```

> Send **only** the line ending in `.pub`. The other file,
> `tii_deploy`, is the private key. **Never send the private key** in an
> email or a chat message. Your developer will tell you how to hand it over
> safely.

## 5. Email (optional at first, needed before launch)

| Item | Value |
|------|-------|
| Email service used | `_______________________` |
| SMTP host | `_______________________` |
| SMTP port | `587` |
| SMTP username | `_______________________` |
| SMTP password | *(send separately, securely)* |

## 6. Signing off

Send this sheet to your developer. Once they confirm the website is live
and the email works, tick these:

- [ ] The website opens at `https://trustincomeidea.com`
- [ ] The address bar shows a padlock
- [ ] The admin area opens at `https://trustincomeidea.com/login`
- [ ] A password-reset email arrives
- [ ] The DNS settings point at the server's IP address
