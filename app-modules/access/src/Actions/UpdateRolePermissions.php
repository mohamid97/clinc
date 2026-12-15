<?php

declare(strict_types=1);

namespace Modules\Access\Actions;

use LogicException;
use Modules\Access\Support\ClinicContext;
use Spatie\Permission\Models\Role;

class UpdateRolePermissions
{
    public function __construct(private ClinicContext $clinicContext) {}

    /**
     * @param  list<string>  $permissions
     */
    public function handle(int $roleId, array $permissions): Role
    {
        $clinicId = $this->clinicContext->clinicId();

        if ($clinicId === null) {
            throw new LogicException('A clinic context is required to update role permissions.');
        }

        $role = Role::query()
            ->where('clinic_id', $clinicId)
            ->findOrFail($roleId);
        $role->syncPermissions($permissions);

        return $role->load('permissions');
    }
}
