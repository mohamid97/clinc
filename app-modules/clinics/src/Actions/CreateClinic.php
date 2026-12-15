<?php

declare(strict_types=1);

namespace Modules\Clinics\Actions;

use Modules\Clinics\Events\ClinicCreated;
use Modules\Clinics\Models\Clinic;

class CreateClinic
{
    /**
     * @param  array<string, mixed>|null  $settings
     */
    public function handle(int $ownerId, string $name, ?array $settings): Clinic
    {
        $clinic = new Clinic([
            'name' => $name,
            'settings' => $settings,
        ]);
        $clinic->owner_id = $ownerId;
        $clinic->save();

        ClinicCreated::dispatch((int) $clinic->getKey(), $ownerId);

        return $clinic;
    }
}
