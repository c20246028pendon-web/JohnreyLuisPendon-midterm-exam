<?php

namespace Tests\Feature;

use App\Models\ParkingSlot;
use App\Models\ParkingTicket;
use App\Models\ParkingZone;
use App\Models\Payment;
use App\Models\User;
use App\Services\ParkingTicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParkingTicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_export_a_parking_report(): void
    {
        $this->actingAs(User::factory()->create());

        $zone = ParkingZone::create([
            'zone_name' => 'Ground Floor',
            'hourly_rate' => 45.50,
        ]);
        $slot = ParkingSlot::create([
            'parking_zone_id' => $zone->id,
            'slot_number' => 'GF-01',
            'status' => 'available',
        ]);

        app(ParkingTicketService::class)->createTicket([
            'driver_name' => 'Report Driver',
            'vehicle_plate' => 'report-123',
            'slot_id' => $slot->id,
            'entry_time' => now()->subHour()->toDateTimeString(),
        ]);

        $response = $this->get(route('parking.reports.export'));

        $response->assertOk();
        $response->assertDownload();
        $content = $response->streamedContent();
        $this->assertStringContainsString('PARKING REPORT', $content);
        $this->assertStringContainsString('Report Driver', $content);
        $this->assertStringContainsString('REPORT-123', $content);
    }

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

    public function test_parking_routes_create_and_check_out_a_ticket(): void
    {
        $zone = ParkingZone::create([
            'zone_name' => 'Ground Floor',
            'hourly_rate' => 45.50,
        ]);
        $slot = ParkingSlot::create([
            'parking_zone_id' => $zone->id,
            'slot_number' => 'GF-01',
            'status' => 'available',
        ]);

        $this->post('/parking', [
            'driver_name' => 'Taylor Driver',
            'vehicle_plate' => 'xyz-789',
            'slot_id' => $slot->id,
            'entry_time' => now()->subHours(2)->format('m/d/Y H:i'),
        ])->assertRedirect('/parking');

        $this->get('/parking')->assertOk()->assertSee('Back to dashboard');

        $ticket = ParkingTicket::firstOrFail();
        $this->assertSame('XYZ-789', $ticket->vehicle_plate);
        $this->assertSame('occupied', $slot->fresh()->status);

        $this->from('/parking')->post(route('parking.checkout', $ticket))->assertRedirect('/parking');

        $this->assertSame('completed', $ticket->fresh()->status);
        $this->assertSame('available', $slot->fresh()->status);
        $this->assertGreaterThan(0.0, (float) $ticket->fresh()->total_fee);
    }

    public function test_checked_out_payment_can_be_recorded_once(): void
    {
        $this->actingAs(User::factory()->create());

        $zone = ParkingZone::create([
            'zone_name' => 'Ground Floor',
            'hourly_rate' => 45.50,
        ]);
        $slot = ParkingSlot::create([
            'parking_zone_id' => $zone->id,
            'slot_number' => 'GF-01',
            'status' => 'available',
        ]);
        $ticket = app(ParkingTicketService::class)->createTicket([
            'driver_name' => 'Morgan Driver',
            'vehicle_plate' => 'pay-123',
            'slot_id' => $slot->id,
            'entry_time' => now()->subHour()->toDateTimeString(),
        ]);
        app(ParkingTicketService::class)->completeTicket($ticket, now());

        $payment = Payment::firstOrFail();
        $this->from('/parking/payments')
            ->post(route('parking.payments.record', $payment), ['payment_method' => 'gcash'])
            ->assertRedirect('/parking/payments');

        $this->assertSame('paid', $payment->fresh()->payment_status);
        $this->assertSame('gcash', $payment->fresh()->payment_method);
        $this->assertNotNull($payment->fresh()->paid_at);

        $this->from('/parking/payments')
            ->post(route('parking.payments.record', $payment), ['payment_method' => 'cash'])
            ->assertSessionHasErrors('payment');
    }

    public function test_ticket_creation_rejects_entry_dates_before_today(): void
    {
        $zone = ParkingZone::create([
            'zone_name' => 'Ground Floor',
            'hourly_rate' => 45.50,
        ]);
        $slot = ParkingSlot::create([
            'parking_zone_id' => $zone->id,
            'slot_number' => 'GF-01',
            'status' => 'available',
        ]);

        $this->post('/parking', [
            'driver_name' => 'Test Driver',
            'vehicle_plate' => 'old-123',
            'slot_id' => $slot->id,
            'entry_time' => '2003-06-11 09:52:00',
        ])->assertSessionHasErrors('entry_time');

        $this->assertDatabaseCount('parking_tickets', 0);
    }

    public function test_ticket_creation_rejects_future_entry_times(): void
    {
        $zone = ParkingZone::create([
            'zone_name' => 'Ground Floor',
            'hourly_rate' => 45.50,
        ]);
        $slot = ParkingSlot::create([
            'parking_zone_id' => $zone->id,
            'slot_number' => 'GF-01',
            'status' => 'available',
        ]);

        $this->post('/parking', [
            'driver_name' => 'Future Driver',
            'vehicle_plate' => 'future-123',
            'slot_id' => $slot->id,
            'entry_time' => now()->addDay()->toDateTimeString(),
        ])->assertSessionHasErrors('entry_time');

        $this->assertDatabaseCount('parking_tickets', 0);
    }
}
