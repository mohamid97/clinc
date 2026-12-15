<?php

declare(strict_types=1);

namespace Modules\Access\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleControllerTest extends TestCase
{
    use AccessTestSupport;
    use RefreshDatabase;

    public function test_member_without_permission_gets_forbidden_until_granted_permission(): void
    {
        $this->syncPermissionCatalog();
        $owner = $this->registerUser('owner@example.test');
        $member = $this->registerUser('member@example.test');
        $clinicId = $this->createClinic($owner, 'Clinic');
        $this->attachMember($owner, $clinicId, $member);

        $this->authenticate($member);
        $this->getJson("/api/clinics/{$clinicId}/roles")->assertForbidden();

        $roleId = $this->createRole($owner, $clinicId, 'Role Reader', ['roles.view']);
        $managerRoleId = $this->createRole($owner, $clinicId, 'Role Manager', ['roles.manage']);
        $this->assignRole($owner, $clinicId, $member['id'], $roleId);
        $this->assignRole($owner, $clinicId, $member['id'], $managerRoleId);

        $this->authenticate($member);
        $this->getJson("/api/clinics/{$clinicId}/roles")->assertOk();
        $this->postJson("/api/clinics/{$clinicId}/roles", [
            'name' => 'Member Created Role',
        ])->assertCreated();
    }

    public function test_role_permissions_are_clinic_specific_and_update_on_the_next_request(): void
    {
        $this->syncPermissionCatalog();
        $owner = $this->registerUser('owner@example.test');
        $member = $this->registerUser('member@example.test');
        $firstClinicId = $this->createClinic($owner, 'First Clinic');
        $secondClinicId = $this->createClinic($owner, 'Second Clinic');
        $this->attachMember($owner, $firstClinicId, $member);
        $this->attachMember($owner, $secondClinicId, $member);

        $firstRoleId = $this->roleId($owner, $firstClinicId, 'Secretary');
        $secondRoleId = $this->roleId($owner, $secondClinicId, 'Nurse');
        $this->updateRolePermissions($owner, $firstClinicId, $firstRoleId, ['staff.view']);
        $this->updateRolePermissions($owner, $secondClinicId, $secondRoleId, ['roles.view']);
        $this->assignRole($owner, $firstClinicId, $member['id'], $firstRoleId);
        $this->assignRole($owner, $secondClinicId, $member['id'], $secondRoleId);

        $this->authenticate($member);
        $this->getJson("/api/clinics/{$firstClinicId}/staff")->assertOk();
        $this->getJson("/api/clinics/{$secondClinicId}/staff")->assertForbidden();
        $this->getJson("/api/clinics/{$secondClinicId}/roles")->assertOk();

        $this->updateRolePermissions($owner, $firstClinicId, $firstRoleId, ['roles.view']);

        $this->authenticate($member);
        $this->getJson("/api/clinics/{$firstClinicId}/staff")->assertForbidden();
        $this->authenticate($member);
        $this->getJson("/api/clinics/{$firstClinicId}/roles")->assertOk();
    }

    public function test_role_permission_input_rejects_unknown_permissions_and_duplicate_role_names(): void
    {
        $owner = $this->registerUser('owner@example.test');
        $clinicId = $this->createClinic($owner, 'Clinic');

        $this->authenticate($owner);
        $this->postJson("/api/clinics/{$clinicId}/roles", [
            'name' => 'Invalid Role',
            'permissions' => ['users.delete'],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['permissions.0']);

        $this->authenticate($owner);
        $this->postJson("/api/clinics/{$clinicId}/roles", [
            'name' => 'Secretary',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }
}
