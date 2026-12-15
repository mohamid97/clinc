<?php

declare(strict_types=1);

namespace Modules\Clinics\Actions;

use Modules\Clinics\Models\Clinic;

class ShowClinic
{
    public function handle(int $clinicId, int $ownerId): Clinic
    {
        return Clinic::query()
            ->where('owner_id', $ownerId)
            ->findOrFail($clinicId);
    }
}
