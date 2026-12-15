<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Modules\Users\Models\User;

class UpdateProfile
{
    /**
     * @param  array{name?: string, email?: string, phone?: string|null}  $data
     */
    public function handle(User $user, array $data): User
    {
        $user->fill($data)->save();

        return $user->refresh();
    }
}
