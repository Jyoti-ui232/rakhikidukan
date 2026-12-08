<?php

namespace Tests\Feature;

use App\Models\Admin;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SuperAdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_roles_and_super_admin_are_created_without_overwriting_an_existing_password(): void
    {
        config([
            'commerce.super_admin.name' => 'Owner',
            'commerce.super_admin.email' => 'owner@example.com',
            'commerce.super_admin.password' => 'password123',
        ]);

        $this->seed(RolePermissionSeeder::class);
        $this->seed(SuperAdminSeeder::class);

        $this->assertSame(6, Role::query()->where('guard_name', 'admin')->count());

        $admin = Admin::query()->where('email', 'owner@example.com')->first();
        $this->assertNotNull($admin);
        $this->assertTrue($admin->hasRole('Super Admin'));
        $this->assertTrue($admin->can('dashboard.view'));

        $hash = $admin->password;
        $admin->forceFill(['password' => 'a-different-password'])->save();
        $changed = $admin->fresh()->password;

        $this->seed(SuperAdminSeeder::class);

        $this->assertSame($changed, $admin->fresh()->password);
        $this->assertNotSame($hash, $changed);
        $this->assertSame(1, Admin::query()->count());
    }

    public function test_super_admin_is_skipped_when_credentials_are_missing(): void
    {
        config([
            'commerce.super_admin.email' => null,
            'commerce.super_admin.password' => null,
        ]);

        $this->seed(RolePermissionSeeder::class);
        $this->seed(SuperAdminSeeder::class);

        $this->assertSame(0, Admin::query()->count());
    }

    public function test_commerce_defaults_are_india_inr_with_guest_checkout_and_india_cod(): void
    {
        $this->assertSame('IN', config('commerce.default_country.iso2'));
        $this->assertSame('INR', config('commerce.default_currency.code'));
        $this->assertTrue(config('commerce.guest_checkout'));
        $this->assertSame(['IN'], config('commerce.cod_country_iso2'));
    }
}
