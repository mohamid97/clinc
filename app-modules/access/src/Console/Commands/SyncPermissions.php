<?php

declare(strict_types=1);

namespace Modules\Access\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Modules\Access\Services\PermissionCatalog;

#[Signature('access:sync-permissions')]
#[Description('Synchronize the application permission catalog.')]
class SyncPermissions extends Command
{
    public function handle(PermissionCatalog $catalog): int
    {
        $created = $catalog->sync();

        $this->info("Permission catalog synchronized; {$created} permission(s) created.");

        return self::SUCCESS;
    }
}
