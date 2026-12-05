<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10); // masuk | keluar
            $table->string('category', 50);
            $table->unsignedBigInteger('amount');
            $table->string('method', 20)->default('tunai');
            $table->string('description')->nullable();
            $table->date('date');
            $table->nullableMorphs('source'); // source_type + source_id (mis. Payment)
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamps();

            $table->index(['date', 'type', 'category']);
            $table->index(['method', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_transactions');
    }
};
