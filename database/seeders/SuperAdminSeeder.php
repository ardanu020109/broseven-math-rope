<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('broseven.super_admin.email');
        $password = config('broseven.super_admin.password');

        if (blank($email) || blank($password)) {
            $this->command?->warn('SUPER_ADMIN_EMAIL / SUPER_ADMIN_PASSWORD belum diisi di .env. Super Admin dilewati.');

            return;
        }

        $admin = User::firstOrNew(['email' => $email]);

        if (! $admin->exists) {
            $admin->forceFill([
                'name' => config('broseven.super_admin.name', 'Super Admin'),
                'username' => 'superadmin',
                'password' => $password,
                'email_verified_at' => now(),
            ]);
        }

        // Pastikan akun ini selalu super admin dan aktif.
        $admin->forceFill([
            'role' => UserRole::SuperAdmin,
            'is_active' => true,
            'deactivated_at' => null,
        ])->save();

        $this->command?->info("Super Admin siap: {$email}");
    }
}