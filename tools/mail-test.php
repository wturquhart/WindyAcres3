<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';

$to = $argv[1] ?? $config['site']['email'];

echo 'transport : ', !empty($config['smtp']['enabled']) ? 'smtp' : 'sendmail', PHP_EOL;
echo 'from      : ', $config['mail']['from'], PHP_EOL;
echo 'to        : ', $to, PHP_EOL;

if (!empty($config['smtp']['enabled'])) {
    echo 'server    : ', $config['smtp']['host'], ':', $config['smtp']['port'], ' (', $config['smtp']['secure'], ')', PHP_EOL;
}

$ok = send_mail($to, 'Mail test ' . date('H:i:s'), "Test from tools/mail-test.php\n");
echo $ok ? 'result    : handed off OK' : 'result    : FAILED', PHP_EOL;
echo 'log       : ', APP_ROOT, '/logs/mail.log', PHP_EOL;
exit($ok ? 0 : 1);