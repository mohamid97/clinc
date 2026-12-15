<?php

declare(strict_types=1);

namespace Modules\Users\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Users\Contracts\UserLookup;
use Modules\Users\Services\EloquentUserLookup;

class UsersServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(UserLookup::class, EloquentUserLookup::class);
    }

    public function boot(): void {}
}
