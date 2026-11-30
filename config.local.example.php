<?php
declare(strict_types=1);

/* Copy to config.local.php on the server and fill in. Never commit the copy. */

return [
    'smtp' => [
        'enabled' => true,
        'host'    => 'mail.smtp2go.com',
        'port'    => 587,
        'secure'  => 'tls',
        'user'    => 'YOUR_SMTP_USER',
        'pass'    => 'YOUR_SMTP_PASSWORD',
    ],
];