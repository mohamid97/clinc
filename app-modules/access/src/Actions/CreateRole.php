<?php

declare(strict_types=1);

namespace Modules\Access\Actions;

use LogicException;
use Modules\Access\Support\ClinicContext;
use Spatie\Permission\Models\Role;

class CreateRole
{
    public function __construct(private ClinicContext $clinicContext) {}

    /**
     * @param  list<string>  $permissions
     */
    public function handle(string $name, array $permissions): Role
    {
        if ($this->clinicContext->clinicId() === null) {
            throw new LogicException('A clinic context is required to create a role.');
        }

        $role = Role::create([
            'name' => $name,
            'guard_name' => (string) config('access.guard_name', 'web'),
        ]);

        $role->syncPermissions($permissions);

        return $role->load('permissions');
    }
}
