<?php

declare(strict_types=1);

namespace Modules\Users\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Modules\Users\Models\User;
use Tests\TestCase;

class UserProfileControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_can_be_updated_by_its_authenticated_user(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->patchJson('/api/me', [
            'name' => 'Updated Doctor',
            'email' => 'updated@example.test',
            'phone' => '+15557654321',
            'is_active' => false,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Updated Doctor')
            ->assertJsonPath('data.email', 'updated@example.test');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Doctor',
            'email' => 'updated@example.test',
            'phone' => '+15557654321',
            'is_active' => true,
        ]);
    }

    public function test_password_can_be_changed_with_the_correct_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldPassword1'),
        ]);
        Sanctum::actingAs($user);

        $response = $this->putJson('/api/me/password', [
            'current_password' => 'OldPassword1',
            'password' => 'NewPassword2',
            'password_confirmation' => 'NewPassword2',
        ]);

        $response->assertOk()->assertJsonMissingPath('data.password');
        $this->assertTrue(Hash::check('NewPassword2', $user->fresh()->password));
    }

    public function test_password_cannot_be_changed_with_an_incorrect_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldPassword1'),
        ]);
        Sanctum::actingAs($user);

        $response = $this->putJson('/api/me/password', [
            'current_password' => 'WrongPassword1',
            'password' => 'NewPassword2',
            'password_confirmation' => 'NewPassword2',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password']);
        $this->assertTrue(Hash::check('OldPassword1', $user->fresh()->password));
    }

    public function test_deactivation_disables_the_user_and_revokes_all_tokens(): void
    {
        $user = User::factory()->create();
        $accessToken = $user->createToken('test');

        $response = $this->withToken($accessToken->plainTextToken)->deleteJson('/api/me');

        $response->assertOk()->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'is_active' => false,
            'deleted_at' => null,
        ]);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
        ]);

        Auth::forgetGuards();
        $this->withToken($accessToken->plainTextToken)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_profile_requires_authentication(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
    }
}
