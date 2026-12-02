<?php

namespace Tests\Feature;

use App\Models\Driver;
use App\Models\ParkingSlot;
use App\Models\ParkingTicket;
use App\Models\ParkingZone;
use App\Models\Reservation;
use App\Models\User;
use App\Services\ParkingTicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_slot_can_be_reserved_cancelled_and_reserved_again(): void
    {
        $this->actingAs(User::factory()->create());
        $zone = ParkingZone::create(['zone_name' => 'First Floor', 'hourly_rate' => 45.50]);
        $slot = ParkingSlot::create([
            'parking_zone_id' => $zone->id,
            'slot_number' => '1F-01',
            'status' => 'available',
        ]);
        $startsAt = now()->addHours(2)->startOfMinute();
        $endsAt = $startsAt->copy()->addHour();
        $payload = [
            'driver_name' => 'Taylor Driver',
            'vehicle_plate' => 'abc-123',
            'parking_slot_id' => $slot->id,
            'starts_at' => $startsAt->toDateTimeString(),
            'ends_at' => $endsAt->toDateTimeString(),
        ];

        $this->post(route('parking.reservations.store'), $payload)
            ->assertRedirect(route('parking.reservations'));
        $reservation = Reservation::firstOrFail();
        $this->assertSame('confirmed', $reservation->status);

        $this->post(route('parking.reservations.store'), $payload)
            ->assertSessionHasErrors('parking_slot_id');
        $this->assertDatabaseCount('reservations', 1);

        $this->from(route('parking.reservations'))
            ->patch(route('parking.reservations.cancel', $reservation))
            ->assertRedirect(route('parking.reservations'));
        $this->assertSame('cancelled', $reservation->fresh()->status);

        $this->post(route('parking.reservations.store'), $payload)
            ->assertRedirect(route('parking.reservations'));
        $this->assertDatabaseCount('reservations', 2);
    }

    public function test_ticket_check_in_is_blocked_during_a_confirmed_reservation(): void
    {
        $zone = ParkingZone::create(['zone_name' => 'First Floor', 'hourly_rate' => 45.50]);
        $slot = ParkingSlot::create([
            'parking_zone_id' => $zone->id,
            'slot_number' => '1F-01',
            'status' => 'available',
        ]);
        $driver = Driver::create([
            'driver_name' => 'Reserved Driver',
            'vehicle_plate' => 'reserved-123',
        ]);
        Reservation::create([
            'driver_id' => $driver->id,
            'parking_slot_id' => $slot->id,
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addHour(),
            'status' => 'confirmed',
        ]);

        $this->expectException(LogicException::class);
        app(ParkingTicketService::class)->createTicket([
            'driver_name' => 'Another Driver',
            'vehicle_plate' => 'another-123',
            'slot_id' => $slot->id,
            'entry_time' => now()->toDateTimeString(),
        ]);
    }
}