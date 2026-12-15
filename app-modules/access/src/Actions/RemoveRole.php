<?php

declare(strict_types=1);

namespace Modules\Access\Actions;

use Modules\Access\Models\ClinicMember;
use Modules\Access\Support\ClinicContext;
use Spatie\Permission\Models\Role;

class RemoveRole
{
    public function __construct(private ClinicContext $clinicContext) {}

    public function handle(int $userId, int $roleId): ClinicMember
    {
        $clinicId = $this->clinicContext->clinicId();

        if ($clinicId === null) {
            abort(400, 'An active clinic is required.');
        }

        $member = ClinicMember::query()
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->firstOrFail();
        $role = Role::query()
            ->where('clinic_id', $clinicId)
            ->findOrFail($roleId);

        $role->removeFromModels($userId);

        return $member->refresh();
    }
}
