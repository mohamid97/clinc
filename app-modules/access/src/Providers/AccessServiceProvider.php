<?php

declare(strict_types=1);

namespace Modules\Access\Providers;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Access\Console\Commands\SyncPermissions;
use Modules\Access\Listeners\CreateDefaultRoles;
use Modules\Access\Services\PermissionCatalog;
use Modules\Access\Support\ClinicContext;
use Modules\Clinics\Events\ClinicCreated;

class AccessServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(ClinicContext::class);
        $this->app->singleton(PermissionCatalog::class);
    }

    public function boot(): void
    {
        Event::listen(ClinicCreated::class, CreateDefaultRoles::class);

        Gate::before(function (Authenticatable $user, string $ability): ?bool {
            if (! in_array($ability, app(PermissionCatalog::class)->names(), true)) {
                return null;
            }

            return app(ClinicContext::class)->isOwnedBy((int) $user->getAuthIdentifier())
                ? true
                : null;
        });

        if ($this->app->runningInConsole()) {
            $this->commands([SyncPermissions::class]);
        }
    }
}
