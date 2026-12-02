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
    public function exportReport()
    {
        $activeCount = ParkingTicket::where('status', 'active')->count();
        $totalFees = Payment::sum('amount');
        $ticketCount = ParkingTicket::count();

        $filename = 'parking-report-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($activeCount, $ticketCount, $totalFees): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                return;
            }

            fprintf($output, "\xEF\xBB\xBF");
            fputcsv($output, ['PARKING REPORT']);
            fputcsv($output, ['Generated at', now()->format('Y-m-d H:i:s')]);
            fputcsv($output, ['Tickets on record', $ticketCount]);
            fputcsv($output, ['Active vehicles', $activeCount]);
            fputcsv($output, ['Total fees', 'PHP '.number_format($totalFees, 2)]);
            fputcsv($output, []);
            fputcsv($output, [
                'Ticket ID',
                'Driver',
                'Vehicle plate',
                'Zone',
                'Slot',
                'Entry time',
                'Exit time',
                'Total hours',
                'Fee',
                'Status',
            ]);

            ParkingTicket::query()
                ->select(['id', 'driver_id', 'parking_slot_id', 'entry_time', 'exit_time', 'total_hours', 'status'])
                ->with([
                    'driver:id,driver_name,vehicle_plate',
                    'parkingSlot:id,parking_zone_id,slot_number',
                    'parkingSlot.parkingZone:id,zone_name',
                    'payments:parking_ticket_id,amount',
                ])
                ->latest()
                ->chunkById(500, function ($tickets) use ($output): void {
                    foreach ($tickets as $ticket) {
                        fputcsv($output, [
                            $ticket->id,
                            $ticket->driver?->driver_name ?? 'Unknown',
                            $ticket->vehicle_plate,
                            $ticket->parkingSlot?->parkingZone?->zone_name ?? 'Unassigned',
                            $ticket->parkingSlot?->slot_number ?? 'N/A',
                            $ticket->entry_time?->format('m/d/Y H:i') ?? 'N/A',
                            $ticket->exit_time?->format('m/d/Y H:i') ?? 'Not checked out',
                            (string) $ticket->total_hours,
                            number_format((float) $ticket->total_fee, 2),
                            $ticket->status,
                        ]);
                    }
                });

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function drivers(): Response
    {
        $rows = Driver::withCount('parkingTickets')
            ->select(['id', 'driver_name', 'vehicle_plate', 'phone_number', 'email'])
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
            ->select(['id', 'zone_name', 'hourly_rate', 'description'])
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
        $rows = ParkingSlot::with([
            'parkingZone:id,zone_name',
            'reservations' => fn ($query) => $query
            ->select(['id', 'parking_slot_id', 'starts_at', 'ends_at', 'status'])
            ->confirmed()
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>', now())])
            ->select(['id', 'parking_zone_id', 'slot_number', 'status'])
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
        $rows = ParkingTicket::query()
            ->select(['id', 'driver_id', 'parking_slot_id', 'entry_time', 'exit_time', 'total_hours', 'status'])
            ->with([
                'driver:id,driver_name,vehicle_plate',
                'parkingSlot:id,parking_zone_id,slot_number',
                'parkingSlot.parkingZone:id,zone_name',
                'payments:parking_ticket_id,amount',
            ])
            ->latest()
            ->get()
            ->map(fn (ParkingTicket $ticket) => [
                'id' => $ticket->id,
                'driver_name' => $ticket->driver?->driver_name ?? 'Unknown',
                'vehicle_plate' => $ticket->vehicle_plate,
                'zone_name' => $ticket->parkingSlot?->parkingZone?->zone_name ?? 'Unassigned',
                'slot_number' => $ticket->parkingSlot?->slot_number ?? 'N/A',
                'entry_time' => $ticket->entry_time?->format('m/d/Y H:i') ?? 'N/A',
                'exit_time' => $ticket->exit_time?->format('m/d/Y H:i') ?? 'Not checked out',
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
        $rows = Payment::query()
            ->select(['id', 'parking_ticket_id', 'amount', 'payment_method', 'payment_status', 'paid_at'])
            ->with([
                'parkingTicket:id,driver_id,parking_slot_id',
                'parkingTicket.driver:id,driver_name,vehicle_plate',
                'parkingTicket.parkingSlot:id,parking_zone_id,slot_number',
                'parkingTicket.parkingSlot.parkingZone:id,zone_name',
            ])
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
        $rows = Reservation::query()
            ->select(['id', 'driver_id', 'parking_slot_id', 'starts_at', 'ends_at', 'status'])
            ->with([
                'driver:id,driver_name,vehicle_plate',
                'parkingSlot:id,parking_zone_id,slot_number',
                'parkingSlot.parkingZone:id,zone_name',
            ])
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