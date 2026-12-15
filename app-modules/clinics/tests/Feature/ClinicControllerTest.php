<?php

declare(strict_types=1);

namespace Modules\Clinics\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Modules\Clinics\Contracts\ClinicLookup;
use Modules\Clinics\Events\ClinicCreated;
use Modules\Clinics\Models\Clinic;
use Tests\TestCase;

class ClinicControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_requests_are_rejected_for_all_clinic_routes(): void
    {
        $this->getJson('/api/clinics')->assertUnauthorized();
        $this->postJson('/api/clinics', ['name' => 'Clinic'])->assertUnauthorized();
        $this->getJson('/api/clinics/1')->assertUnauthorized();
        $this->putJson('/api/clinics/1', ['name' => 'Updated Clinic'])->assertUnauthorized();
    }

    public function test_authenticated_owner_creates_clinic_and_dispatches_event_with_owner_id(): void
    {
        $owner = $this->registerUser('owner@example.test');
        Event::fake([ClinicCreated::class]);

        $response = $this->withToken($owner['token'])->postJson('/api/clinics', [
            'name' => 'Northside Clinic',
            'settings' => ['timezone' => 'UTC'],
            'owner_id' => 99999,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Northside Clinic')
            ->assertJsonPath('data.settings.timezone', 'UTC');

        $clinic = Clinic::query()->where('name', 'Northside Clinic')->firstOrFail();
        $clinicId = (int) $clinic->getKey();

        $this->assertSame($owner['id'], $clinic->owner_id);
        $this->assertDatabaseHas('clinics', [
            'id' => $clinicId,
            'owner_id' => $owner['id'],
            'name' => 'Northside Clinic',
        ]);
        Event::assertDispatched(
            ClinicCreated::class,
            fn (ClinicCreated $event): bool => $event->clinicId === $clinicId
                && $event->ownerId === $owner['id'],
        );
    }

    public function test_clinic_creation_requires_a_name(): void
    {
        $owner = $this->registerUser('owner@example.test');

        $response = $this->withToken($owner['token'])->postJson('/api/clinics', []);

        $response->assertUnprocessable()->assertJsonValidationErrors(['name']);
        $this->assertDatabaseCount('clinics', 0);
    }

    public function test_clinic_settings_must_be_an_array(): void
    {
        $owner = $this->registerUser('owner@example.test');

        $response = $this->withToken($owner['token'])->postJson('/api/clinics', [
            'name' => 'Clinic',
            'settings' => 'not-an-object',
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors(['settings']);
        $this->assertDatabaseCount('clinics', 0);
    }

    public function test_owner_can_list_only_their_clinics(): void
    {
        $owner = $this->registerUser('owner@example.test');
        $otherOwner = $this->registerUser('other@example.test');

        $this->withToken($owner['token'])->postJson('/api/clinics', ['name' => 'Owner Clinic'])->assertCreated();
        Auth::forgetGuards();
        $this->withToken($otherOwner['token'])->postJson('/api/clinics', ['name' => 'Other Clinic'])->assertCreated();

        Auth::forgetGuards();
        $response = $this->withToken($owner['token'])->getJson('/api/clinics');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Owner Clinic');
    }

    public function test_owner_can_show_their_clinic_but_another_owner_gets_not_found(): void
    {
        $owner = $this->registerUser('owner@example.test');
        $otherOwner = $this->registerUser('other@example.test');
        $clinicResponse = $this->withToken($owner['token'])->postJson('/api/clinics', [
            'name' => 'Owner Clinic',
        ]);
        $clinicId = (int) $clinicResponse->json('data.id');

        $showResponse = $this->withToken($owner['token'])->getJson('/api/clinics/'.$clinicId);
        $showResponse->assertOk()->assertJsonPath('data.name', 'Owner Clinic');

        Auth::forgetGuards();
        $this->withToken($otherOwner['token'])
            ->getJson('/api/clinics/'.$clinicId)
            ->assertNotFound();
    }

    public function test_only_owner_can_update_clinic_and_cannot_change_ownership(): void
    {
        $owner = $this->registerUser('owner@example.test');
        $otherOwner = $this->registerUser('other@example.test');
        $clinicResponse = $this->withToken($owner['token'])->postJson('/api/clinics', [
            'name' => 'Original Clinic',
        ]);
        $clinicId = (int) $clinicResponse->json('data.id');

        Auth::forgetGuards();
        $this->withToken($otherOwner['token'])
            ->putJson('/api/clinics/'.$clinicId, ['name' => 'Unauthorized Name'])
            ->assertNotFound();
        $this->assertDatabaseHas('clinics', [
            'id' => $clinicId,
            'owner_id' => $owner['id'],
            'name' => 'Original Clinic',
        ]);

        Auth::forgetGuards();
        $response = $this->withToken($owner['token'])->putJson('/api/clinics/'.$clinicId, [
            'name' => 'Updated Clinic',
            'owner_id' => $otherOwner['id'],
        ]);

        $response->assertOk()->assertJsonPath('data.name', 'Updated Clinic');
        $this->assertDatabaseHas('clinics', [
            'id' => $clinicId,
            'owner_id' => $owner['id'],
            'name' => 'Updated Clinic',
        ]);
    }

    public function test_clinic_lookup_returns_a_summary_and_checks_owner(): void
    {
        $clinic = Clinic::factory()->create(['owner_id' => 42]);
        $lookup = $this->app->make(ClinicLookup::class);

        $clinicId = (int) $clinic->getKey();

        $clinicSummary = $lookup->findById($clinicId);

        $this->assertNotNull($clinicSummary);
        $this->assertSame($clinicId, $clinicSummary->id);
        $this->assertSame(42, $clinicSummary->ownerId);
        $this->assertTrue($lookup->isOwnedBy($clinicId, 42));
        $this->assertFalse($lookup->isOwnedBy($clinicId, 99));
    }

    /**
     * @return array{id: int, token: string}
     */
    private function registerUser(string $email): array
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Clinic User',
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
}
