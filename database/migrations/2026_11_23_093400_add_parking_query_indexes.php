<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parking_tickets', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'parking_tickets_status_created_at_index');
            $table->index('driver_id', 'parking_tickets_driver_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('parking_tickets', function (Blueprint $table) {
            $table->dropIndex('parking_tickets_status_created_at_index');
            $table->dropIndex('parking_tickets_driver_id_index');
        });
    }
};
