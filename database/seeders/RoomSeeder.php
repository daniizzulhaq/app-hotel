<?php

namespace Database\Seeders;

use App\Enums\RoomStatus;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            [
                'name' => 'Standard',
                'price_per_night' => 300000,
                'transit_price_per_hour' => 50000,
                'extra_hour_price' => 40000,
                'capacity' => 2,
                'description' => 'Kamar nyaman dengan 1 double bed, AC, TV, kamar mandi dalam.',
                'packages' => [3 => 120000, 6 => 180000, 12 => 250000],
                'rooms' => [['101', 1], ['102', 1], ['103', 1], ['104', 1]],
            ],
            [
                'name' => 'Deluxe',
                'price_per_night' => 450000,
                'transit_price_per_hour' => 75000,
                'extra_hour_price' => 60000,
                'capacity' => 2,
                'description' => 'Kamar lebih luas dengan queen bed, air panas, dan mini bar.',
                'packages' => [3 => 175000, 6 => 260000, 12 => 375000],
                'rooms' => [['201', 2], ['202', 2], ['203', 2], ['204', 2]],
            ],
            [
                'name' => 'Suite',
                'price_per_night' => 750000,
                'transit_price_per_hour' => 125000,
                'extra_hour_price' => 100000,
                'capacity' => 4,
                'description' => 'Suite dengan ruang tamu terpisah, king bed, dan bathtub.',
                'packages' => [3 => 300000, 6 => 450000, 12 => 650000],
                'rooms' => [['301', 3], ['302', 3]],
            ],
        ];

        foreach ($types as $data) {
            $type = RoomType::query()->updateOrCreate(['name' => $data['name']], collect($data)->except(['packages', 'rooms'])->all());

            foreach ($data['packages'] as $hours => $price) {
                $type->transitPackages()->updateOrCreate(['hours' => $hours], [
                    'name' => "{$hours} Jam",
                    'price' => $price,
                    'is_active' => true,
                ]);
            }

            foreach ($data['rooms'] as [$number, $floor]) {
                Room::query()->updateOrCreate(['number' => $number], [
                    'room_type_id' => $type->id,
                    'floor' => $floor,
                    'status' => RoomStatus::Tersedia,
                ]);
            }
        }
    }
}
