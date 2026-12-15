<?php

declare(strict_types=1);

namespace Modules\Clinics\Events;

use Illuminate\Foundation\Events\Dispatchable;

class ClinicCreated
{
    use Dispatchable;

    public function __construct(
        public readonly int $clinicId,
        public readonly int $ownerId,
    ) {}
}
