<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Tests\DatabaseTestCase;

class PasswordResetTest extends DatabaseTestCase
{
    public function test_email_link_resets_password_once_and_revokes_sessions_and_tokens(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'password-reset@example.test']);
        $user->createToken('existing-device');
        DB::table('sessions')->insert([
            'id' => Str::random(40),
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Password reset test',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        $this->postJson('/forgot-password', ['email' => $user->email])
            ->assertOk()
            ->assertJsonPath('message', 'If this account exists, a password reset link has been sent.');

        $token = null;
        $resetUrl = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });
        $this->assertNotEmpty($token);
        $resetUrl = Notification::sent($user, ResetPassword::class)->first()->toMail($user)->actionUrl;
        $this->assertSame('/reset-password/'.$token, parse_url($resetUrl, PHP_URL_PATH));
        parse_str(parse_url($resetUrl, PHP_URL_QUERY) ?? '', $resetQuery);
        $this->assertSame($user->email, $resetQuery['email'] ?? null);
        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk();

        $newPassword = 'New-secure-password-2026';
        $this->postJson('/reset-password', [
            'email' => $user->email,
            'token' => $token,
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ])->assertOk()->assertJsonPath('redirect', '/login');

        $this->assertTrue(Hash::check($newPassword, $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $this->postJson('/reset-password', [
            'email' => $user->email,
            'token' => $token,
            'password' => 'Another-secure-password-2026',
            'password_confirmation' => 'Another-secure-password-2026',
        ])->assertUnprocessable();
        $this->assertTrue(Hash::check($newPassword, $user->fresh()->password));
    }

    public function test_unknown_email_receives_same_success_response_without_notification(): void
    {
        Notification::fake();

        $this->postJson('/forgot-password', ['email' => 'unknown@example.test'])
            ->assertOk()
            ->assertJsonPath('message', 'If this account exists, a password reset link has been sent.');

        Notification::assertNothingSent();
    }

    public function test_expired_reset_link_cannot_change_the_password(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'expired-reset@example.test']);

        $this->postJson('/forgot-password', ['email' => $user->email])->assertOk();
        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });

        Carbon::setTestNow(now()->addMinutes(config('auth.passwords.users.expire') + 1));
        try {
            $this->postJson('/reset-password', [
                'email' => $user->email,
                'token' => $token,
                'password' => 'New-secure-password-2026',
                'password_confirmation' => 'New-secure-password-2026',
            ])->assertUnprocessable();
        } finally {
            Carbon::setTestNow();
        }

        $this->assertFalse(Hash::check('New-secure-password-2026', $user->fresh()->password));
    }
}
