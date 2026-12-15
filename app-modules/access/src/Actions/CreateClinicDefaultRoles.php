<?php

declare(strict_types=1);

namespace Modules\Access\Actions;

use Spatie\Permission\Models\Role;

class CreateClinicDefaultRoles
{
    public function handle(int $clinicId): void
    {
        $previousTeamId = getPermissionsTeamId();

        try {
            setPermissionsTeamId($clinicId);

            foreach (config('access.default_roles', []) as $roleName) {
                Role::query()->firstOrCreate([
                    'clinic_id' => $clinicId,
                    'name' => $roleName,
                    'guard_name' => (string) config('access.guard_name', 'web'),
                ]);
            }
        } finally {
            setPermissionsTeamId($previousTeamId);
        }
    }
}
