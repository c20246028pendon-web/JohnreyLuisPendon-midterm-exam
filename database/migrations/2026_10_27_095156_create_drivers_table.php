<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->string('driver_name');
            $table->string('vehicle_plate', 30)->unique();
            $table->string('phone_number')->nullable();
            $table->string('email')->nullable();
            $table->timestamps();

            $table->index('driver_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drivers');
    }
};