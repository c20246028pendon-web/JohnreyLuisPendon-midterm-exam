<?php

namespace App\Http\Controllers;

use App\Models\ParkingTicket;
use App\Services\ParkingTicketService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ParkingController extends Controller
{
    public function __construct(
        protected readonly ParkingTicketService $parkingTicketService,
    ) {}

    public function index(): View
    {
        return view('parking.index', [
            'tickets' => ParkingTicket::with(['driver', 'parkingSlot.parkingZone'])->latest()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'driver_name' => ['required', 'string'],
            'vehicle_plate' => ['required', 'string'],
            'slot_id' => ['required', 'integer', 'exists:parking_slots,id'],
            'entry_time' => ['required', 'date'],
        ]);

        $ticket = $this->parkingTicketService->createTicket($validated);

        return redirect()->route('parking.index')->with('success', 'Parking ticket created for '.$ticket->vehicle_plate.'.');
    }

    public function checkout(ParkingTicket $parkingTicket)
    {
        $this->parkingTicketService->completeTicket($parkingTicket, now());

        return redirect()->route('parking.index')->with('success', 'Parking ticket closed successfully.');
    }
}
