<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parking_tickets', function (Blueprint $table) {
            $table->id();

            $table->foreignId('driver_id')
                ->constrained('drivers')
                ->onDelete('restrict');

            $table->foreignId('parking_slot_id')
                ->constrained('parking_slots')
                ->onDelete('restrict');

            $table->dateTime('entry_time');
            $table->dateTime('exit_time')->nullable();
            $table->unsignedInteger('total_hours')->default(0);
            $table->string('status')->default('active');

            $table->timestamps();

            $table->index(['parking_slot_id', 'status']);
            $table->index('entry_time');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parking_tickets');
    }
};