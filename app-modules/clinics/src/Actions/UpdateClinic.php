<?php

declare(strict_types=1);

namespace Modules\Clinics\Actions;

use Modules\Clinics\Models\Clinic;

class UpdateClinic
{
    /**
     * @param  array{name?: string, settings?: array<string, mixed>|null}  $attributes
     */
    public function handle(int $clinicId, int $ownerId, array $attributes): Clinic
    {
        $clinic = Clinic::query()
            ->where('owner_id', $ownerId)
            ->findOrFail($clinicId);
        $clinic->fill($attributes)->save();

        return $clinic;
    }
}
