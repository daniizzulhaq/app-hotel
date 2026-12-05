<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['Administrator', 'admin@hotel.test', '081200000001', UserRole::Admin],
            ['Rina Resepsionis', 'resepsionis@hotel.test', '081200000002', UserRole::Resepsionis],
            ['Budi Housekeeping', 'housekeeping@hotel.test', '081200000003', UserRole::Housekeeping],
        ];

        foreach ($users as [$name, $email, $phone, $role]) {
            User::query()->updateOrCreate(['email' => $email], [
                'name' => $name,
                'phone' => $phone,
                'role' => $role,
                'is_active' => true,
                'password' => 'password', // di-hash otomatis oleh cast 'hashed'
                'email_verified_at' => now(),
            ]);
        }
    }
}
