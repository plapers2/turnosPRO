<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) use ($user) {
            $this->get('/reset-password/'.$notification->token.'?email='.urlencode($user->email))
                ->assertOk()
                ->assertViewIs('auth.reset-password');

            return true;
        });
    }

    public function test_an_invalid_reset_link_shows_the_invalid_link_page(): void
    {
        $user = User::factory()->create();

        $this->get('/reset-password/token-inventado?email='.urlencode($user->email))
            ->assertOk()
            ->assertViewIs('auth.reset-link-invalid');
    }

    public function test_an_expired_reset_link_shows_the_invalid_link_page(): void
    {
        $user = User::factory()->create();

        DB::table('password_reset_tokens')->insert([
            'email'      => $user->email,
            'token'      => Hash::make('token-vencido'),
            'created_at' => now()->subMinutes(config('auth.passwords.users.expire', 60) + 5),
        ]);

        $this->get('/reset-password/token-vencido?email='.urlencode($user->email))
            ->assertOk()
            ->assertViewIs('auth.reset-link-invalid');
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'NuevaClave123!',
                'password_confirmation' => 'NuevaClave123!',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            return true;
        });

        $this->assertTrue(Hash::check('NuevaClave123!', $user->refresh()->password));
    }
}
