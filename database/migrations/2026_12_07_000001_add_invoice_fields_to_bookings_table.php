<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->uuid('invoice_group')->nullable()->index();
            $table->unsignedBigInteger('nightly_rate')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['invoice_group']);
            $table->dropColumn(['invoice_group', 'nightly_rate']);
        });
    }
};
