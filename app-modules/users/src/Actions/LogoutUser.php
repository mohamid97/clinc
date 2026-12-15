<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Laravel\Sanctum\PersonalAccessToken;
use Modules\Users\Models\User;

class LogoutUser
{
    public function handle(User $user): void
    {
        $currentAccessToken = $user->currentAccessToken();

        if ($currentAccessToken instanceof PersonalAccessToken) {
            $currentAccessToken->delete();
        }
    }
}
