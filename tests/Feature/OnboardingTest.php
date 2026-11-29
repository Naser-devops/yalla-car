<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Company;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\DatabaseTestCase;
use Tests\Fixtures;

class OnboardingTest extends DatabaseTestCase
{
    use Fixtures;

    public function test_pending_company_dashboard_explains_agreement_gate_and_refreshes_bank_state(): void
    {
        $company = Company::factory()->create(['status' => 'pending']);
        $this->actingAs($company->owner)->get('/company/dashboard')
            ->assertOk()
            ->assertSee('يتاح قبول الاتفاقية بعد اعتماد الشركة.')
            ->assertDontSee('Accept agreement / قبول')
            ->assertSee('data-reload', false);
    }

    public function test_company_registration_assigns_owner_and_pending_status(): void
    {
        $this->postJson('/company/register', ['name' => 'Synthetic Owner', 'email' => 'owner-fixture@example.test', 'phone' => '0790000000', 'password' => 'Synthetic!2026', 'password_confirmation' => 'Synthetic!2026', 'company_name' => 'Fixture Rental', 'registration_number' => 'REG-FIXTURE', 'founded_year' => 2020, 'declared_fleet_size' => 2, 'city' => 'amman', 'address' => 'Synthetic office', 'terms' => '1'])->assertCreated();
        $user = User::where('email', 'owner-fixture@example.test')->firstOrFail();
        $this->assertSame('company', $user->role->value);
        $this->assertSame('pending', $user->company->status->value);
    }

    public function test_company_registration_requires_terms_acceptance(): void
    {
        $this->postJson('/company/register', [
            'name' => 'Synthetic Owner',
            'email' => 'owner-without-terms@example.test',
            'phone' => '0790000000',
            'password' => 'Synthetic!2026',
            'password_confirmation' => 'Synthetic!2026',
            'company_name' => 'Fixture Rental',
            'registration_number' => 'REG-NO-TERMS',
            'founded_year' => 2020,
            'declared_fleet_size' => 2,
            'city' => 'amman',
            'address' => 'Synthetic office',
        ])->assertUnprocessable()->assertJsonValidationErrors('terms');

        $this->assertDatabaseMissing('users', ['email' => 'owner-without-terms@example.test']);
    }

    public function test_versioned_offer_requires_owner_acceptance_and_preserves_old_agreement(): void
    {
        Storage::fake('local');
        $car = $this->eligibleCar();
        $company = $car->company;
        $old = $company->agreements()->first();
        $admin = User::factory()->create(['role' => 'admin']);
        $offer = $this->actingAs($admin)->patchJson('/api/v1/admin/companies/'.$company->id.'/agreement-offer', ['commission_rate' => '12.50'])->assertOk()->json('data.offered_agreement_version');
        $this->actingAs($company->owner)->postJson('/api/v1/company/agreement', ['accepted' => true, 'offer_version' => 'old'])->assertUnprocessable();
        $this->postJson('/api/v1/company/agreement', ['accepted' => true, 'offer_version' => $offer])->assertCreated()->assertJsonPath('data.commission_rate', '12.50');
        $this->assertSame('10.00', $old->fresh()->commission_rate);
        $this->assertNotNull($old->fresh()->superseded_at);
        $this->assertSame(1, $company->agreements()->whereNull('superseded_at')->count());
    }

    public function test_bank_data_is_encrypted_masked_and_reverification_is_required(): void
    {
        $car = $this->eligibleCar();
        $company = $car->company;
        $base = 'TEST'.str_repeat('0', 22);
        $digits = '';
        foreach (str_split($base.'JO00') as $c) {
            $digits .= ctype_alpha($c) ? ord($c) - 55 : $c;
        }$mod = 0;
        foreach (str_split($digits) as $digit) {
            $mod = ($mod * 10 + (int) $digit) % 97;
        }$iban = 'JO'.str_pad((string) (98 - $mod), 2, '0', STR_PAD_LEFT).$base;
        $data = ['bank_name' => 'Synthetic bank', 'account_holder_name' => 'Synthetic owner', 'iban' => $iban];
        $response = $this->actingAs($company->owner)->putJson('/api/v1/company/bank', $data)->assertOk()->assertJsonMissingPath('data.iban')->assertJsonMissingPath('data.account_holder_name');
        $id = $response->json('data.id');
        $this->assertNotSame($iban, DB::table('company_bank_accounts')->where('id', $id)->value('iban'));
        $this->actingAs(User::factory()->create(['role' => 'admin']))->patchJson('/api/v1/admin/banks/'.$id, ['status' => 'verified'])->assertOk();
        $this->actingAs($company->owner)->putJson('/api/v1/company/bank', $data)->assertOk()->assertJsonPath('data.status', 'pending')->assertJsonPath('data.verified_at', null);
    }
}
