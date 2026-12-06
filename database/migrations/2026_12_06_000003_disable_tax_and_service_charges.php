<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('hotel_settings')->update(['tax_percent' => 0, 'service_percent' => 0]);
    }

    public function down(): void
    {
        // Tarif lama tidak dipulihkan agar biaya yang sudah dihapus tidak aktif kembali.
    }
};
