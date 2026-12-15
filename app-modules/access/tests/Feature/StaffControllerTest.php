<?php

declare(strict_types=1);

namespace Modules\Access\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StaffControllerTest extends TestCase
{
    use AccessTestSupport;
    use RefreshDatabase;

    public function test_unauthenticated_requests_are_rejected_for_access_routes(): void
    {
        $this->getJson('/api/clinics/1/staff')->assertUnauthorized();
        $this->postJson('/api/clinics/1/staff', ['user_id' => 1])->assertUnauthorized();
        $this->patchJson('/api/clinics/1/staff/1/suspend')->assertUnauthorized();
        $this->deleteJson('/api/clinics/1/staff/1')->assertUnauthorized();
        $this->postJson('/api/clinics/1/staff/1/roles/1')->assertUnauthorized();
        $this->deleteJson('/api/clinics/1/staff/1/roles/1')->assertUnauthorized();
        $this->getJson('/api/clinics/1/roles')->assertUnauthorized();
        $this->postJson('/api/clinics/1/roles', ['name' => 'Role'])->assertUnauthorized();
        $this->putJson('/api/clinics/1/roles/1', ['permissions' => []])->assertUnauthorized();
    }

    public function test_owner_can_attach_an_active_user_to_a_clinic(): void
    {
        $owner = $this->registerUser('owner@example.test');
        $member = $this->registerUser('member@example.test');
        $clinicId = $this->createClinic($owner, 'Clinic');

        $this->authenticate($owner);
        $response = $this->postJson("/api/clinics/{$clinicId}/staff", [
            'user_id' => $member['id'],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user_id', $member['id'])
            ->assertJsonPath('data.status', 'active');

        $this->assertDatabaseHas('clinic_user', [
            'clinic_id' => $clinicId,
            'user_id' => $member['id'],
            'status' => 'active',
        ]);
        $this->assertNotNull(DB::table('clinic_user')
            ->where('clinic_id', $clinicId)
            ->where('user_id', $member['id'])
            ->value('joined_at'));
    }

    public function test_member_with_staff_manage_permission_can_attach_another_user(): void
    {
        $this->syncPermissionCatalog();
        $owner = $this->registerUser('owner@example.test');
        $manager = $this->registerUser('manager@example.test');
        $newMember = $this->registerUser('new-member@example.test');
        $clinicId = $this->createClinic($owner, 'Clinic');
        $this->attachMember($owner, $clinicId, $manager);

        $this->authenticate($manager);
        $this->postJson("/api/clinics/{$clinicId}/staff", [
            'user_id' => $newMember['id'],
        ])->assertForbidden();

        $roleId = $this->createRole($owner, $clinicId, 'Staff Manager', ['staff.manage']);
        $this->assignRole($owner, $clinicId, $manager['id'], $roleId);

        $this->authenticate($manager);
        $this->postJson("/api/clinics/{$clinicId}/staff", [
            'user_id' => $newMember['id'],
        ])->assertCreated()
            ->assertJsonPath('data.user_id', $newMember['id']);

        $this->assertDatabaseHas('clinic_user', [
            'clinic_id' => $clinicId,
            'user_id' => $newMember['id'],
            'status' => 'active',
        ]);
    }

    public function test_owner_can_remove_a_role_from_an_active_member(): void
    {
        $this->syncPermissionCatalog();
        $owner = $this->registerUser('owner@example.test');
        $member = $this->registerUser('member@example.test');
        $clinicId = $this->createClinic($owner, 'Clinic');
        $this->attachMember($owner, $clinicId, $member);
        $roleId = $this->createRole($owner, $clinicId, 'Staff Reader', ['staff.view']);
        $this->assignRole($owner, $clinicId, $member['id'], $roleId);

        $this->authenticate($owner);
        $this->deleteJson("/api/clinics/{$clinicId}/staff/{$member['id']}/roles/{$roleId}")
            ->assertOk()
            ->assertJsonPath('data.roles', []);

        $this->assertDatabaseMissing('model_has_roles', [
            'clinic_id' => $clinicId,
            'role_id' => $roleId,
            'model_id' => $member['id'],
        ]);
    }

    public function test_suspending_or_detaching_a_member_revokes_access_immediately(): void
    {
        $this->syncPermissionCatalog();
        $owner = $this->registerUser('owner@example.test');
        $member = $this->registerUser('member@example.test');
        $clinicId = $this->createClinic($owner, 'Clinic');
        $this->attachMember($owner, $clinicId, $member);
        $roleId = $this->createRole($owner, $clinicId, 'Staff Reader', ['staff.view']);
        $this->assignRole($owner, $clinicId, $member['id'], $roleId);

        $this->authenticate($member);
        $this->getJson("/api/clinics/{$clinicId}/staff")->assertOk();

        $this->authenticate($owner);
        $this->patchJson("/api/clinics/{$clinicId}/staff/{$member['id']}/suspend")
            ->assertOk()
            ->assertJsonPath('data.status', 'suspended');

        $this->authenticate($member);
        $this->getJson("/api/clinics/{$clinicId}/staff")->assertNotFound();

        $this->attachMember($owner, $clinicId, $member);
        $this->assignRole($owner, $clinicId, $member['id'], $roleId);
        $this->authenticate($member);
        $this->getJson("/api/clinics/{$clinicId}/staff")->assertOk();

        $this->authenticate($owner);
        $this->deleteJson("/api/clinics/{$clinicId}/staff/{$member['id']}")
            ->assertNoContent();

        $this->authenticate($member);
        $this->getJson("/api/clinics/{$clinicId}/staff")->assertNotFound();
        $this->assertDatabaseMissing('clinic_user', [
            'clinic_id' => $clinicId,
            'user_id' => $member['id'],
        ]);
        $this->assertSame(0, DB::table('model_has_roles')
            ->where('clinic_id', $clinicId)
            ->where('model_id', $member['id'])
            ->count());
    }
}
