<?php

declare(strict_types=1);

namespace Modules\Access\Tests\Feature;

use Illuminate\Support\Facades\Auth;
use RuntimeException;

trait AccessTestSupport
{
    /**
     * @return array{id: int, token: string}
     */
    protected function registerUser(string $email): array
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Access User',
            'email' => $email,
            'password' => 'SecurePassword1',
            'password_confirmation' => 'SecurePassword1',
        ]);
        $response->assertCreated();

        return [
            'id' => (int) $response->json('data.id'),
            'token' => (string) $response->json('token'),
        ];
    }

    /**
     * @param  array{id: int, token: string}  $owner
     */
    protected function createClinic(array $owner, string $name): int
    {
        $this->authenticate($owner);
        $response = $this->postJson('/api/clinics', ['name' => $name]);
        $response->assertCreated();

        return (int) $response->json('data.id');
    }

    /**
     * @param  array{id: int, token: string}  $user
     */
    protected function authenticate(array $user): void
    {
        Auth::forgetGuards();
        $this->withToken($user['token']);
    }

    protected function syncPermissionCatalog(): void
    {
        $this->artisan('access:sync-permissions')->assertExitCode(0);
    }

    /**
     * @param  array{id: int, token: string}  $owner
     * @param  list<string>  $permissions
     */
    protected function createRole(array $owner, int $clinicId, string $name, array $permissions = []): int
    {
        $this->syncPermissionCatalog();
        $this->authenticate($owner);
        $response = $this->postJson("/api/clinics/{$clinicId}/roles", [
            'name' => $name,
            'permissions' => $permissions,
        ]);
        $response->assertCreated();

        return (int) $response->json('data.id');
    }

    /**
     * @param  array{id: int, token: string}  $owner
     */
    protected function roleId(array $owner, int $clinicId, string $name): int
    {
        $this->authenticate($owner);
        $response = $this->getJson("/api/clinics/{$clinicId}/roles")->assertOk();
        $role = collect($response->json('data'))->firstWhere('name', $name);

        if (! is_array($role)) {
            throw new RuntimeException("Role [{$name}] was not found in clinic [{$clinicId}].");
        }

        return (int) $role['id'];
    }

    /**
     * @param  array{id: int, token: string}  $owner
     * @param  array{id: int, token: string}  $member
     */
    protected function attachMember(array $owner, int $clinicId, array $member): void
    {
        $this->authenticate($owner);
        $this->postJson("/api/clinics/{$clinicId}/staff", [
            'user_id' => $member['id'],
        ])->assertCreated();
    }

    /**
     * @param  array{id: int, token: string}  $owner
     */
    protected function updateRolePermissions(
        array $owner,
        int $clinicId,
        int $roleId,
        array $permissions,
    ): void {
        $this->authenticate($owner);
        $this->putJson("/api/clinics/{$clinicId}/roles/{$roleId}", [
            'permissions' => $permissions,
        ])->assertOk();
    }

    /**
     * @param  array{id: int, token: string}  $owner
     */
    protected function assignRole(array $owner, int $clinicId, int $userId, int $roleId): void
    {
        $this->authenticate($owner);
        $this->postJson("/api/clinics/{$clinicId}/staff/{$userId}/roles/{$roleId}")
            ->assertOk();
    }
}
