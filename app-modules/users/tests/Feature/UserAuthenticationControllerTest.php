<?php

declare(strict_types=1);

namespace Modules\Users\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Modules\Users\Models\User;
use Tests\TestCase;

class UserAuthenticationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_a_user_and_returns_a_token_without_exposing_password(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Clinic Owner',
            'email' => 'owner@example.test',
            'phone' => '+15551234567',
            'password' => 'SecurePassword1',
            'password_confirmation' => 'SecurePassword1',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.email', 'owner@example.test')
            ->assertJsonPath('data.phone', '+15551234567')
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonMissingPath('data.password');

        $user = User::query()->where('email', 'owner@example.test')->firstOrFail();

        $this->assertTrue(Hash::check('SecurePassword1', $user->password));
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'api',
        ]);
    }

    public function test_login_returns_a_token_and_updates_last_login_time(): void
    {
        $user = User::factory()->create([
            'email' => 'doctor@example.test',
            'password' => Hash::make('SecurePassword1'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'doctor@example.test',
            'password' => 'SecurePassword1',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonMissingPath('data.password');

        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        User::factory()->inactive()->create([
            'email' => 'inactive@example.test',
            'password' => Hash::make('SecurePassword1'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'inactive@example.test',
            'password' => 'SecurePassword1',
        ]);

        $response->assertUnauthorized();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_rejects_an_incorrect_password(): void
    {
        User::factory()->create([
            'email' => 'doctor@example.test',
            'password' => Hash::make('SecurePassword1'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'doctor@example.test',
            'password' => 'WrongPassword1',
        ]);

        $response->assertUnauthorized();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = User::factory()->create();
        $accessToken = $user->createToken('test');

        $response = $this->withToken($accessToken->plainTextToken)->postJson('/api/logout');

        $response->assertOk()->assertJsonPath('message', 'Logged out.');
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $accessToken->accessToken->id,
        ]);
    }
}
