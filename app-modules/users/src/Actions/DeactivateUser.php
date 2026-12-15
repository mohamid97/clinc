<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Modules\Users\Models\User;

class DeactivateUser
{
    public function handle(User $user): void
    {
        $user->forceFill(['is_active' => false])->save();
        $user->tokens()->delete();
    }
}
