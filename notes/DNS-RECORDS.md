# DNS and email records — Trust Income Idea

Domain: `trustincomeidea.com`
Mail provider: Hostinger SMTP (`smtp.hostinger.com:465`, implicit TLS)

Everything below is applied in the domain's DNS zone editor. Records take up to
24 hours to propagate; SPF and DKIM can be checked in minutes with
`dig`/`nslookup`.

---

## 1. MX — where mail is delivered

| Type | Host | Value | Priority | TTL |
|---|---|---|---|---|
| MX | `@` | `mail.trustincomeidea.com` | 10 | 3600 |

`mail.trustincomeidea.com` must resolve to the same server that runs the site
and the Hostinger mail service. If the domain uses Hostinger's mail, this is
already set up by the host — check before changing it.

## 2. SPF — which servers may send as this domain

SPF must list **every** host that is allowed to send mail. Keep it under 10
lookups (the DNS limit).

| Type | Host | Value | TTL |
|---|---|---|---|
| TXT | `@` | `v=spf1 include:_spf.hostinger.com ~all` | 3600 |

`~all` means "soft fail": mail from unlisted servers is still delivered but
marked as suspicious. Start here, and tighten to `-all` once SPF and DKIM are
both confirmed passing.

> **Do not** add Google, Microsoft or Mailchimp to this record unless those
> services actually send mail for the domain. Every extra entry is one more
> thing to keep in sync.

## 3. DKIM — cryptographic signature on outgoing mail

DKIM is **not** a DNS record you can write by hand — the provider generates a
selector and a key pair, and you publish the public half.

Hostinger supplies a DKIM key when a mailbox is created in hPanel
(*Mailbox → Manage → Advanced → DKIM*). It gives a TXT record in this shape:

| Type | Host | Value | TTL |
|---|---|---|---|
| TXT | `default._domainkey` | `v=DKIM1; k=rsa; p=MIGfMA0GCSq...` (copy verbatim from hPanel) | 3600 |

The selector in the hostname (`default`, `mail`, or whatever hPanel shows) must
match the one used by the SMTP account.

### Verify

```bash
dig +short TXT default._domainkey.trustincomeidea.com
```

The output must start with `v=DKIM1;`.

## 4. DMARC — what to do when SPF or DKIM fails

| Type | Host | Value | TTL |
|---|---|---|---|
| TXT | `_dmarc` | `v=DMARC1; p=none; rua=mailto:dmarc-reports@trustincomeidea.com; fo=1; pct=100` | 3600 |

`p=none` starts in report-only mode: messages are delivered and the aggregate
report is sent to `dmarc-reports@` so failures can be seen before enforcing.

Once reports show a clean run for at least a week, tighten to:

```
v=DMARC1; p=quarantine; rua=mailto:dmarc-reports@trustincomeidea.com; fo=1; pct=100
```

and finally `p=reject`.

## 5. DKIM alignment for the "From" header

The `From:` address must live in the same domain as the SPF/DKIM records, or
receivers will flag it as spoofed.

The application sends as:

```
MAIL_FROM_ADDRESS="no-reply@trustincomeidea.com"
MAIL_EHLO_DOMAIN=trustincomeidea.com
```

Both are inside the protected domain, so SPF and DKIM align.

Administrative notifications go to `support@trustincomeidea.com`
(`contact.email` in Admin → Settings). If that address does not exist yet,
create it in hPanel, or the queue will accumulate mail that can never be
delivered.

## 6. Autodiscover / IMAP (optional)

Only needed if mail is read from a desktop client.

| Type | Host | Value | TTL |
|---|---|---|---|
| CNAME | `autoconfig` | `mail.trustincomeidea.com` | 3600 |
| CNAME | `autodiscover` | `mail.trustincomeidea.com` | 3600 |
| SRV | `_imap._tcp` | `0 5 143 mail.trustincomeidea.com` | 3600 |
| SRV | `_imaps._tcp` | `0 5 993 mail.trustincomeidea.com` | 3600 |
| SRV | `_submission._tcp` | `0 5 587 mail.trustincomeidea.com` | 3600 |

---

## How to confirm the whole setup

Run these from any machine:

```bash
# SPF
dig +short TXT trustincomeidea.com | grep spf

# DKIM
dig +short TXT default._domainkey.trustincomeidea.com

# DMARC
dig +short TXT _dmarc.trustincomeidea.com

# MX
dig +short MX trustincomeidea.com
```

Then send a real message from the application and inspect the received headers:

- `Authentication-Results` should show `spf=pass`, `dkim=pass`, `dmarc=pass`
- `Return-Path` should be the sending mailbox
- `From:` should be `no-reply@trustincomeidea.com`

A quick end-to-end check on the server:

```bash
php artisan tinker --execute="Illuminate\Support\Facades\Mail::raw('SPF/DKIM/DMARC check', function(\$m){ \$m->to('your-personal-address@gmail.com')->subject('Trust Income Idea mail test'); }); echo 'sent'.PHP_EOL;"
```

Then read it at mail-tester.com (paste the raw headers) or in the recipient's
spam folder.

---

## Troubleshooting

**SPF says `permerror`** — the record has a syntax problem, most often a
stray space, a duplicated `v=spf1`, or more than 10 DNS lookups.

**DKIM says `permerror` / `body hash did not verify`** — the body was modified
in transit (usually a mail gateway or forwarding rule rewriting the content).
Check for a mail-scanning service in front of the inbox.

**DMARC says `fail` while SPF and DKIM both pass** — this is an *alignment*
problem: the `From:` domain and the DKIM `d=` domain differ, or the SPF record
does not authorise the sending host. Both are already correct in the
configuration above, so check that the live `.env` matches it.

**Everything passes but mail lands in spam** — check the `pct` and `rua` in the
DMARC record, and look for a reverse DNS (PTR) record for the sending server.
Many corporate receivers require a PTR record that maps back to the sending
domain.
