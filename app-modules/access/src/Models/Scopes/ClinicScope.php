<?php

declare(strict_types=1);

namespace Modules\Access\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Modules\Access\Support\ClinicContext;

final class ClinicScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $clinicId = app(ClinicContext::class)->clinicId();

        if ($clinicId === null) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($model->qualifyColumn('clinic_id'), $clinicId);
    }
}
