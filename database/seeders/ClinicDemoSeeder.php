<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\Access\Actions\AssignRole;
use Modules\Access\Actions\AttachMember;
use Modules\Access\Support\ClinicContext;
use Modules\Clinics\Actions\CreateClinic;
use Modules\Clinics\Contracts\ClinicSummary;
use Modules\Clinics\Events\ClinicCreated;
use Modules\Clinics\Models\Clinic;
use Modules\Users\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ClinicDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('Clinic demo data is only seeded in local and testing environments.');

            return;
        }

        $owner = User::query()->where('is_system_owner', true)->firstOrFail();
        $secretary = $this->findOrCreateUser('Demo Secretary', 'secretary@clinic-demo.test');
        $doctor = $this->findOrCreateUser('Demo Doctor', 'doctor@clinic-demo.test');
        $firstClinic = $this->findOrCreateClinic($owner, 'Northside Family Clinic');
        $secondClinic = $this->findOrCreateClinic($owner, 'Westside Dental Clinic');

        $this->attachWithRole($secretary, $firstClinic, 'Secretary');
        $this->attachWithRole($secretary, $secondClinic, 'Secretary');
        $this->attachWithRole($doctor, $firstClinic, 'Doctor');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function findOrCreateUser(string $name, string $email): User
    {
        $user = User::withTrashed()->where('email', $email)->first();

        if ($user !== null) {
            if ($user->trashed()) {
                $user->restore();
            }

            if (! $user->is_active) {
                $user->is_active = true;
                $user->save();
            }

            return $user;
        }

        return User::factory()->create([
            'name' => $name,
            'email' => $email,
            'password' => Str::random(48),
        ]);
    }

    private function findOrCreateClinic(User $owner, string $name): Clinic
    {
        $ownerId = (int) $owner->getKey();
        $clinic = Clinic::query()
            ->where('owner_id', $ownerId)
            ->where('name', $name)
            ->first();

        if ($clinic !== null) {
            ClinicCreated::dispatch((int) $clinic->getKey(), $ownerId);

            return $clinic;
        }

        return app(CreateClinic::class)->handle($ownerId, $name, null);
    }

    private function attachWithRole(User $member, Clinic $clinic, string $roleName): void
    {
        $clinicId = (int) $clinic->getKey();
        $clinicContext = app(ClinicContext::class);
        $previousClinic = $clinicContext->current();
        $previousTeamId = getPermissionsTeamId();

        try {
            setPermissionsTeamId($clinicId);
            $clinicContext->activate(new ClinicSummary(
                id: $clinicId,
                ownerId: (int) $clinic->owner_id,
                name: (string) $clinic->name,
            ));

            app(AttachMember::class)->handle((int) $member->getKey());

            $role = Role::query()
                ->where('clinic_id', $clinicId)
                ->where('name', $roleName)
                ->where('guard_name', config('access.guard_name'))
                ->firstOrFail();

            app(AssignRole::class)->handle((int) $member->getKey(), (int) $role->getKey());
        } finally {
            setPermissionsTeamId($previousTeamId);

            if ($previousClinic === null) {
                $clinicContext->clear();
            } else {
                $clinicContext->activate($previousClinic);
            }
        }
    }
}
