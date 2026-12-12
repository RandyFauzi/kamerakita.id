<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/forgot-password', ['email' => $user->email]);

        $response->assertSessionHas('recovery_submitted', true);
        $this->assertDatabaseHas('password_recovery_requests', [
            'user_id' => $user->id,
            'identifier' => strtolower($user->email),
            'status' => 'pending',
        ]);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        $user = User::factory()->create();
        $token = \Illuminate\Support\Facades\Password::createToken($user);

        $response = $this->get('/reset-password/'.$token);

        $response->assertStatus(200);
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        $user = User::factory()->create();
        $plainToken = \Illuminate\Support\Str::random(64);
        $recoveryRequest = \App\Models\PasswordRecoveryRequest::create([
            'user_id' => $user->id,
            'identifier' => strtolower($user->email),
            'status' => 'approved',
            'expires_at' => now()->addHours(24),
        ]);
        \App\Models\PasswordRecoveryToken::create([
            'recovery_request_id' => $recoveryRequest->id,
            'user_id' => $user->id,
            'token_hash' => \Illuminate\Support\Facades\Hash::make($plainToken),
            'expires_at' => now()->addHours(2),
        ]);

        $response = $this->post('/reset-password', [
            'token' => $plainToken,
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));
    }
}
