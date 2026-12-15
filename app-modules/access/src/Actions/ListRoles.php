<?php

declare(strict_types=1);

namespace Modules\Access\Actions;

use Illuminate\Database\Eloquent\Collection;
use LogicException;
use Modules\Access\Support\ClinicContext;
use Spatie\Permission\Models\Role;

class ListRoles
{
    public function __construct(private ClinicContext $clinicContext) {}

    /**
     * @return Collection<int, Role>
     */
    public function handle(): Collection
    {
        $clinicId = $this->clinicContext->clinicId();

        if ($clinicId === null) {
            throw new LogicException('A clinic context is required to list roles.');
        }

        return Role::query()
            ->where('clinic_id', $clinicId)
            ->with('permissions')
            ->orderBy('name')
            ->orderBy('id')
            ->get();
    }
}
