<?php
declare(strict_types=1);

return [
    'site' => [
        'name'        => 'Windy Acres Cottages & Apiary',
        'short'       => 'Windy Acres',
        'tagline'     => 'Cottages & Apiary',
        'street'      => '1485 Roznov Rd',
        'city'        => 'Fayetteville',
        'state'       => 'TX',
        'zip'         => '78940',
        'email'       => 'contact@windyacres.co',
        'phone'       => '',
        'checkin'     => 'After 1:00 PM',
        'checkout'    => 'By 12:00 PM',
        'deposit'     => '$50, refundable',
        'year_built'  => 2026,
    ],

    'mail' => [
        'from'           => 'noreply@windyacres.co',
        'from_name'      => 'Windy Acres website',
        'subject_prefix' => '[windyacres.co] ',
        'reply_to_user'  => true,
    ],

    'smtp' => [
        'enabled'  => false,
        'host'     => '',
        'port'     => 587,
        'secure'   => 'tls',
        'user'     => '',
        'pass'     => '',
        'timeout'  => 15,
        'fallback' => true,
    ],

    'spam' => [
        'min_seconds'     => 3,
        'max_per_window'  => 3,
        'window_minutes'  => 10,
    ],

    'timezone' => 'America/Chicago',
    'debug'    => false,
];