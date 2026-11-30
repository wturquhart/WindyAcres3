<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';

$site = $config['site'];

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect(url('contact'));
}

$form = post('form') === 'reserve' ? 'reserve' : 'contact';
$back = url($form === 'reserve' ? '' : 'contact') . '#form';

/* --- CSRF --- */
if (!csrf_valid()) {
    log_line('DROP csrf mismatch from ' . client_ip());
    flash_set($form, ['errors' => ['_' => 'Your session expired. Please send it once more.'], 'old' => $_POST]);
    redirect($back);
}

/* --- bot filters: honeypot + minimum fill time --- */
$honey  = trim(post('honey'));
$sentAt = (int) post('ts');
$age    = $sentAt > 0 ? time() - $sentAt : 999;
$tooFast = $sentAt > 0 && $age >= 0 && $age < (int) $config['spam']['min_seconds'];

if ($honey !== '' || $tooFast) {
    log_line(($honey !== '' ? 'DROP honeypot' : 'DROP too fast (' . $age . 's)') . ' from ' . client_ip());
    flash_set('thanks', ['kind' => $form]);
    redirect(url('thanks'));
}

/* --- rate limit --- */
if (rate_limited()) {
    log_line('DROP rate limited from ' . client_ip());
    flash_set($form, [
        'errors' => ['_' => 'That was a few in a row. Wait ten minutes, or email us directly.'],
        'old'    => $_POST,
    ]);
    redirect($back);
}

/* --- validate --- */
[$errors, $v] = validate_submission($form);

if ($errors) {
    log_line('REJECT ' . implode(',', array_keys($errors)) . ' from ' . client_ip());
    flash_set($form, ['errors' => $errors, 'old' => $_POST]);
    redirect($back);
}

/* --- compose --- */
$lines = [];
$subject = '';
$replyTo = null;

if ($form === 'reserve') {
    $subject = 'Reservation request — ' . $v['dates'];
    $replyTo = is_email($v['contact']) ? $v['contact'] : null;
    $lines = [
        'RESERVATION REQUEST',
        '',
        'Name:    ' . $v['name'],
        'Contact: ' . $v['contact'],
        'Dates:   ' . $v['dates'],
        'Trailer: ' . ($v['trailer'] === 'yes' ? 'YES — cargo/hauling trailer' : 'No'),
        '',
        'Notes:',
        $v['notes'] !== '' ? $v['notes'] : '(none)',
    ];
} else {
    $subject = 'Website message — ' . $v['name'];
    $replyTo = $v['email'];
    $lines = [
        'CONTACT FORM MESSAGE',
        '',
        'Name:  ' . $v['name'],
        'Email: ' . $v['email'],
        'Phone: ' . ($v['phone'] !== '' ? $v['phone'] : '(none)'),
        '',
        $v['message'],
    ];
}

$body = implode("\n", $lines) . "\n\n--\n"
      . 'Sent ' . date('D, j M Y H:i T') . ' from ' . client_ip() . "\n"
      . 'Page: ' . ($form === 'reserve' ? '/#availability' : '/contact');

log_line('ACCEPT ' . $form . ' from ' . client_ip());

/* --- send --- */
if (!send_mail($site['email'], $subject, $body, $replyTo)) {
    flash_set($form, [
        'errors' => ['_' => 'We couldn\'t send that just now. Email ' . $site['email'] . ' directly and we\'ll pick it up.'],
        'old'    => $_POST,
    ]);
    redirect($back);
}

flash_set('thanks', ['kind' => $form]);
redirect(url('thanks'));