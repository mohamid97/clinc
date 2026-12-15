<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Modules\Users\Models\User;

class RegisterUser
{
    public function handle(string $name, string $email, ?string $phone, string $password): User
    {
        return User::query()->create([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'password' => $password,
        ]);
    }
}
