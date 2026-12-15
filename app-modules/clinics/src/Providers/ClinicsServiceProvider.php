<?php

declare(strict_types=1);

namespace Modules\Clinics\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Clinics\Contracts\ClinicLookup;
use Modules\Clinics\Services\EloquentClinicLookup;

class ClinicsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ClinicLookup::class, EloquentClinicLookup::class);
    }
}
