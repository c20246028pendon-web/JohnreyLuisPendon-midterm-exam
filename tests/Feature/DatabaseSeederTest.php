<?php

namespace Tests\Feature;

use App\Models\ParkingSlot;
use App\Models\ParkingZone;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_the_starter_parking_zones_and_slots_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(4, ParkingZone::count());
        $this->assertSame(40, ParkingSlot::count());
        $this->assertTrue(ParkingZone::where('zone_name', 'Ground Floor')->exists());
        $this->assertTrue(ParkingSlot::where('slot_number', 'GF-01')->exists());
        $this->assertTrue(ParkingSlot::where('slot_number', '3F-10')->exists());
    }
}
