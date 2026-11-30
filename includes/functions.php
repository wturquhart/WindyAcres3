<?php
declare(strict_types=1);

/* ---------- output ---------- */

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

/* ---------- request ---------- */

function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? $v : $default;
}

function clean(string $value, int $max = 500): string
{
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? '';
    return trim(mb_substr($value, 0, $max));
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = $_POST['csrf'] ?? '';
    return is_string($sent) && $sent !== '' && hash_equals(csrf_token(), $sent);
}

/* ---------- flash ---------- */

function flash_set(string $key, array $data): void
{
    $_SESSION['flash'][$key] = $data;
}

function flash_pull(string $key): array
{
    $data = $_SESSION['flash'][$key] ?? [];
    unset($_SESSION['flash'][$key]);
    return $data;
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

/* ---------- rate limiting ---------- */

function rate_limited(): bool
{
    global $config;

    $dir = APP_ROOT . '/logs/rate';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    $file = $dir . '/' . hash('xxh128', client_ip()) . '.json';
    $now  = time();
    $window = (int) $config['spam']['window_minutes'] * 60;

    $hits = [];
    if (is_file($file)) {
        $hits = json_decode((string) file_get_contents($file), true) ?: [];
    }
    $hits = array_values(array_filter($hits, static fn ($t) => is_int($t) && $t > $now - $window));

    if (count($hits) >= (int) $config['spam']['max_per_window']) {
        return true;
    }

    $hits[] = $now;
    @file_put_contents($file, json_encode($hits), LOCK_EX);
    return false;
}

/* ---------- logging ---------- */

function log_line(string $line): void
{
    $dir = APP_ROOT . '/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    $file = $dir . '/mail.log';
    if (is_file($file) && filesize($file) > 1048576) {
        @rename($file, $dir . '/mail.log.1');
    }

    @file_put_contents(
        $file,
        '[' . date('c') . '] ' . $line . PHP_EOL,
        FILE_APPEND | LOCK_EX
    );
}

function header_safe(string $value): string
{
    return trim(str_replace(["\r", "\n"], ' ', $value));
}

/* ---------- mail ---------- */

function send_mail(string $to, string $subject, string $body, ?string $replyTo = null): bool
{
    global $config;

    $from    = $config['mail']['from'];
    $subject = header_safe($config['mail']['subject_prefix'] . $subject);
    $replyTo = ($replyTo !== null && $config['mail']['reply_to_user']) ? header_safe($replyTo) : null;

    if (!is_email($from)) {
        log_line('FAIL invalid sender: ' . $from);
        return false;
    }
    if (!is_email($to)) {
        log_line('FAIL invalid recipient: ' . $to);
        return false;
    }

    if (!empty($config['smtp']['enabled'])) {
        try {
            smtp_send(
                $config['smtp'],
                $from,
                header_safe($config['mail']['from_name']),
                $to,
                $subject,
                $body,
                $replyTo
            );
            log_line('SENT(smtp) ' . $subject . ' -> ' . $to);
            return true;
        } catch (Throwable $e) {
            log_line('FAIL(smtp) ' . $subject . ' -> ' . $to . ' :: ' . $e->getMessage());
            if (empty($config['smtp']['fallback'])) {
                return false;
            }
        }
    }

    $headers = [
        'From: ' . header_safe($config['mail']['from_name']) . ' <' . $from . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=utf-8',
        'Content-Transfer-Encoding: 8bit',
        'X-Mailer: windyacres-site',
    ];
    if ($replyTo !== null) {
        $headers[] = 'Reply-To: ' . $replyTo;
    }

    $ok = @mail($to, $subject, $body, implode("\r\n", $headers), '-f' . $from);
    log_line(($ok ? 'SENT(sendmail) ' : 'FAIL(sendmail) ') . $subject . ' -> ' . $to);
    return $ok;
}

/* ---------- validation ---------- */

function is_email(string $value): bool
{
    return filter_var($value, FILTER_VALIDATE_EMAIL) !== false && strlen($value) <= 190;
}

function is_phone(string $value): bool
{
    return (bool) preg_match('/^\+?[0-9 ()\-.ext]{7,25}$/i', $value);
}

/**
 * Validate a submission. Returns [errors[], clean values[]].
 */
function validate_submission(string $form): array
{
    $errors = [];
    $v = [];

    $v['name'] = clean(post('name'), 80);
    if (mb_strlen($v['name']) < 2) {
        $errors['name'] = 'Please give your full name.';
    }

    if ($form === 'contact') {
        $v['email'] = clean(post('email'), 190);
        $v['phone'] = clean(post('phone'), 25);
        $v['message'] = clean(post('message'), 3000);

        if (!is_email($v['email'])) {
            $errors['email'] = 'That email address doesn\'t look right.';
        }
        if ($v['phone'] !== '' && !is_phone($v['phone'])) {
            $errors['phone'] = 'That phone number doesn\'t look right.';
        }
        if (mb_strlen($v['message']) < 5) {
            $errors['message'] = 'Add a line or two so we can help.';
        }
    } else {
        $v['contact'] = clean(post('contact'), 190);
        $v['dates'] = clean(post('dates'), 120);
        $v['trailer'] = post('trailer') === 'yes' ? 'yes' : 'no';
        $v['notes'] = clean(post('notes'), 2000);

        if (!is_email($v['contact']) && !is_phone($v['contact'])) {
            $errors['contact'] = 'Enter an email address or a phone number.';
        }
        if (mb_strlen($v['dates']) < 2) {
            $errors['dates'] = 'Which dates are you after?';
        }
    }

    return [$errors, $v];
}