<?php

declare(strict_types=1);

namespace Modules\Access\Actions;

use LogicException;
use Modules\Access\Support\ClinicContext;
use Spatie\Permission\Models\Role;

class RevokeMemberRoles
{
    public function __construct(private ClinicContext $clinicContext) {}

    public function handle(int $userId): void
    {
        $clinicId = $this->clinicContext->clinicId();

        if ($clinicId === null) {
            throw new LogicException('A clinic context is required to revoke member roles.');
        }

        Role::query()
            ->where('clinic_id', $clinicId)
            ->get()
            ->each(fn (Role $role): Role => $role->removeFromModels($userId));
    }
}
