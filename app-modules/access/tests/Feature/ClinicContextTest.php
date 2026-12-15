<?php

declare(strict_types=1);

namespace Modules\Access\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Access\Support\ClinicContext;
use Tests\TestCase;

class ClinicContextTest extends TestCase
{
    use AccessTestSupport;
    use RefreshDatabase;

    public function test_owner_passes_access_checks_without_a_membership_or_role(): void
    {
        $owner = $this->registerUser('owner@example.test');
        $clinicId = $this->createClinic($owner, 'Owner Clinic');

        $this->authenticate($owner);
        $this->getJson("/api/clinics/{$clinicId}/staff")->assertOk()->assertJsonCount(0, 'data');
        $response = $this->getJson("/api/clinics/{$clinicId}/roles")->assertOk();

        $roles = $response->json('data');
        $this->assertCount(4, $roles);
        foreach ($roles as $role) {
            $this->assertSame([], $role['permissions']);
        }

        $this->assertDatabaseMissing('clinic_user', [
            'clinic_id' => $clinicId,
            'user_id' => $owner['id'],
        ]);
        $this->assertDatabaseCount('model_has_roles', 0);
    }

    public function test_non_member_gets_not_found_for_another_users_clinic(): void
    {
        $owner = $this->registerUser('owner@example.test');
        $outsider = $this->registerUser('outsider@example.test');
        $memberClinicId = $this->createClinic($owner, 'Member Clinic');
        $privateClinicId = $this->createClinic($owner, 'Private Clinic');
        $this->attachMember($owner, $memberClinicId, $outsider);
        $secretaryRoleId = $this->roleId($owner, $memberClinicId, 'Secretary');
        $this->assignRole($owner, $memberClinicId, $outsider['id'], $secretaryRoleId);

        $this->authenticate($outsider);
        $this->getJson("/api/clinics/{$privateClinicId}/roles")->assertNotFound();

        $this->authenticate($outsider);
        $this->withHeader('X-Clinic-Id', (string) $privateClinicId)
            ->getJson('/api/staff')
            ->assertNotFound();
    }

    public function test_clinic_context_resolves_route_or_header_and_restores_team_state(): void
    {
        $owner = $this->registerUser('owner@example.test');
        $firstClinicId = $this->createClinic($owner, 'First Clinic');
        $secondClinicId = $this->createClinic($owner, 'Second Clinic');
        $this->createRole($owner, $firstClinicId, 'First Clinic Custom Role');

        setPermissionsTeamId(999);

        $this->authenticate($owner);
        $this->withHeader('X-Clinic-Id', (string) $firstClinicId)
            ->getJson('/api/roles')
            ->assertOk()
            ->assertJsonCount(5, 'data');

        $this->assertSame(999, getPermissionsTeamId());
        $this->assertNull(app(ClinicContext::class)->current());

        $this->authenticate($owner);
        $this->withHeader('X-Clinic-Id', (string) $firstClinicId)
            ->getJson("/api/clinics/{$secondClinicId}/roles")
            ->assertBadRequest();

        $this->authenticate($owner);
        $this->withoutHeader('X-Clinic-Id')
            ->getJson("/api/clinics/{$secondClinicId}/roles")
            ->assertOk()
            ->assertJsonCount(4, 'data');

        setPermissionsTeamId(null);
    }
}
