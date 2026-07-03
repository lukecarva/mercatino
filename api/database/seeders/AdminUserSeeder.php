<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@marketplace.test')],
            [
                'name'              => 'Administrador',
                'password'          => Hash::make(env('ADMIN_PASSWORD', 'secret123')),
                'email_verified_at' => now(),
            ]
        );

        $admin->assignRole('admin');

        $this->command->info("Admin criado: {$admin->email}");
    }
}
