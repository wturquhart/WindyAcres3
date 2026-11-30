<?php
declare(strict_types=1);

/* ------------------------------------------------------------------
   Windy Acres installer.
   1. Change INSTALL_KEY below to something random.
   2. Visit /install.php?key=YOUR_KEY
   3. Delete install.php when it says done.
   ------------------------------------------------------------------ */

const INSTALL_KEY = 'change-me-to-something-random';
const LOCK_FILE   = __DIR__ . '/install.lock';

ob_start();

$cli = PHP_SAPI === 'cli';
$key = $_GET['key'] ?? $_POST['key'] ?? ($cli ? INSTALL_KEY : '');
$authorised = $key === INSTALL_KEY && INSTALL_KEY !== 'change-me-to-something-random';
$locked = is_file(LOCK_FILE);
$force  = isset($_GET['force']);

function h(?string $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function say(string $html): void
{
    echo $html . "\n";
}

function row(string $label, string $state, string $note = ''): void
{
    $class = match ($state) {
        'ok'   => 'ok',
        'warn' => 'warn',
        default => 'bad',
    };
    $mark = match ($state) {
        'ok' => '&#10003;',
        'warn' => '!',
        default => '&#10007;',
    };
    echo '<div class="row ' . $class . '"><span class="mark">' . $mark . '</span>'
        . '<span class="lbl">' . h($label) . '</span>'
        . ($note !== '' ? '<span class="note">' . h($note) . '</span>' : '')
        . "</div>\n";
}

/* ---------------- environment ---------------- */

$fatal = false;
$checks = [];

$checks[] = ['PHP ' . PHP_VERSION . ' (need 8.1+)', version_compare(PHP_VERSION, '8.1.0', '>='), 'fatal'];

foreach (['json', 'session', 'mbstring', 'filter', 'openssl'] as $ext) {
    $checks[] = ['extension: ' . $ext, extension_loaded($ext), 'fatal'];
}

foreach (['index.php', 'includes/mailer.php', 'includes/functions.php', 'includes/bootstrap.php', '.htaccess'] as $f) {
    $checks[] = ['file: ' . $f, is_file(__DIR__ . '/' . $f), 'fatal'];
}

$checks[] = ['web root writable (for config.local.php)', is_writable(__DIR__), 'fatal'];
$checks[] = ['logs/ writable or creatable', is_writable(__DIR__ . '/logs') || is_writable(__DIR__), 'fatal'];
$checks[] = ['HTTPS', !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'warn'];
$checks[] = ['sendmail_path set (fallback transport)', trim((string) ini_get('sendmail_path')) !== '', 'warn'];

$sessPath = session_save_path();
$checks[] = ['session path writable', $sessPath === '' || is_writable($sessPath), 'warn'];

foreach ($checks as [$label, $pass, $sev]) {
    if (!$pass && $sev === 'fatal') {
        $fatal = true;
    }
}

/* ---------------- POST: apply ---------------- */

$applied = [];
$testResult = null;

if ($authorised && $_SERVER['REQUEST_METHOD'] === 'POST' && !$fatal) {
    $recipient = trim((string) ($_POST['recipient'] ?? ''));
    $from      = trim((string) ($_POST['from'] ?? ''));
    $fromName  = trim((string) ($_POST['from_name'] ?? 'Windy Acres website'));
    $tz        = trim((string) ($_POST['timezone'] ?? 'America/Chicago'));
    $debug     = !empty($_POST['debug']);
    $smtpOn    = !empty($_POST['smtp_enabled']);
    $host      = trim((string) ($_POST['smtp_host'] ?? ''));
    $port      = (int) ($_POST['smtp_port'] ?? 587);
    $secure    = ($_POST['smtp_secure'] ?? 'tls') === 'ssl' ? 'ssl' : 'tls';
    $user      = trim((string) ($_POST['smtp_user'] ?? ''));
    $pass      = (string) ($_POST['smtp_pass'] ?? '');
    $testTo    = trim((string) ($_POST['test_to'] ?? ''));

    $errors = [];
    if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Recipient address is not valid.';
    }
    if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Sender address is not valid.';
    }
    if (!in_array($tz, timezone_identifiers_list(), true)) {
        $errors[] = 'Unknown timezone.';
    }
    if ($smtpOn) {
        if ($host === '' || !preg_match('/^[a-z0-9.\-]+\.[a-z]{2,}$/i', $host)) {
            $errors[] = 'SMTP host looks wrong.';
        }
        if ($port < 1 || $port > 65535) {
            $errors[] = 'SMTP port out of range.';
        }
        if ($user === '' || $pass === '') {
            $errors[] = 'SMTP needs both a username and a password.';
        }
    }
    if ($testTo !== '' && !filter_var($testTo, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Test address is not valid.';
    }

    if ($errors) {
        say('<div class="card err"><strong>Not saved:</strong><ul><li>' . implode('</li><li>', array_map('h', $errors)) . '</li></ul></div>');
    } else {
        $data = [
            'site' => ['email' => $recipient],
            'mail' => [
                'from'           => $from,
                'from_name'      => $fromName,
                'subject_prefix' => '[' . parse_url('https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'), PHP_URL_HOST) . '] ',
                'reply_to_user'  => true,
            ],
            'smtp' => [
                'enabled'  => $smtpOn,
                'host'     => $host,
                'port'     => $port,
                'secure'   => $secure,
                'user'     => $user,
                'pass'     => $pass,
                'timeout'  => 15,
                'fallback' => true,
            ],
            'timezone' => $tz,
            'debug'    => $debug,
        ];

        $php = "<?php\ndeclare(strict_types=1);\n\n/* Written by install.php " . date('c') . " */\n\nreturn "
             . var_export($data, true) . ";\n";

        $cfg = __DIR__ . '/config.local.php';
        if (file_put_contents($cfg, $php, LOCK_EX) === false) {
            say('<div class="card err">Could not write config.local.php — check directory permissions.</div>');
        } else {
            @chmod($cfg, 0640);
            $owner = @fileowner(__DIR__ . '/index.php');
            if ($owner !== false) {
                @chown($cfg, $owner);
            }
            $applied[] = 'Wrote config.local.php (0640).';

            foreach (['logs', 'logs/rate'] as $d) {
                $dir = __DIR__ . '/' . $d;
                if (!is_dir($dir)) {
                    @mkdir($dir, 0775, true);
                }
                @chmod($dir, 0775);
                if ($owner !== false) {
                    @chown($dir, $owner);
                }
            }
            $log = __DIR__ . '/logs/mail.log';
            if (!is_file($log)) {
                @touch($log);
            }
            @chmod($log, 0644);
            if ($owner !== false) {
                @chown($log, $owner);
            }
            $applied[] = 'Prepared logs/ and logs/mail.log.';

            require __DIR__ . '/includes/bootstrap.php';
            $applied[] = 'Loaded app config: transport is ' . ($config['smtp']['enabled'] ? 'SMTP' : 'sendmail') . '.';

            if ($testTo !== '') {
                $testResult = send_mail($testTo, 'Installer test', "Sent by install.php\n");
                $applied[] = $testResult ? 'Test message handed off.' : 'Test message FAILED — see below.';
            }

            if (function_exists('shell_exec')) {
                $out = @shell_exec('cd ' . escapeshellarg(__DIR__) . ' && for f in includes/*.php api/*.php config*.php index.php; do php -l "$f" 2>&1; done');
                if (is_string($out)) {
                    $bad = substr_count($out, 'Parse error');
                    $applied[] = $bad === 0 ? 'php -l: all files clean.' : 'php -l: ' . $bad . ' parse error(s).';
                }
            }

            @file_put_contents(LOCK_FILE, date('c') . "\n");
            $applied[] = 'Wrote install.lock.';
        }
    }
}

/* ---------------- DNS audit ---------------- */

$host = parse_url('https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'), PHP_URL_HOST) ?: 'localhost';
$spf = false;
$dmarc = false;
$dkimNote = 'selector is provider-specific';

if (function_exists('dns_get_record')) {
    foreach ((array) @dns_get_record($host, DNS_TXT) as $rec) {
        foreach ((array) ($rec['txt'] ?? []) as $txt) {
            if (stripos($txt, 'v=spf1') === 0) {
                $spf = true;
            }
        }
    }
    foreach ((array) @dns_get_record('_dmarc.' . $host, DNS_TXT) as $rec) {
        foreach ((array) ($rec['txt'] ?? []) as $txt) {
            if (stripos($txt, 'v=DMARC1') === 0) {
                $dmarc = true;
            }
        }
    }
}

/* ---------------- log tail ---------------- */

$logTail = [];
$logPath = __DIR__ . '/logs/mail.log';
if (is_file($logPath)) {
    $lines = @file($logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    $logTail = array_slice($lines, -6);
}

$cur = is_file(__DIR__ . '/config.local.php')
    ? (require __DIR__ . '/config.local.php')
    : [];
$c = fn (string $path, $default = '') => $path === '' ? $default : ($cur[$path] ?? $default);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Install · Windy Acres</title>
<style>
:root{--bg:#f8f4ec;--ink:#23251e;--muted:#5d6155;--line:#ded3bd;--olive:#3b4a36;--bad:#a8442f;--ok:#3f6b3a;--warn:#9a6b1e}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font:15px/1.6 ui-sans-serif,system-ui,sans-serif;padding:32px 18px}
.wrap{max-width:720px;margin:0 auto}
h1{font-size:24px;margin:0 0 4px}
p.sub{color:var(--muted);margin:0 0 24px}
.card{background:#fff;border:1px solid var(--line);border-radius:6px;padding:20px;margin-bottom:18px}
.card.err{border-left:4px solid var(--bad)}
.card.okay{border-left:4px solid var(--ok)}
.row{display:flex;gap:10px;align-items:baseline;padding:5px 0;border-bottom:1px dotted var(--line);font-size:14px}
.row:last-child{border-bottom:0}
.mark{width:18px;flex:0 0 18px;font-weight:700;text-align:center}
.row.ok .mark{color:var(--ok)} .row.bad .mark{color:var(--bad)} .row.warn .mark{color:var(--warn)}
.note{margin-left:auto;color:var(--muted);font-size:12px}
label{display:block;margin-bottom:12px;font-size:13px}
label span{display:block;font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:var(--olive);font-weight:700;margin-bottom:4px}
input[type=text],input[type=email],input[type=password],input[type=number],select{width:100%;padding:9px 10px;border:1px solid var(--line);border-radius:3px;font:15px inherit;background:#fff}
.g2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
button{background:var(--olive);color:#fff;border:0;padding:12px 22px;border-radius:3px;font-weight:700;font-size:13px;letter-spacing:.08em;text-transform:uppercase;cursor:pointer}
code{background:#f1ebdf;padding:1px 5px;border-radius:3px;font-size:12px}
pre{background:#1f2419;color:#e8e2d4;padding:12px;border-radius:4px;overflow:auto;font-size:12px}
ul{margin:8px 0;padding-left:20px}
</style>
</head>
<body>
<div class="wrap">
<h1>Windy Acres installer</h1>
<p class="sub">Writes <code>config.local.php</code>, secures <code>logs/</code>, tests the mail path, and audits DNS.</p>

<?php if (!$authorised): ?>
  <div class="card err">
    <strong>Key required.</strong>
    <p>Set <code>INSTALL_KEY</code> at the top of this file, then open <code>/install.php?key=YOUR_KEY</code>.</p>
  </div>
<?php else: ?>

  <?php if ($locked && !$force): ?>
    <div class="card okay">
      <strong>Already installed.</strong>
      <p>Delete <code>install.php</code>. Re-run with <code>?key=<?= h(INSTALL_KEY) ?>&amp;force=1</code> to overwrite.</p>
    </div>
  <?php endif; ?>

  <div class="card">
    <h2 style="font-size:16px;margin:0 0 10px">Environment</h2>
    <?php foreach ($checks as [$label, $pass, $sev]): ?>
      <?php row($label, $pass ? 'ok' : ($sev === 'fatal' ? 'bad' : 'warn'), $pass ? '' : ($sev === 'fatal' ? 'blocking' : 'non-fatal')); ?>
    <?php endforeach; ?>
    <?php if ($fatal): ?>
      <p style="color:var(--bad);margin:12px 0 0">Fix the blocking items above, then reload.</p>
    <?php endif; ?>
  </div>

  <?php if ($applied): ?>
    <div class="card <?= $testResult === false ? 'err' : 'okay' ?>">
      <h2 style="font-size:16px;margin:0 0 10px">Applied</h2>
      <ul><?php foreach ($applied as $a): ?><li><?= h($a) ?></li><?php endforeach; ?></ul>
      <?php if ($testResult === false): ?>
        <p><strong>Test failed.</strong> The reason is in the log below and in <code>logs/mail.log</code>.</p>
      <?php elseif ($testResult === true): ?>
        <p>Check the inbox — and the spam folder.</p>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if ($logTail): ?>
    <div class="card">
      <h2 style="font-size:16px;margin:0 0 10px">logs/mail.log (last lines)</h2>
      <pre><?= h(implode("\n", $logTail)) ?></pre>
    </div>
  <?php endif; ?>

  <?php if (!$fatal): ?>
  <div class="card">
    <h2 style="font-size:16px;margin:0 0 14px">Settings</h2>
    <form method="post" action="?key=<?= h(INSTALL_KEY) ?>&amp;force=1">
      <div class="g2">
        <label><span>Form recipient</span><input type="email" name="recipient" value="<?= h($c('site.email', 'contact@windyacres.co')) ?>" required></label>
        <label><span>Sender address (must exist)</span><input type="email" name="from" value="<?= h($c('mail.from', 'noreply@' . $host)) ?>" required></label>
      </div>
      <div class="g2">
        <label><span>Sender name</span><input type="text" name="from_name" value="<?= h($c('mail.from_name', 'Windy Acres website')) ?>"></label>
        <label><span>Timezone</span>
          <select name="timezone">
            <?php foreach (['America/Chicago', 'America/Denver', 'America/New_York', 'America/Los_Angeles', 'UTC'] as $z): ?>
              <option value="<?= h($z) ?>"<?= $c('timezone', 'America/Chicago') === $z ? ' selected' : '' ?>><?= h($z) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>

      <label style="display:flex;gap:8px;align-items:center;margin:16px 0">
        <input type="checkbox" name="smtp_enabled" value="1" style="width:auto"<?= !empty($cur['smtp']['enabled']) ? ' checked' : '' ?>>
        <span style="margin:0">Use authenticated SMTP (recommended)</span>
      </label>

      <div class="g2">
        <label><span>SMTP host</span><input type="text" name="smtp_host" value="<?= h($cur['smtp']['host'] ?? '') ?>" placeholder="mail.smtp2go.com"></label>
        <label><span>Port</span><input type="number" name="smtp_port" value="<?= h((string) ($cur['smtp']['port'] ?? 587)) ?>"></label>
      </div>
      <div class="g2">
        <label><span>SMTP user</span><input type="text" name="smtp_user" value="<?= h($cur['smtp']['user'] ?? '') ?>" autocomplete="off"></label>
        <label><span>SMTP password</span><input type="password" name="smtp_pass" value="<?= h($cur['smtp']['pass'] ?? '') ?>" autocomplete="new-password"></label>
      </div>
      <label><span>Encryption</span>
        <select name="smtp_secure">
          <option value="tls"<?= ($cur['smtp']['secure'] ?? 'tls') === 'tls' ? ' selected' : '' ?>>STARTTLS (587)</option>
          <option value="ssl"<?= ($cur['smtp']['secure'] ?? '') === 'ssl' ? ' selected' : '' ?>>Implicit TLS (465)</option>
        </select>
      </label>
      <label><span>Send test to</span><input type="email" name="test_to" value="<?= h($cur['site']['email'] ?? '') ?>" placeholder="you@example.com"></label>

      <label style="display:flex;gap:8px;align-items:center;margin:4px 0 18px">
        <input type="checkbox" name="debug" value="1" style="width:auto"<?= !empty($cur['debug']) ? ' checked' : '' ?>>
        <span style="margin:0">Debug mode (show errors on screen — turn off for production)</span>
      </label>

      <button type="submit">Apply and test</button>
    </form>
  </div>

  <div class="card">
    <h2 style="font-size:16px;margin:0 0 10px">DNS</h2>
    <?php row('SPF record', $spf ? 'ok' : 'warn', $spf ? '' : 'add at the provider'); ?>
    <?php row('DMARC record', $dmarc ? 'ok' : 'warn', $dmarc ? '' : 'start with p=none'); ?>
    <?php row('DKIM', 'warn', $dkimNote); ?>
    <p style="font-size:13px;color:var(--muted);margin:10px 0 0">These are advisory. Without all three, mail lands in spam even when the transport works.</p>
  </div>
  <?php endif; ?>

<?php endif; ?>
</div>
</body>
</html>
<?php ob_end_flush();