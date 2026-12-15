<?php

declare(strict_types=1);

namespace Modules\Access\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Modules\Access\Models\ClinicMember;
use Modules\Access\Support\ClinicContext;
use Modules\Clinics\Contracts\ClinicLookup;
use Tests\TestCase;

class BelongsToClinicTest extends TestCase
{
    use AccessTestSupport;
    use RefreshDatabase;

    public function test_clinic_owned_records_are_auto_filled_and_scoped_to_the_active_clinic(): void
    {
        $owner = $this->registerUser('owner@example.test');
        $firstClinicId = $this->createClinic($owner, 'First Clinic');
        $secondClinicId = $this->createClinic($owner, 'Second Clinic');
        $clinicLookup = app(ClinicLookup::class);
        $clinicContext = app(ClinicContext::class);

        $clinicContext->activate($clinicLookup->findById($firstClinicId));
        $member = new ClinicMember([
            'user_id' => 27,
            'status' => 'active',
            'joined_at' => now(),
        ]);
        $member->clinic_id = $secondClinicId;
        $member->save();

        $this->assertDatabaseHas('clinic_user', [
            'clinic_id' => $firstClinicId,
            'user_id' => 27,
        ]);
        $this->assertSame(1, ClinicMember::query()->count());

        $clinicContext->activate($clinicLookup->findById($secondClinicId));
        $this->assertSame(0, ClinicMember::query()->count());

        $clinicContext->clear();
        $this->assertSame(0, ClinicMember::query()->count());
    }

    public function test_clinic_owned_records_cannot_be_created_without_active_context(): void
    {
        $this->expectException(LogicException::class);

        ClinicMember::query()->create([
            'user_id' => 27,
            'status' => 'active',
        ]);
    }
}
