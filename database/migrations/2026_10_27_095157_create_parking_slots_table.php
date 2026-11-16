<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parking_slots', function (Blueprint $table) {
            $table->id();

            $table->foreignId('parking_zone_id')
                ->constrained('parking_zones')
                ->onDelete('restrict');

            $table->string('slot_number');
            $table->string('status')->default('available');

            $table->timestamps();

            $table->unique(['parking_zone_id', 'slot_number']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parking_slots');
    }
};