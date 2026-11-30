<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';

$site = $config['site'];
$back = url('reserve') . '#form';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect(url('reserve'));
}

if (!csrf_valid()) {
    log_line('DROP booking csrf mismatch from ' . client_ip());
    flash_set('booking', ['errors' => ['_' => 'Your session expired. Please send it once more.'], 'old' => $_POST]);
    redirect($back);
}

$honey  = trim(post('honey'));
$sentAt = (int) post('ts');
$age    = $sentAt > 0 ? time() - $sentAt : 999;
$tooFast = $sentAt > 0 && $age >= 0 && $age < (int) $config['spam']['min_seconds'];

if ($honey !== '' || $tooFast) {
    log_line(($honey !== '' ? 'DROP booking honeypot' : 'DROP booking too fast (' . $age . 's)') . ' from ' . client_ip());
    flash_set('thanks', ['kind' => 'booking']);
    redirect(url('thanks'));
}

if (rate_limited()) {
    log_line('DROP booking rate limited from ' . client_ip());
    flash_set('booking', [
        'errors' => ['_' => 'That was a few in a row. Wait ten minutes, or email us directly.'],
        'old'    => $_POST,
    ]);
    redirect($back);
}

$errors = [];
$v = [];

$v['name']      = clean(post('name'), 80);
$v['email']     = clean(post('email'), 190);
$v['phone']     = clean(post('phone'), 25);
$v['arrival']   = clean(post('arrival'), 10);
$v['departure'] = clean(post('departure'), 10);
$v['notes']     = clean(post('notes'), 2000);
$v['guests']    = (int) post('guests');

$allowedCottages = ['any', 'sunrise', 'mesquite', 'porchlight', 'apiary'];
$v['cottage'] = post('cottage');
if (!in_array($v['cottage'], $allowedCottages, true)) {
    $v['cottage'] = 'any';
}

if (mb_strlen($v['name']) < 2) {
    $errors['name'] = 'Please give your full name.';
}
if (!is_email($v['email'])) {
    $errors['email'] = 'That email address doesn\'t look right.';
}
if (!is_phone($v['phone'])) {
    $errors['phone'] = 'That phone number doesn\'t look right.';
}
if ($v['guests'] < 1 || $v['guests'] > 8) {
    $errors['guests'] = 'Guest count must be between 1 and 8.';
}

$arrival = DateTimeImmutable::createFromFormat('Y-m-d', $v['arrival']);
$departure = DateTimeImmutable::createFromFormat('Y-m-d', $v['departure']);
$arrivalOk = $arrival && $arrival->format('Y-m-d') === $v['arrival'];
$departureOk = $departure && $departure->format('Y-m-d') === $v['departure'];

if (!$arrivalOk) {
    $errors['arrival'] = 'Choose a valid arrival date.';
}
if (!$departureOk) {
    $errors['departure'] = 'Choose a valid departure date.';
}
if ($arrivalOk && $departureOk) {
    $today = new DateTimeImmutable('today');
    if ($arrival < $today) {
        $errors['arrival'] = 'Arrival date can\'t be in the past.';
    }
    if ($departure <= $arrival) {
        $errors['departure'] = 'Departure must be after arrival.';
    }
}

if ($errors) {
    log_line('REJECT booking ' . implode(',', array_keys($errors)) . ' from ' . client_ip());
    flash_set('booking', ['errors' => $errors, 'old' => $_POST]);
    redirect($back);
}

$bookingId = strtoupper(substr(bin2hex(random_bytes(5)), 0, 10));
$nights = (int) $arrival->diff($departure)->format('%a');

$record = [
    'booking_id' => $bookingId,
    'submitted_at' => date('c'),
    'ip' => client_ip(),
    'name' => $v['name'],
    'email' => $v['email'],
    'phone' => $v['phone'],
    'arrival' => $v['arrival'],
    'departure' => $v['departure'],
    'nights' => $nights,
    'guests' => $v['guests'],
    'cottage' => $v['cottage'],
    'notes' => $v['notes'],
];

$logFile = APP_ROOT . '/logs/reservations.jsonl';
$saved = @file_put_contents($logFile, json_encode($record, JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX);
if ($saved === false) {
    log_line('FAIL booking save ' . $bookingId . ' from ' . client_ip());
    flash_set('booking', [
        'errors' => ['_' => 'We couldn\'t save your booking right now. Please try again or email us directly.'],
        'old'    => $_POST,
    ]);
    redirect($back);
}

$cottageLabel = match ($v['cottage']) {
    'sunrise' => 'Sunrise Cottage',
    'mesquite' => 'Mesquite Cottage',
    'porchlight' => 'Porchlight Cottage',
    'apiary' => 'Apiary Cottage',
    default => 'Any available cottage',
};

$ownerLines = [
    'ONLINE BOOKING REQUEST',
    '',
    'Booking ID: ' . $bookingId,
    'Name:       ' . $v['name'],
    'Email:      ' . $v['email'],
    'Phone:      ' . $v['phone'],
    'Arrival:    ' . $v['arrival'],
    'Departure:  ' . $v['departure'],
    'Nights:     ' . $nights,
    'Guests:     ' . (string) $v['guests'],
    'Cottage:    ' . $cottageLabel,
    '',
    'Notes:',
    $v['notes'] !== '' ? $v['notes'] : '(none)',
];
$ownerBody = implode("\n", $ownerLines) . "\n\n--\n"
           . 'Sent ' . date('D, j M Y H:i T') . ' from ' . client_ip() . "\n"
           . 'Page: /reserve';

log_line('ACCEPT booking ' . $bookingId . ' from ' . client_ip());

if (!send_mail($site['email'], 'Online booking — ' . $v['arrival'] . ' to ' . $v['departure'], $ownerBody, $v['email'])) {
    flash_set('booking', [
        'errors' => ['_' => 'Your booking was saved, but we could not send notification email. Please email us directly to confirm receipt.'],
        'old'    => $_POST,
    ]);
    redirect($back);
}

$guestLines = [
    'Thanks for booking with Windy Acres.',
    '',
    'Booking ID: ' . $bookingId,
    'Requested stay: ' . $v['arrival'] . ' to ' . $v['departure'] . ' (' . $nights . ' nights)',
    'Guests: ' . (string) $v['guests'],
    'Cottage preference: ' . $cottageLabel,
    '',
    'We will reply to confirm availability and next steps.',
    'If you need immediate help, contact ' . $site['email'] . '.',
];
$guestBody = implode("\n", $guestLines);
send_mail($v['email'], 'We received your booking request (' . $bookingId . ')', $guestBody, $site['email']);

flash_set('thanks', ['kind' => 'booking']);
redirect(url('thanks'));
