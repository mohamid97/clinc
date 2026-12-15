<?php

declare(strict_types=1);

namespace Modules\Clinics\Actions;

use Illuminate\Database\Eloquent\Collection;
use Modules\Clinics\Models\Clinic;

class ListClinics
{
    /**
     * @return Collection<int, Clinic>
     */
    public function handle(int $ownerId): Collection
    {
        return Clinic::query()
            ->where('owner_id', $ownerId)
            ->orderByDesc('id')
            ->get();
    }
}
