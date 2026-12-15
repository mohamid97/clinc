<?php

declare(strict_types=1);

namespace Modules\Clinics\Services;

use Modules\Clinics\Contracts\ClinicLookup;
use Modules\Clinics\Contracts\ClinicSummary;
use Modules\Clinics\Models\Clinic;

class EloquentClinicLookup implements ClinicLookup
{
    /**
     * This unscoped lookup is used only to establish clinic access context.
     */
    public function findById(int $clinicId): ?ClinicSummary
    {
        $clinic = Clinic::query()->find($clinicId);

        if ($clinic === null) {
            return null;
        }

        return new ClinicSummary(
            id: (int) $clinic->getKey(),
            ownerId: (int) $clinic->owner_id,
            name: (string) $clinic->name,
        );
    }

    public function isOwnedBy(int $clinicId, int $ownerId): bool
    {
        return Clinic::query()
            ->where('owner_id', $ownerId)
            ->whereKey($clinicId)
            ->exists();
    }
}
