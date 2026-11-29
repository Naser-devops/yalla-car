<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\Company;
use App\Models\User;
use Tests\DatabaseTestCase;
use Tests\Fixtures;

class AdminAuthTest extends DatabaseTestCase
{
    use Fixtures;

    public function test_guest_and_customer_cannot_access_admin(): void
    {
        $this->getJson('/api/v1/admin/users')->assertUnauthorized();
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->getJson('/api/v1/admin/users')->assertForbidden();
    }

    public function test_public_registration_cannot_assign_admin(): void
    {
        $this->postJson('/register', ['name' => 'Demo', 'email' => 'new@example.test', 'phone' => '0790000000', 'password' => 'example-secret', 'password_confirmation' => 'example-secret', 'role' => 'admin'])->assertUnprocessable();
        $this->assertDatabaseMissing('users', ['email' => 'new@example.test']);
    }

    public function test_customer_registration_login_and_logout(): void
    {
        $this->postJson('/register', ['name' => 'Demo', 'email' => 'new@example.test', 'phone' => '0790000000', 'password' => 'example-secret', 'password_confirmation' => 'example-secret'])->assertCreated();
        $this->assertAuthenticated();
        $user = User::where('email', 'new@example.test')->firstOrFail();
        $this->assertSame('customer', $user->role->value);
        $user->createToken('test');
        $this->postJson('/logout')->assertOk();
        $this->assertGuest();
        $this->assertSame(1, $user->tokens()->count());
        $this->postJson('/login', ['email' => $user->email, 'password' => 'example-secret'])->assertOk();
    }

    public function test_admin_crud_search_and_archive_are_audited(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        $response = $this->postJson('/api/v1/admin/users', ['name' => 'Synthetic Customer', 'email' => 'crud@example.test', 'phone' => '0790000000', 'password' => 'example-secret'])->assertCreated()->assertJsonMissingPath('data.password');
        $id = $response->json('data.id');
        $this->patchJson('/api/v1/admin/users/'.$id, ['name' => 'Edited Customer'])->assertOk();
        $this->getJson('/api/v1/admin/users?search=Edited')->assertOk()->assertJsonPath('meta.total', 1);
        $this->deleteJson('/api/v1/admin/users/'.$id)->assertNoContent();
        $this->assertSoftDeleted('users', ['id' => $id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'admin.archived', 'subject_id' => $id]);
    }

    public function test_admin_dashboard_and_all_record_lists_load(): void
    {
        $companyCount = Company::count();
        $carCount = Car::count();
        $bookingCount = Booking::count();
        $customerCount = User::where('role', 'customer')->count();
        $this->eligibleCar();
        User::factory()->create();
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        foreach (['users', 'companies', 'cars', 'bookings', 'payments'] as $kind) {
            $this->getJson('/api/v1/admin/'.$kind)->assertOk();
        }

        $this->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('counts.companies', $companyCount + 1)
            ->assertJsonPath('counts.cars', $carCount + 1)
            ->assertJsonPath('counts.bookings', $bookingCount)
            ->assertJsonPath('counts.customers', $customerCount + 1);
    }

    public function test_inactive_accounts_are_rejected(): void
    {
        $user = User::factory()->create(['status' => 'suspended']);
        $this->actingAs($user)->getJson('/api/v1/me')->assertForbidden();
    }

    public function test_admin_cannot_deactivate_self_or_change_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        $this->patchJson('/api/v1/admin/users/'.$admin->id, ['status' => 'inactive'])->assertUnprocessable();
        $this->patchJson('/api/v1/admin/users/'.$admin->id, ['role' => 'customer'])->assertUnprocessable();
    }

    public function test_mass_assignment_does_not_grant_privileges(): void
    {
        $user = new User(['name' => 'Safe', 'role' => 'admin', 'status' => 'active']);
        $this->assertSame('customer', $user->role->value);
        $this->assertSame('active', $user->status->value);
    }
}
