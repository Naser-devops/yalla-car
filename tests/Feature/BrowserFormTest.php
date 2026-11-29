<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\BookingService;
use App\Services\RentalPeriod;
use Carbon\Carbon;
use Tests\DatabaseTestCase;
use Tests\Fixtures;

class BrowserFormTest extends DatabaseTestCase
{
    use Fixtures;

    public function test_native_login_and_logout_redirect_instead_of_displaying_json(): void
    {
        $user = User::factory()->create(['password' => 'DemoPassword!2026']);
        $this->post('/login', ['email' => $user->email, 'password' => 'DemoPassword!2026'])
            ->assertStatus(303)->assertRedirect('/customer/bookings');
        $this->assertAuthenticatedAs($user);
        $this->get('/customer/bookings')->assertOk()->assertSee('class="logout-form"', false)->assertDontSee('href="'.route('login').'"', false);
        $this->post('/logout')->assertStatus(303)->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_native_login_redirects_each_role_to_its_workspace(): void
    {
        foreach ([
            'admin' => '/admin/dashboard',
            'company' => '/company/dashboard',
            'customer' => '/customer/bookings',
        ] as $role => $destination) {
            $user = User::factory()->create(['role' => $role, 'password' => 'DemoPassword!2026']);

            $this->post('/login', ['email' => $user->email, 'password' => 'DemoPassword!2026'])
                ->assertStatus(303)
                ->assertRedirect($destination);
            $this->post('/logout')->assertRedirect('/login');
        }
    }

    public function test_native_customer_registration_persists_the_account_and_redirects(): void
    {
        $this->post('/register', [
            'name' => 'Browser QA Customer',
            'email' => 'browser-qa@example.test',
            'phone' => '0790000000',
            'password' => 'DemoPassword!2026',
            'password_confirmation' => 'DemoPassword!2026',
        ])->assertStatus(303)->assertRedirect('/customer/bookings');

        $this->assertDatabaseHas('users', ['email' => 'browser-qa@example.test', 'role' => 'customer']);
        $this->assertAuthenticated();
    }

    public function test_native_company_registration_persists_a_pending_company(): void
    {
        $this->post('/company/register', [
            'name' => 'Browser QA Owner',
            'email' => 'browser-company-qa@example.test',
            'phone' => '0790000000',
            'password' => 'DemoPassword!2026',
            'password_confirmation' => 'DemoPassword!2026',
            'company_name' => 'Browser QA Rentals',
            'registration_number' => 'REG-BROWSER-QA',
            'founded_year' => 2020,
            'declared_fleet_size' => 2,
            'city' => 'amman',
            'address' => 'Browser QA office',
            'terms' => '1',
        ])->assertStatus(303)->assertRedirect('/company/dashboard');

        $this->assertDatabaseHas('users', ['email' => 'browser-company-qa@example.test', 'role' => 'company']);
        $this->assertDatabaseHas('companies', ['registration_number' => 'REG-BROWSER-QA', 'status' => 'pending']);
        $this->assertAuthenticated();
    }

    public function test_web_booking_returns_redirect_and_flash_for_native_form(): void
    {
        $car = $this->eligibleCar();
        $user = User::factory()->create();
        $data = $this->browserBookingData($car);
        $this->actingAs($user)->post('/booking', $data)->assertStatus(303)
            ->assertRedirect('/customer/bookings')->assertSessionHas('notice', 'booking-created');
        $this->assertDatabaseHas('bookings', ['car_id' => $car->id, 'user_id' => $user->id, 'status' => 'pending']);
        $this->get('/customer/bookings')->assertOk()->assertSee('تم إرسال طلب الحجز بنجاح');
    }

    public function test_fetch_booking_has_json_redirect_and_server_side_flash(): void
    {
        $car = $this->eligibleCar();
        $data = $this->browserBookingData($car);
        $this->actingAs(User::factory()->create())->postJson('/booking', $data)->assertCreated()
            ->assertJsonPath('redirect', '/customer/bookings')->assertSessionHas('notice', 'booking-created');
        $this->postJson('/booking', $data)->assertUnprocessable();
    }

    public function test_web_booking_price_change_is_rejected_without_creating_a_record(): void
    {
        $car = $this->eligibleCar();
        $data = $this->browserBookingData($car);
        $data['accepted_total'] = '0.001';
        $this->actingAs(User::factory()->create())->postJson('/booking', $data)->assertUnprocessable();
        $this->assertDatabaseMissing('bookings', ['car_id' => $car->id]);
    }

    private function browserBookingData($car): array
    {
        $data = $this->bookingData($car);
        $start = Carbon::parse($data['start_at']);
        $end = Carbon::parse($data['end_at']);
        $data['start_at'] = RentalPeriod::local($start);
        $data['end_at'] = RentalPeriod::local($end);
        $data['accepted_total'] = app(BookingService::class)->price($car, RentalPeriod::parse($data['start_at']), RentalPeriod::parse($data['end_at']))['total'];

        return $data;
    }
}
