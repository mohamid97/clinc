<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Clinics\Models\Clinic;
use Modules\Users\Models\User;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ClinicDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seed_creates_two_clinics_and_assigns_staff_per_clinic_idempotently(): void
    {
        config()->set('users.system_owner', [
            'name' => 'Demo Clinic Owner',
            'email' => 'owner@clinic-demo.test',
            'password' => 'DemoOwnerPassword1',
        ]);

        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('is_system_owner', true)->firstOrFail();
        $secretary = User::query()->where('email', 'secretary@clinic-demo.test')->firstOrFail();
        $doctor = User::query()->where('email', 'doctor@clinic-demo.test')->firstOrFail();
        $clinics = Clinic::query()
            ->where('owner_id', $owner->getKey())
            ->orderBy('name')
            ->get()
            ->keyBy('name');

        $this->assertCount(2, $clinics);

        $firstClinic = $clinics->get('Northside Family Clinic');
        $secondClinic = $clinics->get('Westside Dental Clinic');

        $this->assertNotNull($firstClinic);
        $this->assertNotNull($secondClinic);

        $secretaryRole = Role::query()
            ->where('clinic_id', $firstClinic->getKey())
            ->where('name', 'Secretary')
            ->firstOrFail();
        $doctorRole = Role::query()
            ->where('clinic_id', $firstClinic->getKey())
            ->where('name', 'Doctor')
            ->firstOrFail();
        $secondSecretaryRole = Role::query()
            ->where('clinic_id', $secondClinic->getKey())
            ->where('name', 'Secretary')
            ->firstOrFail();

        $this->assertDatabaseMissing('clinic_user', [
            'clinic_id' => $firstClinic->getKey(),
            'user_id' => $owner->getKey(),
        ]);
        $this->assertTrue($owner->is_system_owner);
        $this->assertDatabaseHas('model_has_roles', [
            'clinic_id' => $firstClinic->getKey(),
            'role_id' => $secretaryRole->getKey(),
            'model_id' => $secretary->getKey(),
            'model_type' => User::class,
        ]);
        $this->assertDatabaseHas('model_has_roles', [
            'clinic_id' => $secondClinic->getKey(),
            'role_id' => $secondSecretaryRole->getKey(),
            'model_id' => $secretary->getKey(),
            'model_type' => User::class,
        ]);
        $this->assertDatabaseHas('model_has_roles', [
            'clinic_id' => $firstClinic->getKey(),
            'role_id' => $doctorRole->getKey(),
            'model_id' => $doctor->getKey(),
            'model_type' => User::class,
        ]);
        $this->assertSame(0, DB::table('model_has_roles')
            ->where('clinic_id', $secondClinic->getKey())
            ->where('model_id', $doctor->getKey())
            ->count());

        $secretary->is_active = false;
        $secretary->save();

        $this->seed(DatabaseSeeder::class);

        $this->assertTrue($secretary->fresh()->is_active);
        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('clinics', 2);
        $this->assertDatabaseCount('clinic_user', 3);
        $this->assertDatabaseCount('model_has_roles', 3);
    }
}
