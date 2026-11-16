<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('parking_zones', 'hourly_rate')) {
            Schema::table('parking_zones', function (Blueprint $table) {
                $table->decimal('hourly_rate', 10, 2)->default(45.50);
            });

            if (Schema::hasColumn('parking_slots', 'hourly_rate')) {
                $zoneRates = DB::table('parking_slots')
                    ->select('parking_zone_id')
                    ->selectRaw('MAX(hourly_rate) as hourly_rate')
                    ->groupBy('parking_zone_id')
                    ->get();

                foreach ($zoneRates as $zoneRate) {
                    DB::table('parking_zones')
                        ->where('id', $zoneRate->parking_zone_id)
                        ->update(['hourly_rate' => $zoneRate->hourly_rate]);
                }
            }
        }

        if (Schema::hasColumn('parking_slots', 'status')) {
            DB::table('parking_slots')
                ->whereRaw('LOWER(status) = ?', ['vacant'])
                ->update(['status' => 'available']);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('parking_zones', 'hourly_rate')) {
            Schema::table('parking_zones', function (Blueprint $table) {
                $table->dropColumn('hourly_rate');
            });
        }
    }
};