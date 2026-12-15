<?php

declare(strict_types=1);

namespace Modules\Access\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PermissionCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_permission_sync_registers_module_permissions_idempotently(): void
    {
        $this->artisan('access:sync-permissions')->assertExitCode(0);
        $firstSyncCount = DB::table('permissions')->count();
        $this->artisan('access:sync-permissions')->assertExitCode(0);

        $this->assertSame($firstSyncCount, DB::table('permissions')->count());
        $this->assertDatabaseHas('permissions', [
            'name' => 'staff.view',
            'guard_name' => 'web',
        ]);
        $this->assertDatabaseHas('permissions', [
            'name' => 'users.manage',
            'guard_name' => 'web',
        ]);
    }
}
