<?php
declare(strict_types=1);

return [
    'database' => [
        'host' => 'localhost',
        'name' => 'CPANEL_PREFIX_DATABASE',
        'username' => 'CPANEL_PREFIX_USER',
        'password' => 'SET_THIS_IN_HOSTGATOR',
    ],
    'app' => [
        'base_url' => 'https://lumierenoivas.com.br',
        'secure_cookies' => true,
    ],
    'mail' => [
        'host' => 'smtp.titan.email',
        'port' => 587,
        'username' => 'YOUR_TITAN_EMAIL',
        'password' => 'SET_THIS_IN_HOSTGATOR',
        'from_email' => 'YOUR_TITAN_EMAIL',
        'from_name' => 'Lumière Noivas',
    ],
];
