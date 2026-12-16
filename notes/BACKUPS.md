# Encrypted backups — Trust Income Idea

The backup command creates one archive containing the **database dump** and the
**uploaded files**, encrypts it with AES-256-GCM, and copies it to every
configured destination.

```
storage/app/backups/      working directory (never committed)
        │
        ├─ mysqldump ──► database.sql
        ├─ copy ───────► files/…            (uploads, certificates)
        │
        ├─ tar -czf ──► backup-<stamp>.tar.gz
        ├─ encrypt ───► backup-<stamp>.tar.gz.enc   (AES-256-GCM, PBKDF2)
        └─ copy ──────► every destination
```

---

## 1. Configure it

In `.env`:

```dotenv
# A long random passphrase. Generate one with:
#   php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
BACKUP_ENCRYPTION_KEY=

# Two destinations: one on the server, one off the server.
# The format is "label=path" or just "path", separated by commas.
BACKUP_DESTINATIONS="local=/var/backups/tii, offsite=/mnt/backups/tii-offsite"

# How long to keep each backup.
BACKUP_RETENTION_DAYS=14

# Only needed when mysqldump is not on the PATH.
# BACKUP_MYSQLDUMP_PATH=/usr/bin/mysqldump
```

**The key is the whole point.** Without it the archive cannot be read, which is
what makes it safe to send to a second provider. Treat it like a password:
store it in the password manager, and keep a copy somewhere the server cannot
reach. If the key is lost, every backup is permanently unreadable.

### Off-site destinations

The second destination should live somewhere a different provider controls, so
one account compromise cannot destroy both copies. Options:

| Destination | How to mount it |
|---|---|
| A second VPS or NAS | `sshfs` or `rclone mount` |
| Cloud storage | `rclone mount` for Drive/Dropbox/S3 |
| A second Hostinger account | `rclone mount` against its WebDAV/SFTP |

A working `rclone` example:

```bash
rclone mount gdrive:backups/trustincomeidea /mnt/backups/tii-offsite \
  --daemon --allow-other
```

Add the mount to `/etc/fstab` so it survives a reboot, and make sure the
service that runs the backup waits for it — with systemd, use
`RequiresMountsFor=/mnt/backups/tii-offsite`.

---

## 2. Run it

```bash
# Create a backup now
php artisan backup:run

# Override the destinations for a one-off run
php artisan backup:run --destinations="/tmp/backup-test"

# Check that a backup can be decrypted and read
php artisan backup:verify /var/backups/tii/backup-2026-12-15_021500.tar.gz.enc

# Restore (preview first, then apply)
php artisan backup:restore /var/backups/tii/backup-2026-12-15_021500.tar.gz.enc
php artisan backup:restore /var/backups/tii/backup-2026-12-15_021500.tar.gz.enc --confirm
```

The backup is scheduled daily at **02:15**, before the YouTube sync at 03:30.
With the scheduler running:

```bash
* * * * * cd /var/www/trustincomeidea && php artisan schedule:run >> /dev/null 2>&1
```

---

## 3. What is in the archive

```
./database.sql          the full MariaDB dump
./files/…               everything under storage/app
```

The dump is taken with `--single-transaction`, so it is consistent while the
site is serving traffic and does not lock tables.

---

## 4. Restore procedure

A backup that has never been restored is not a backup. Test the restore at
least once, on a copy of the server.

```bash
# 1. Confirm the archive is readable
php artisan backup:verify /var/backups/tii/backup-2026-12-15_021500.tar.gz.enc

# 2. Take a safety dump of the current database first
php artisan backup:run --destinations="/tmp/pre-restore-safety"

# 3. Restore
php artisan backup:restore /var/backups/tii/backup-2026-12-15_021500.tar.gz.enc --confirm

# 4. If the schema changed since the backup was taken
php artisan migrate --force

# 5. Clear the caches
php artisan optimize:clear
```

`backup:restore` replaces the uploaded files and the database. It does **not**
run migrations — do that manually if the schema moved on.

---

## 5. Test the restore on a scratch database

This is the safest way to prove the backups work without touching production.

`backup:restore` restores into the database named in `.env`, so a scratch test
must point the application at the scratch database first. Copy the live `.env`,
change only `DB_DATABASE`, and run the restore with that copy:

```bash
# 1. Create the scratch database
mysql -u root -p -e "CREATE DATABASE tii_restore_test;"

# 2. Point a copy of the app at the scratch database
cp /var/www/shared/.env /tmp/restore-test.env
sed -i 's/^DB_DATABASE=.*/DB_DATABASE=tii_restore_test/' /tmp/restore-test.env

# 3. Restore into it
DB_DATABASE=tii_restore_test \
  php artisan backup:restore /var/backups/tii/backup-2026-12-15_021500.tar.gz.enc --confirm

# 4. Compare the row counts against the live database
mysql -u root -p -e "SELECT COUNT(*) FROM users; SELECT COUNT(*) FROM courses;"
mysql -u root -p tii_restore_test -e "SELECT COUNT(*) FROM users; SELECT COUNT(*) FROM courses;"

# 5. Drop the scratch database
mysql -u root -p -e "DROP DATABASE tii_restore_test;"
```

The dump can also be loaded by hand, without the application:

```bash
#   openssl enc -d -aes-256-gcm -pbkdf2 -in <file>.enc -out /tmp/b.tar.gz
#   tar -xzf /tmp/b.tar.gz -C /tmp/restore
#   mysql -u root -p tii_restore_test < /tmp/restore/database.sql
```

Record the result. The point of the exercise is to have done it once before
the day it is needed.

### What a successful run looks like

A restore test that has actually passed covers all of this:

| Step | Expected result |
|---|---|
| `backup:run` | An `.enc` archive appears in every destination. |
| `backup:verify` with the right key | "Backup is readable and correctly encrypted." |
| `backup:verify` with a wrong key | "Decryption failed — the key is wrong or the file is corrupt." |
| Decrypt and extract | `database.sql` is present, plus the uploaded files. |
| Load into the scratch database | Every table is created and populated. |
| Compare row counts | Live and scratch match on every table. |
| Drop the scratch database | The live database is untouched throughout. |

A mismatch on even one table means the archive is not a faithful copy, and the
backup must not be trusted until it is understood.

---

## 6. Operational notes

**The working directory is cleaned automatically.** The plain `.tar.gz` and
the `.sql` dump are deleted as soon as the encrypted copy exists, and whatever
is left in `storage/app/backups/` is cleared after every run. A plaintext dump
never lingers on disk.

**Encryption uses PHP's openssl extension**, not the `openssl` command line
tool, so no extra binary is needed on the server. AES-256-GCM is
authenticated, so a tampered archive fails to decrypt rather than restoring
corrupt data.

**Retention is applied per destination** on every run: anything older than
`BACKUP_RETENTION_DAYS` whose name starts with `backup-` is deleted. Files
that are not backups are never touched.

**Verify on a schedule too.** A backup that cannot be decrypted is worse than
no backup at all, because it looks like a safety net. Add this to cron:

```cron
17 2 * * * cd /var/www/trustincomeidea && php artisan backup:verify "$(ls -t /var/backups/tii/*.enc | head -1)" >> /var/log/tii-backup.log 2>&1
```

---

## 7. Troubleshooting

**`mysqldump was not found`** — the binary is not on the PATH. Set
`BACKUP_MYSQLDUMP_PATH` to its full path, or install `mariadb-client`.

**`mysqldump failed: Access denied`** — the database credentials in `.env`
are wrong, or that user has no `SELECT`/`LOCK TABLES` rights.

**`This is not a backup produced by the application`** — the file is not a
backup archive, or it was truncated during transfer.

**`Decryption failed — the key is wrong or the file is corrupt`** — either the
key does not match, or the copy is damaged. AES-GCM detects corruption, so a
damaged file is reported rather than silently restoring bad data.

**The backup runs but nothing appears in the off-site folder** — the mount is
not present. Check it with `mount | grep offsite` and look at
`/var/log/tii-backup.log`.

**The archive is huge** — the uploads are being copied in full every time.
For very large media folders, exclude the directory from the backup and rely
on the origin's own replication:

```php
// In App\Services\BackupService::buildArchive()
// skip files under a given prefix
```
