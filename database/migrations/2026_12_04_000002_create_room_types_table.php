<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('price_per_night');
            $table->unsignedBigInteger('transit_price_per_hour');
            $table->unsignedBigInteger('extra_hour_price');
            $table->unsignedTinyInteger('capacity')->default(2);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('transit_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_type_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50);
            $table->unsignedSmallInteger('hours');
            $table->unsignedBigInteger('price');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transit_packages');
        Schema::dropIfExists('room_types');
    }
};
