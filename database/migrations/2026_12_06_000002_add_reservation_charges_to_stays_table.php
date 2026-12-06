<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stays', function (Blueprint $table) {
            $table->unsignedInteger('checkout_extension_hours')->default(0);
            $table->unsignedBigInteger('checkout_extension_fee')->default(0);
            $table->unsignedBigInteger('discount_amount')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('stays', function (Blueprint $table) {
            $table->dropColumn(['checkout_extension_hours', 'checkout_extension_fee', 'discount_amount']);
        });
    }
};
