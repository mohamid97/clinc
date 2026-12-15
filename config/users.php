<?php

declare(strict_types=1);

return [
    'system_owner' => [
        'name' => env('SYSTEM_OWNER_NAME', 'System Owner'),
        'email' => env('SYSTEM_OWNER_EMAIL', ''),
        'password' => env('SYSTEM_OWNER_PASSWORD', ''),
    ],
];
