<?php

declare(strict_types=1);

namespace Modules\Access\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use LogicException;
use Modules\Access\Models\Scopes\ClinicScope;
use Modules\Access\Support\ClinicContext;

trait BelongsToClinic
{
    protected static function bootBelongsToClinic(): void
    {
        static::addGlobalScope(new ClinicScope);

        static::creating(function (Model $model): void {
            $clinicId = app(ClinicContext::class)->clinicId();

            if ($clinicId === null) {
                throw new LogicException('A clinic context is required to create clinic-owned records.');
            }

            $model->setAttribute('clinic_id', $clinicId);
        });
    }
}
