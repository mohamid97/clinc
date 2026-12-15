<?php

declare(strict_types=1);

namespace Modules\Users\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;
use Modules\Users\Models\User;

class SystemOwnerSeeder extends Seeder
{
    public function run(): void
    {
        $name = 'cangrow-group';
        $email = 'cangrow-group@gmail.com';
        $password = bcrypt('password');

        if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($password) < 8) {
            throw new InvalidArgumentException(
                'Set SYSTEM_OWNER_NAME, SYSTEM_OWNER_EMAIL, and a SYSTEM_OWNER_PASSWORD of at least 8 characters before seeding.',
            );
        }

        DB::transaction(function () use ($name, $email, $password): void {
            $systemOwners = User::withTrashed()
                ->where('is_system_owner', true)
                ->lockForUpdate()
                ->get();

            if ($systemOwners->count() > 1) {
                throw new LogicException('Only one system owner may exist.');
            }

            $owner = $systemOwners->first();
            $configuredEmailUser = User::withTrashed()->where('email', $email)->first();

            if ($configuredEmailUser !== null && $owner !== null && ! $configuredEmailUser->is($owner)) {
                throw new LogicException('SYSTEM_OWNER_EMAIL already belongs to another user.');
            }

            if ($owner === null && $configuredEmailUser !== null) {
                throw new LogicException('SYSTEM_OWNER_EMAIL already belongs to a non-owner user.');
            }

            $owner ??= new User;
            $owner->forceFill([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'is_active' => true,
                'is_system_owner' => true,
            ]);

            if ($owner->trashed()) {
                $owner->restore();
            }

            $owner->save();
        });
    }
}
