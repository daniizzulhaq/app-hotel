<?php

namespace Database\Seeders;

use App\Models\HotelSetting;
use Illuminate\Database\Seeder;

class HotelSettingSeeder extends Seeder
{
    public function run(): void
    {
        HotelSetting::query()->updateOrCreate(['id' => 1], [
            'name' => 'Borneo Hotel',
            'address' => 'Jl. Syehk rukunuddin kp.mudik, Barus',
            'phone' => '082172604288',
            'checkin_time' => '14:00',
            'checkout_time' => '12:00',
            'late_fee_per_hour' => 25000,
            'tax_percent' => 0,
            'service_percent' => 0,
            'transit_warning_minutes' => 15,
            'receipt_footer' => 'Terima kasih atas kunjungan Anda. Semoga perjalanan Anda menyenangkan!',
        ]);
    }
}
