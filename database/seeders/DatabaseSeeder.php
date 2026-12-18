<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ServiceSeeder::class);

        // Admin login comes from ADMIN_EMAIL / ADMIN_PASSWORD in .env
        if ($email = env('ADMIN_EMAIL')) {
            User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => env('ADMIN_NAME', 'Lab Admin'),
                    'password' => env('ADMIN_PASSWORD') ?: str()->random(24),
                    'is_admin' => true,
                ],
            );
        }

        if (app()->environment('local')) {
            $this->call(DemoAppointmentSeeder::class);
        }
    }
}
