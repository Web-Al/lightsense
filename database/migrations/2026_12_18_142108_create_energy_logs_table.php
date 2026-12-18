<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('energy_logs', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->decimal('wh', 12, 4)->default(0);
            $table->decimal('kwh', 12, 6)->default(0);
            $table->decimal('rate_php', 10, 4)->default(0);
            $table->decimal('cost_php', 12, 4)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('energy_logs');
    }
};
