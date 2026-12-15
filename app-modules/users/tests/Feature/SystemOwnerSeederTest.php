<?php

declare(strict_types=1);

namespace Modules\Users\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use LogicException;
use Modules\Users\Database\Seeders\SystemOwnerSeeder;
use Modules\Users\Models\User;
use Tests\TestCase;

class SystemOwnerSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_and_reseeds_the_configured_system_owner(): void
    {
        $this->configureSystemOwner();

        $seeder = new SystemOwnerSeeder;
        $seeder->run();
        $owner = User::query()->where('is_system_owner', true)->firstOrFail();
        $ownerId = (int) $owner->getKey();

        $this->assertSame('System Owner', $owner->name);
        $this->assertSame('owner@example.test', $owner->email);
        $this->assertTrue($owner->is_active);
        $this->assertTrue($owner->is_system_owner);
        $this->assertTrue(Hash::check('SecureOwnerPassword1', $owner->password));
        $this->assertDatabaseCount('users', 1);

        config()->set('users.system_owner.password', 'UpdatedOwnerPassword1');
        $seeder->run();

        $this->assertSame(
            $ownerId,
            (int) User::query()->where('is_system_owner', true)->value('id'),
        );
        $this->assertTrue(Hash::check(
            'UpdatedOwnerPassword1',
            User::query()->where('is_system_owner', true)->value('password'),
        ));
        $this->assertDatabaseCount('users', 1);
    }

    public function test_it_does_not_promote_an_existing_non_owner_user(): void
    {
        $this->configureSystemOwner();
        $existingUser = User::factory()->create(['email' => 'owner@example.test']);

        try {
            (new SystemOwnerSeeder)->run();
            $this->fail('The seeder should reject an existing non-owner account.');
        } catch (LogicException $exception) {
            $this->assertSame(
                'SYSTEM_OWNER_EMAIL already belongs to a non-owner user.',
                $exception->getMessage(),
            );
        }

        $this->assertFalse($existingUser->fresh()->is_system_owner);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_it_requires_a_valid_owner_password_before_seeding(): void
    {
        $this->configureSystemOwner();
        config()->set('users.system_owner.password', '');

        try {
            (new SystemOwnerSeeder)->run();
            $this->fail('The seeder should reject an empty owner password.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('SYSTEM_OWNER_PASSWORD', $exception->getMessage());
        }

        $this->assertDatabaseCount('users', 0);
    }

    private function configureSystemOwner(): void
    {
        config()->set('users.system_owner', [
            'name' => 'System Owner',
            'email' => 'owner@example.test',
            'password' => 'SecureOwnerPassword1',
        ]);
    }
}
