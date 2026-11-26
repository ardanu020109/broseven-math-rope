<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SuperAdminSeeder::class,
            WebsiteSettingSeeder::class,
            FaqSeeder::class,
        ]);

        if (app()->environment('local')) {
            $this->call(DemoUserSeeder::class);
        }
    }
}