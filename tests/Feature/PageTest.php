<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\DatabaseTestCase;
use Tests\Fixtures;

class PageTest extends DatabaseTestCase
{
    use Fixtures;

    public function test_all_integrated_role_pages_render(): void
    {
        $car = $this->eligibleCar();
        foreach (['/', '/cars', '/cars?smart=1&purpose=city', '/cars/details?car='.$car->id, '/smart-finder', '/about', '/contact', '/faq', '/for-companies', '/terms', '/privacy', '/login', '/register', '/company/register', '/admin/login', '/forgot-password'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/company/register')->assertSee('متابعة حالة الطلب')->assertDontSee('معاينة حالة الطلب');
        $this->get('/route-that-does-not-exist')->assertNotFound();
        $unverified = User::factory()->unverified()->create();
        $this->actingAs($unverified)->get('/email/verify')->assertOk()->assertSee('إعادة إرسال رابط التحقق');
        $this->actingAs($car->company->owner);
        foreach (['/company/dashboard', '/company/cars', '/company/cars/create', '/company/cars/'.$car->id.'/edit', '/company/bookings', '/company/earnings'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach (['/admin/dashboard', '/admin/companies', '/admin/companies/approvals', '/admin/cars', '/admin/bookings', '/admin/users', '/admin/payments'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/admin/dashboard')->assertSee('class="logout-form"', false)->assertDontSee('العودة لواجهة الدخول');
        $this->actingAs(User::factory()->create());
        foreach (['/customer/profile', '/customer/bookings', '/booking?car='.$car->id, '/payments/success', '/payments/cancel'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
