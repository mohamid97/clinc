<?php

declare(strict_types=1);

namespace Modules\Users\Support;

enum Permissions: string
{
    case UsersView = 'users.view';
    case UsersManage = 'users.manage';
}
