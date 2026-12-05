<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            'Sarapan' => 35000,
            'Extra Bed' => 100000,
            'Laundry (per kg)' => 15000,
            'Air Mineral' => 5000,
            'Antar Jemput Bandara' => 150000,
        ];

        foreach ($services as $name => $price) {
            Service::query()->updateOrCreate(['name' => $name], ['price' => $price, 'is_active' => true]);
        }
    }
}
