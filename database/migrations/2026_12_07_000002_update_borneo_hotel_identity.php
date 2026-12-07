<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('hotel_settings')
            ->where('name', 'Hotel Nusantara')
            ->update([
                'name' => 'Borneo Hotel',
                'address' => 'Jl. Syehk rukunuddin kp.mudik, Barus',
                'phone' => '082172604288',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Identitas hotel tidak dikembalikan ke data contoh saat rollback.
    }
};
