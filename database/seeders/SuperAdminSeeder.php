<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('commerce.super_admin.email');
        $password = config('commerce.super_admin.password');
        $name = config('commerce.super_admin.name') ?: 'Super Admin';

        if (! is_string($email) || $email === '' || ! is_string($password) || $password === '') {
            $this->command?->warn('ADMIN_EMAIL and ADMIN_PASSWORD are required. Super Admin was not created.');

            return;
        }

        $admin = Admin::query()->where('email', $email)->first();

        if ($admin) {
            if (! $admin->hasRole('Super Admin')) {
                $admin->assignRole('Super Admin');
            }

            $this->command?->warn('Super Admin already exists. The existing password was left unchanged.');

            return;
        }

        $admin = Admin::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'status' => 'active',
        ]);

        $admin->assignRole('Super Admin');
    }
}
