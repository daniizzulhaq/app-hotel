<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stays', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('guest_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->string('type', 20); // menginap | transit
            $table->foreignId('transit_package_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('checked_in_at');
            $table->dateTime('planned_checkout_at');
            $table->dateTime('checked_out_at')->nullable();
            $table->unsignedInteger('duration'); // malam (menginap) / jam (transit)
            $table->unsignedBigInteger('room_price')->default(0);
            $table->unsignedInteger('extra_hours')->default(0);
            $table->unsignedBigInteger('extra_hour_fee')->default(0);
            $table->unsignedBigInteger('down_payment')->default(0);
            $table->unsignedBigInteger('late_fee')->default(0);
            $table->unsignedBigInteger('tax')->default(0);
            $table->unsignedBigInteger('service_charge')->default(0);
            $table->unsignedBigInteger('total')->default(0);
            $table->string('status', 20)->default('aktif');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['status', 'type']);
            $table->index(['room_id', 'status']);
            $table->index('checked_in_at');
            $table->index('checked_out_at');
        });

        Schema::create('stay_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stay_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('qty');
            $table->unsignedBigInteger('price');
            $table->unsignedBigInteger('subtotal');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stay_services');
        Schema::dropIfExists('stays');
    }
};
