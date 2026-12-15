<?php

declare(strict_types=1);

namespace Modules\Clinics\Contracts;

interface ClinicLookup
{
    public function findById(int $clinicId): ?ClinicSummary;

    public function isOwnedBy(int $clinicId, int $ownerId): bool;
}
