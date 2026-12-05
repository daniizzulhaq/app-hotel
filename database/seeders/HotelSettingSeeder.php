<?php

namespace Database\Seeders;

use App\Models\HotelSetting;
use Illuminate\Database\Seeder;

class HotelSettingSeeder extends Seeder
{
    public function run(): void
    {
        HotelSetting::query()->updateOrCreate(['id' => 1], [
            'name' => 'Hotel Nusantara',
            'address' => 'Jl. Merdeka No. 10, Bandung',
            'phone' => '022-1234567',
            'checkin_time' => '14:00',
            'checkout_time' => '12:00',
            'late_fee_per_hour' => 25000,
            'tax_percent' => 10,
            'service_percent' => 5,
            'transit_warning_minutes' => 15,
            'receipt_footer' => 'Terima kasih atas kunjungan Anda. Semoga perjalanan Anda menyenangkan!',
        ]);
    }
}
