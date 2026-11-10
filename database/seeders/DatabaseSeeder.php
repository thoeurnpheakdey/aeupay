<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (env('ADMIN_PASSWORD')) {
            User::updateOrCreate(
                ['email' => env('ADMIN_EMAIL', 'admin@example.com')],
                ['name' => env('ADMIN_NAME', 'Administrator'), 'password' => Hash::make(env('ADMIN_PASSWORD'))]
            );
        }
    }
}
