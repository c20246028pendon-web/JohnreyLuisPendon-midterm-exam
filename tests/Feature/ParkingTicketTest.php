<?php

namespace Tests\Feature;

use App\Models\ParkingSlot;
use App\Models\ParkingTicket;
use App\Models\ParkingZone;
use App\Services\ParkingTicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParkingTicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_parking_ticket_service_uppercases_license_plate_and_completes_checkout(): void
    {
        $zone = ParkingZone::create([
            'zone_name' => 'Ground Floor',
            'hourly_rate' => 45.50,
            'description' => 'Ground floor visitor parking',
        ]);

        $slot = ParkingSlot::create([
            'parking_zone_id' => $zone->id,
            'slot_number' => 'GF-01',
            'status' => 'available',
        ]);

        $service = app(ParkingTicketService::class);
        $entryTime = now()->subHours(2);

        $ticket = $service->createTicket([
            'driver_name' => 'John Pendon',
            'vehicle_plate' => 'abc-123',
            'slot_id' => $slot->id,
            'entry_time' => $entryTime->toDateTimeString(),
        ]);

        $this->assertSame('ABC-123', $ticket->vehicle_plate);
        $this->assertSame('occupied', $slot->fresh()->status);
        $this->assertInstanceOf(ParkingTicket::class, $ticket);

        $completedTicket = $service->completeTicket($ticket, now()->toDateTimeString());

        $this->assertSame('completed', $completedTicket->status);
        $this->assertSame('available', $slot->fresh()->status);
        $this->assertSame(2.0, (float) $completedTicket->total_hours);
        $this->assertSame(91.0, (float) $completedTicket->total_fee);
    }
}
