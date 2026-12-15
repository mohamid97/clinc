<?php

declare(strict_types=1);

namespace Modules\Access\Listeners;

use Modules\Access\Actions\CreateClinicDefaultRoles;
use Modules\Clinics\Events\ClinicCreated;

class CreateDefaultRoles
{
    public function __construct(private CreateClinicDefaultRoles $createClinicDefaultRoles) {}

    public function handle(ClinicCreated $event): void
    {
        $this->createClinicDefaultRoles->handle($event->clinicId);
    }
}
