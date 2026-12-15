<?php

declare(strict_types=1);

namespace Modules\Clinics\Contracts;

final class ClinicSummary
{
    public function __construct(
        public readonly int $id,
        public readonly int $ownerId,
        public readonly string $name,
    ) {}
}
