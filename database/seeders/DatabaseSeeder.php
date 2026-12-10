<?php

namespace Database\Seeders;

use App\Models\ParkingSlot;
use App\Models\ParkingZone;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::firstOrCreate([
            'email' => 'test@example.com',
        ], [
            'name' => 'Test User',
            'password' => Hash::make('password'),
        ]);

        foreach ([
            ['Ground Floor', 'GF', 'Ground floor visitor parking'],
            ['1st Floor', '1F', 'First floor parking'],
            ['2nd Floor', '2F', 'Second floor parking'],
            ['3rd Floor', '3F', 'Third floor parking'],
        ] as [$zoneName, $prefix, $description]) {
            $zone = ParkingZone::firstOrCreate(
                ['zone_name' => $zoneName],
                ['hourly_rate' => 45.50, 'description' => $description]
            );

            for ($slotNumber = 1; $slotNumber <= 10; $slotNumber++) {
                $attributes = ['status' => 'available'];
                if (Schema::hasColumn('parking_slots', 'hourly_rate')) {
                    $attributes['hourly_rate'] = $zone->hourly_rate;
                }

                ParkingSlot::firstOrCreate([
                    'parking_zone_id' => $zone->id,
                    'slot_number' => sprintf('%s-%02d', $prefix, $slotNumber),
                ], $attributes);
            }
        }
    }
}
