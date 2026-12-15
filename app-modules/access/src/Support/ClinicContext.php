<?php

declare(strict_types=1);

namespace Modules\Access\Support;

use Modules\Clinics\Contracts\ClinicSummary;

final class ClinicContext
{
    private ?ClinicSummary $clinic = null;

    public function activate(ClinicSummary $clinic): void
    {
        $this->clinic = $clinic;
    }

    public function current(): ?ClinicSummary
    {
        return $this->clinic;
    }

    public function clinicId(): ?int
    {
        return $this->clinic?->id;
    }

    public function isOwnedBy(int $userId): bool
    {
        return $this->clinic?->ownerId === $userId;
    }

    public function clear(): void
    {
        $this->clinic = null;
    }
}
