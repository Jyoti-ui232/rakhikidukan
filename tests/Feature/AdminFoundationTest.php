<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFoundationTest extends TestCase
{
    use RefreshDatabase;

    private function actingSuperAdmin(array $attributes = []): Admin
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = Admin::factory()->create(array_merge([
            'email' => 'super@example.com',
            'password' => 'password123',
        ], $attributes));
        $admin->assignRole('Super Admin');

        return $admin;
    }

    public function test_guest_cannot_open_protected_admin_routes(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.admins.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.profile.edit'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.activity.index'))->assertRedirect(route('admin.login'));
    }

    public function test_dashboard_shows_real_database_counts(): void
    {
        $admin = $this->actingSuperAdmin();

        User::factory()->count(2)->create();
        Product::query()->create([
            'name' => 'Classic Rakhi',
            'slug' => 'classic-rakhi',
            'sku' => 'RK-1',
            'is_active' => true,
            'stock_qty' => 3,
            'sales_count' => 4,
        ]);
        Order::query()->create([
            'order_number' => 'RKD-1001',
            'status' => 'delivered',
            'payment_status' => 'paid',
            'payment_method' => 'cod',
            'country_iso2' => 'IN',
            'country_name' => 'India',
            'currency_code' => 'INR',
            'currency_symbol' => '₹',
            'subtotal' => 500,
            'discount' => 0,
            'shipping' => 0,
            'tax' => 0,
            'gift_wrap_total' => 0,
            'grand_total' => 500,
            'billing_snapshot' => ['name' => 'Test'],
            'shipping_snapshot' => ['name' => 'Test', 'country' => 'India'],
            'placed_at' => now(),
            'paid_at' => now(),
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('500.00')
            ->assertSee('Classic Rakhi')
            ->assertSee('RKD-1001')
            ->assertSee('India');
    }

    public function test_super_admin_can_manage_admin_users_and_logs_activity(): void
    {
        $admin = $this->actingSuperAdmin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.admins.store'), [
                'name' => 'Order Desk',
                'email' => 'orders@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'status' => 'active',
                'roles' => ['Order Manager'],
            ])
            ->assertRedirect(route('admin.admins.index'));

        $created = Admin::query()->where('email', 'orders@example.com')->first();
        $this->assertNotNull($created);
        $this->assertTrue($created->hasRole('Order Manager'));
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'created',
            'module' => 'admins',
            'admin_id' => $admin->id,
        ]);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.admins.update', $created), [
                'name' => 'Order Desk Updated',
                'email' => 'orders@example.com',
                'password' => '',
                'password_confirmation' => '',
                'status' => 'inactive',
                'roles' => ['Order Manager'],
            ])
            ->assertRedirect(route('admin.admins.index'));

        $this->assertSame('inactive', $created->fresh()->status);
    }

    public function test_admin_can_update_profile_and_password(): void
    {
        $admin = $this->actingSuperAdmin([
            'name' => 'Boss',
            'email' => 'boss@example.com',
        ]);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.profile.update'), [
                'name' => 'Boss Updated',
                'email' => 'boss@example.com',
                'current_password' => 'password123',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertRedirect(route('admin.profile.edit'));

        $admin->refresh();
        $this->assertSame('Boss Updated', $admin->name);
        $this->assertTrue(password_verify('new-password-123', $admin->password));
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'updated',
            'module' => 'profile',
            'admin_id' => $admin->id,
        ]);
    }

    public function test_activity_log_index_is_permission_protected(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $viewer = Admin::factory()->create();
        $viewer->assignRole('Content Manager');

        $this->actingAs($viewer, 'admin')
            ->get(route('admin.activity.index'))
            ->assertForbidden();

        $admin = $this->actingSuperAdmin(['email' => 'logs@example.com']);
        ActivityLog::query()->create([
            'admin_id' => $admin->id,
            'action' => 'login',
            'module' => 'auth',
            'created_at' => now(),
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.activity.index'))
            ->assertOk()
            ->assertSee('Activity log')
            ->assertSee('login');
    }

    public function test_product_manager_cannot_manage_admins(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $manager = Admin::factory()->create();
        $manager->assignRole('Product Manager');

        $this->actingAs($manager, 'admin')
            ->get(route('admin.admins.index'))
            ->assertForbidden();
    }
}
