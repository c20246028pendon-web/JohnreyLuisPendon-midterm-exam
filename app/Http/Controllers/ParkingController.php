<?php

namespace App\Http\Controllers;

use App\Models\ParkingTicket;
use App\Models\ParkingSlot;
use App\Services\ParkingTicketService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
            'tickets' => ParkingTicket::with(['driver', 'parkingSlot.parkingZone'])->latest()->get(),
            'slots' => ParkingSlot::with('parkingZone')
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

    public function store(Request $request)
    {
        $validated = $request->validate([
            'driver_name' => ['required', 'string', 'max:255'],
            'vehicle_plate' => ['required', 'string', 'max:30'],
            'slot_id' => ['required', 'integer', Rule::exists('parking_slots', 'id')->where('status', 'available')],
            'entry_time' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:now'],
        ], [
            'entry_time.after_or_equal' => 'Entry date must be today.',
            'entry_time.before_or_equal' => 'Entry time cannot be in the future.',
        ]);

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
