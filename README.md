# Windy Acres Cottages & Apiary — website

PHP 8.1+ static-render site with server-side contact and online booking handlers.

## Install

1. Upload the whole folder to the web root (or a subfolder — paths self-detect).
2. Point the domain at it. `mod_rewrite` must be enabled for clean URLs.
3. `chmod 775 logs/` (and `logs/rate/` after first run) so the web user can write.
4. Edit `config.php`: real email, sender address, phone, timezone.
5. Delete the Unsplash URLs in `data/site.php` and `pages/*.php` as you replace
   them with real photography in `assets/img/`.

## Mail

Sending is transport-abstracted in `send_mail()` (`includes/functions.php`).

Default is PHP's `mail()` with an envelope sender, which needs a local MTA. On a
Virtualmin/Postfix box that means the `from` address must be a real mailbox owned
by the domain user, or Postfix rejects with `not owned by user`.

For reliable delivery, use authenticated SMTP. Copy `config.local.example.php` to
`config.local.php`, fill in provider credentials, set `enabled => true`. That file
is gitignored, so credentials never reach the repo.

Diagnose with:

    sudo -u SITEUSER php tools/mail-test.php you@example.com
    tail -n 5 logs/mail.log

Every submission logs `ACCEPT`, `REJECT`, `DROP`, then `SENT`/`FAIL` with the
server's own reason. Publish SPF and DKIM for the domain before judging
deliverability.

Online bookings from `/reserve` are also written to `logs/reservations.jsonl`
before email is sent, so each request has a persistent server-side record.

## Editing content

Copy lives in two places: `data/site.php` (amenities, house rules, local guide
entries, gallery captions) and the `pages/` templates for prose. Adding a guide
entry is one array row; adding a page is one file in `pages/` plus one word in
the `$allowed` array in `index.php`.

## Spam controls

Hidden honeypot field, a minimum 3-second submit time, and a flat-file rate
limit of 3 posts per IP per 10 minutes. Tune in `config.php`. Bot submissions
are accepted silently and dropped.