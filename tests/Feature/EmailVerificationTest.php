<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\DatabaseTestCase;

class EmailVerificationTest extends DatabaseTestCase
{
    public function test_customer_and_company_registration_send_verification_without_changing_company_approval(): void
    {
        Notification::fake();

        $this->postJson('/register', [
            'name' => 'Verification Customer',
            'email' => 'verification-customer@example.test',
            'phone' => '0790000000',
            'password' => 'Synthetic!2026',
            'password_confirmation' => 'Synthetic!2026',
        ])->assertCreated();

        $this->postJson('/company/register', [
            'name' => 'Verification Owner',
            'email' => 'verification-owner@example.test',
            'phone' => '0790000000',
            'password' => 'Synthetic!2026',
            'password_confirmation' => 'Synthetic!2026',
            'company_name' => 'Verification Rental',
            'registration_number' => 'VERIFY-REG-01',
            'founded_year' => 2020,
            'declared_fleet_size' => 2,
            'city' => 'Amman',
            'address' => 'Synthetic office',
            'terms' => '1',
        ])->assertCreated();

        $customer = User::where('email', 'verification-customer@example.test')->firstOrFail();
        $companyOwner = User::where('email', 'verification-owner@example.test')->firstOrFail();
        $this->assertFalse($customer->hasVerifiedEmail());
        $this->assertFalse($companyOwner->hasVerifiedEmail());
        $this->assertSame('pending', $companyOwner->company->status->value);
        Notification::assertSentTo($customer, VerifyEmail::class);
        Notification::assertSentTo($companyOwner, VerifyEmail::class);
    }

    public function test_resend_and_signed_link_verify_email_and_unlock_role_pages(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/customer/profile')->assertRedirect(route('verification.notice'));
        $this->post('/email/verification-notification')
            ->assertRedirect()
            ->assertSessionHas('status', 'verification-link-sent');
        Notification::assertSentTo($user, VerifyEmail::class);

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), [
            'id' => $user->id,
            'hash' => sha1($user->getEmailForVerification()),
        ]);
        $this->get($url)->assertRedirect('/customer/bookings');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->actingAs($user->fresh())->get('/customer/profile')->assertOk();
    }

    public function test_invalid_verification_signature_and_unverified_api_access_are_rejected(): void
    {
        $user = User::factory()->unverified()->create();
        $invalidUrl = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), [
            'id' => $user->id,
            'hash' => sha1('not-the-user-email'),
        ]);

        $this->actingAs($user)->get($invalidUrl)->assertForbidden();
        $this->actingAs($user)->postJson('/api/v1/tokens', [
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'unverified-test',
        ])->assertUnprocessable();

        $token = $user->createToken('unverified-test')->plainTextToken;
        $this->withToken($token)->getJson('/api/v1/me')->assertForbidden();
    }

    public function test_changing_account_email_revokes_verification_and_sends_a_new_link(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/v1/profile', [
            'name' => $user->name,
            'phone' => $user->phone,
            'email' => 'changed-email@example.test',
        ])->assertOk();

        $updated = $user->fresh();
        $this->assertSame('changed-email@example.test', $updated->email);
        $this->assertFalse($updated->hasVerifiedEmail());
        Notification::assertSentTo($updated, VerifyEmail::class);
    }

    public function test_admin_email_change_also_requires_verification(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();

        $this->actingAs($admin)->patchJson('/api/v1/admin/users/'.$user->id, [
            'email' => 'admin-changed-email@example.test',
        ])->assertOk();

        $this->assertSame('admin-changed-email@example.test', $user->fresh()->email);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }
}
