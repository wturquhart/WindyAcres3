# Windy Acres Cottages & Apiary — website

PHP 8.1+ static-render site with a server-side contact/reservation handler.

## Install

1. Upload the whole folder to the web root (or a subfolder — paths self-detect).
2. Point the domain at it. `mod_rewrite` must be enabled for clean URLs.
3. `chmod 775 logs/` (and `logs/rate/` after first run) so the web user can write.
4. Edit `config.php`: real email, sender address, phone, timezone.
5. Delete the Unsplash URLs in `data/site.php` and `pages/*.php` as you replace
   them with real photography in `assets/img/`.

## Mail

Out of the box this uses PHP's `mail()` with an envelope sender, which needs a
local MTA (sendmail/postfix) or the host's mail relay. If `mail()` is blocked,
drop PHPMailer into `includes/` and replace the body of `send_mail()` in
`includes/functions.php` with an SMTP call — nothing else changes.

Always send from a domain you control and set SPF/DKIM, or Gmail will bin it.

## Editing content

Copy lives in two places: `data/site.php` (amenities, house rules, local guide
entries, gallery captions) and the `pages/` templates for prose. Adding a guide
entry is one array row; adding a page is one file in `pages/` plus one word in
the `$allowed` array in `index.php`.

## Spam controls

Hidden honeypot field, a minimum 3-second submit time, and a flat-file rate
limit of 3 posts per IP per 10 minutes. Tune in `config.php`. Bot submissions
are accepted silently and dropped.