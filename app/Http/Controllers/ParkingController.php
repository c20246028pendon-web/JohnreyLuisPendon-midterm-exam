<?php

namespace App\Http\Controllers;

use App\Models\ParkingTicket;
use App\Models\ParkingSlot;
use App\Http\Requests\StoreParkingTicketRequest;
use App\Services\ParkingTicketService;
use LogicException;
use Illuminate\View\View;

class ParkingController extends Controller
{
    public function __construct(
        protected readonly ParkingTicketService $parkingTicketService,
    ) {}

    public function index(): View
    {
        return view('parking.index', [
            'tickets' => ParkingTicket::query()
                ->select(['id', 'driver_id', 'parking_slot_id', 'entry_time', 'exit_time', 'total_hours', 'status'])
                ->with([
                    'driver:id,driver_name,vehicle_plate',
                    'parkingSlot:id,parking_zone_id,slot_number',
                    'parkingSlot.parkingZone:id,zone_name,hourly_rate',
                    'payments:parking_ticket_id,amount',
                ])
                ->latest()
                ->get(),
            'slots' => ParkingSlot::with([
                    'parkingZone:id,zone_name,hourly_rate',
                ])
                ->select(['id', 'parking_zone_id', 'slot_number', 'status'])
                ->where('status', 'available')
                ->whereDoesntHave('reservations', fn ($query) => $query
                    ->where('status', 'confirmed')
                    ->where('starts_at', '<=', now())
                    ->where('ends_at', '>', now()))
                ->orderBy('parking_zone_id')
                ->orderBy('slot_number')
                ->get(),
        ]);
    }

    public function store(StoreParkingTicketRequest $request)
    {
        $validated = $request->validated();

        try {
            $ticket = $this->parkingTicketService->createTicket($validated);
        } catch (LogicException $exception) {
            return back()->withInput()->withErrors(['slot_id' => $exception->getMessage()]);
        }

        return redirect()->route('parking.index')->with('success', 'Parking ticket created for '.$ticket->vehicle_plate.'.');
    }

    public function checkout(ParkingTicket $parkingTicket)
    {
        try {
            $this->parkingTicketService->completeTicket($parkingTicket, now());
        } catch (LogicException $exception) {
            return back()->withErrors(['ticket' => $exception->getMessage()]);
        }

        return back()->with('success', 'Parking ticket closed successfully.');
    }
}
