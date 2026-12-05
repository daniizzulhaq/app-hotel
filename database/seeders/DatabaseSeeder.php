<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            HotelSettingSeeder::class,
            UserSeeder::class,
            RoomSeeder::class,
            ServiceSeeder::class,
        ]);
    }
}
