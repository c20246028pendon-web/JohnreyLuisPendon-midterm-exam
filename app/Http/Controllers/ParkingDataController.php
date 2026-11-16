<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\ParkingSlot;
use App\Models\ParkingTicket;
use App\Models\ParkingZone;
use App\Models\Payment;
use App\Models\Reservation;
use Inertia\Inertia;
use Inertia\Response;

class ParkingDataController extends Controller
{
    public function drivers(): Response
    {
        $rows = Driver::withCount('parkingTickets')
            ->orderBy('driver_name')
            ->get()
            ->map(fn (Driver $driver) => [
                'id' => $driver->id,
                'driver_name' => $driver->driver_name,
                'vehicle_plate' => $driver->vehicle_plate,
                'phone_number' => $driver->phone_number ?: 'Not provided',
                'email' => $driver->email ?: 'Not provided',
                'tickets' => $driver->parking_tickets_count,
            ])->all();

        return $this->render('Drivers', 'Driver records linked to parking tickets.', [
            ['key' => 'driver_name', 'label' => 'Driver'],
            ['key' => 'vehicle_plate', 'label' => 'Vehicle plate'],
            ['key' => 'phone_number', 'label' => 'Phone'],
            ['key' => 'email', 'label' => 'Email'],
            ['key' => 'tickets', 'label' => 'Tickets'],
        ], $rows, ['label' => 'Create ticket', 'href' => '/parking']);
    }

    public function zones(): Response
    {
        $rows = ParkingZone::withCount('parkingSlots')
            ->orderBy('zone_name')
            ->get()
            ->map(fn (ParkingZone $zone) => [
                'id' => $zone->id,
                'zone_name' => $zone->zone_name,
                'hourly_rate' => 'PHP '.number_format((float) $zone->hourly_rate, 2),
                'slots' => $zone->parking_slots_count,
                'description' => $zone->description ?: 'No description',
            ])->all();

        return $this->render('Floors and zones', 'Parking floors, hourly rates, and slot totals.', [
            ['key' => 'zone_name', 'label' => 'Floor / zone'],
            ['key' => 'hourly_rate', 'label' => 'Hourly rate'],
            ['key' => 'slots', 'label' => 'Slots'],
            ['key' => 'description', 'label' => 'Description'],
        ], $rows);
    }

    public function slots(): Response
    {
        $rows = ParkingSlot::with(['parkingZone', 'reservations' => fn ($query) => $query
            ->where('status', 'confirmed')
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>', now())])
            ->withCount('parkingTickets')
            ->orderBy('parking_zone_id')
            ->orderBy('slot_number')
            ->get()
            ->map(fn (ParkingSlot $slot) => [
                'id' => $slot->id,
                'slot_number' => $slot->slot_number,
                'zone_name' => $slot->parkingZone?->zone_name ?? 'Unassigned',
                'status' => $slot->reservations->isNotEmpty() ? 'reserved' : $slot->status,
                'tickets' => $slot->parking_tickets_count,
            ])->all();

        return $this->render('Parking slots', 'Availability and ticket history for each parking space.', [
            ['key' => 'slot_number', 'label' => 'Slot'],
            ['key' => 'zone_name', 'label' => 'Floor / zone'],
            ['key' => 'status', 'label' => 'Availability'],
            ['key' => 'tickets', 'label' => 'Tickets'],
        ], $rows, ['label' => 'Reserve a slot', 'href' => '/parking/reservations/create']);
    }

    public function tickets(): Response
    {
        $rows = ParkingTicket::with(['driver', 'parkingSlot.parkingZone', 'payments'])
            ->latest()
            ->get()
            ->map(fn (ParkingTicket $ticket) => [
                'id' => $ticket->id,
                'driver_name' => $ticket->driver?->driver_name ?? 'Unknown',
                'vehicle_plate' => $ticket->vehicle_plate,
                'zone_name' => $ticket->parkingSlot?->parkingZone?->zone_name ?? 'Unassigned',
                'slot_number' => $ticket->parkingSlot?->slot_number ?? 'N/A',
                'entry_time' => $ticket->entry_time?->format('Y-m-d H:i') ?? 'N/A',
                'exit_time' => $ticket->exit_time?->format('Y-m-d H:i') ?? 'Not checked out',
                'total_hours' => (string) $ticket->total_hours,
                'total_fee' => 'PHP '.number_format($ticket->total_fee, 2),
                'status' => $ticket->status,
            ])->all();

        return $this->render('Parking tickets', 'Entry, checkout, and fee records for every vehicle session.', [
            ['key' => 'driver_name', 'label' => 'Driver'],
            ['key' => 'vehicle_plate', 'label' => 'Vehicle plate'],
            ['key' => 'zone_name', 'label' => 'Floor / zone'],
            ['key' => 'slot_number', 'label' => 'Slot'],
            ['key' => 'entry_time', 'label' => 'Entry'],
            ['key' => 'exit_time', 'label' => 'Exit'],
            ['key' => 'total_hours', 'label' => 'Hours'],
            ['key' => 'total_fee', 'label' => 'Fee'],
            ['key' => 'status', 'label' => 'Status'],
        ], $rows, ['label' => 'Create ticket', 'href' => '/parking']);
    }

    public function payments(): Response
    {
        $rows = Payment::with('parkingTicket.driver', 'parkingTicket.parkingSlot.parkingZone')
            ->latest()
            ->get()
            ->map(fn (Payment $payment) => [
                'id' => $payment->id,
                'ticket' => $payment->parking_ticket_id,
                'driver_name' => $payment->parkingTicket?->driver?->driver_name ?? 'Unknown',
                'vehicle_plate' => $payment->parkingTicket?->vehicle_plate ?? 'N/A',
                'amount' => 'PHP '.number_format((float) $payment->amount, 2),
                'payment_method' => $payment->payment_method ? ucfirst(str_replace('_', ' ', $payment->payment_method)) : 'Not recorded',
                'payment_status' => $payment->payment_status,
                'paid_at' => $payment->paid_at?->format('Y-m-d H:i') ?? 'Not paid',
            ])->all();

        return $this->render('Payments', 'Payment records generated when parking tickets are checked out.', [
            ['key' => 'ticket', 'label' => 'Ticket'],
            ['key' => 'driver_name', 'label' => 'Driver'],
            ['key' => 'vehicle_plate', 'label' => 'Vehicle plate'],
            ['key' => 'amount', 'label' => 'Amount'],
            ['key' => 'payment_method', 'label' => 'Method'],
            ['key' => 'payment_status', 'label' => 'Payment status'],
            ['key' => 'paid_at', 'label' => 'Paid at'],
        ], $rows, null, true);
    }

    public function reservations(): Response
    {
        $rows = Reservation::with(['driver', 'parkingSlot.parkingZone'])
            ->latest('starts_at')
            ->get()
            ->map(fn (Reservation $reservation) => [
                'id' => $reservation->id,
                'driver_name' => $reservation->driver?->driver_name ?? 'Unknown',
                'vehicle_plate' => $reservation->driver?->vehicle_plate ?? 'N/A',
                'zone_name' => $reservation->parkingSlot?->parkingZone?->zone_name ?? 'Unassigned',
                'slot_number' => $reservation->parkingSlot?->slot_number ?? 'N/A',
                'starts_at' => $reservation->starts_at->format('Y-m-d H:i'),
                'ends_at' => $reservation->ends_at->format('Y-m-d H:i'),
                'status' => $reservation->status,
            ])->all();

        return $this->render('Reservations', 'Booked parking spaces and their reservation windows.', [
            ['key' => 'driver_name', 'label' => 'Driver'],
            ['key' => 'vehicle_plate', 'label' => 'Vehicle plate'],
            ['key' => 'zone_name', 'label' => 'Floor'],
            ['key' => 'slot_number', 'label' => 'Slot'],
            ['key' => 'starts_at', 'label' => 'From'],
            ['key' => 'ends_at', 'label' => 'Until'],
            ['key' => 'status', 'label' => 'Status'],
        ], $rows, ['label' => 'Reserve a slot', 'href' => '/parking/reservations/create'], false, true);
    }

    private function render(
        string $title,
        string $description,
        array $columns,
        array $rows,
        ?array $action = null,
        bool $paymentActions = false,
        bool $reservationActions = false,
    ): Response
    {
        return Inertia::render('parking/data', [
            'title' => $title,
            'description' => $description,
            'columns' => $columns,
            'rows' => $rows,
            'action' => $action,
            'paymentActions' => $paymentActions,
            'reservationActions' => $reservationActions,
        ]);
    }
}