<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_and_auth_screens_render(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('Rakhi Ki Dukan');
        $this->get(route('login'))->assertOk()->assertSee('Log in');
        $this->get(route('register'))->assertOk()->assertSee('Create an account');
        $this->get(route('password.request'))->assertOk();
        $this->get(route('admin.login'))->assertOk()->assertSee('Admin log in');
    }

    public function test_customer_can_register_and_is_asked_to_verify_email(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'Asha Sharma',
            'email' => 'asha@example.com',
            'phone' => '9876543210',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $this->assertAuthenticatedAs(User::query()->where('email', 'asha@example.com')->first());
        $this->assertDatabaseHas('users', [
            'email' => 'asha@example.com',
            'status' => 'active',
        ]);
    }

    public function test_customer_can_log_in_and_out(): void
    {
        $user = User::factory()->create([
            'email' => 'customer@example.com',
            'password' => 'password123',
        ]);

        $this->post('/login', [
            'email' => 'customer@example.com',
            'password' => 'password123',
        ])->assertRedirect(route('account.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->get(route('account.dashboard'))->assertOk()->assertSee('My Account');

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_inactive_customer_cannot_log_in(): void
    {
        User::factory()->create([
            'email' => 'inactive@example.com',
            'password' => 'password123',
            'status' => 'inactive',
        ]);

        $this->post('/login', [
            'email' => 'inactive@example.com',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_unverified_customer_cannot_open_the_account(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('account.dashboard'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_admin_with_permission_can_log_in_and_customer_cannot(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = Admin::factory()->create([
            'email' => 'boss@example.com',
            'password' => 'password123',
        ]);
        $admin->assignRole('Super Admin');

        $this->post(route('admin.login'), [
            'email' => 'boss@example.com',
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('India')
            ->assertSee('INR');

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest('admin');
    }

    public function test_customer_cannot_open_the_admin_dashboard(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_inactive_admin_cannot_log_in(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = Admin::factory()->inactive()->create([
            'email' => 'paused@example.com',
            'password' => 'password123',
        ]);
        $admin->assignRole('Super Admin');

        $this->post(route('admin.login'), [
            'email' => 'paused@example.com',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_admin_without_dashboard_permission_is_forbidden(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }
}
