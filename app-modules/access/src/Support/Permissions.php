<?php

declare(strict_types=1);

namespace Modules\Access\Support;

enum Permissions: string
{
    case StaffView = 'staff.view';
    case StaffManage = 'staff.manage';
    case RolesView = 'roles.view';
    case RolesManage = 'roles.manage';
}
