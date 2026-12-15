<?php

declare(strict_types=1);
use Modules\Access\Support\Permissions;

return [
    'guard_name' => 'web',
    'permission_enums' => [
        Permissions::class,
        Modules\Users\Support\Permissions::class,
    ],
    'default_roles' => [
        'Doctor',
        'Secretary',
        'Nurse',
        'Accountant',
    ],
];
