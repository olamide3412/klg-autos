<?php

namespace Database\Seeders;

use App\Enums\RoleEnums;
use App\Enums\StatusEnums;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $email = 'admin@klgautos.com';
        $password = env('SEED_ADMIN_PASSWORD') ?: 'admin123';

        $existing = User::where('email', $email)->first();

        if (! $existing) {
            User::create([
                'name' => 'KLG Autos Admin',
                'username' => 'admin',
                'email' => $email,
                'password' => Hash::make($password),
                'role' => RoleEnums::SuperAdministrator->value,
                'status' => StatusEnums::Enable->value,
                'email_verified_at' => now(),
            ]);

            if ($this->command) {
                $this->command->info("Created admin user: {$email} (username: admin)");
            }
        }
    }
}
