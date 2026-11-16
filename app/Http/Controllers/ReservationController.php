<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\ParkingSlot;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ReservationController extends Controller
{
    public function create(): Response
    {
        $minimumStart = now()->startOfMinute();
        $defaultStart = $minimumStart->copy()->addHour();
        $defaultEnd = $defaultStart->copy()->addHour();

        $slots = ParkingSlot::with('parkingZone')
            ->where('status', 'available')
            ->whereDoesntHave('reservations', fn ($query) => $query
                ->where('status', 'confirmed')
                ->where('starts_at', '<', $defaultEnd)
                ->where('ends_at', '>', $defaultStart))
            ->orderBy('parking_zone_id')
            ->orderBy('slot_number')
            ->get()
            ->map(fn (ParkingSlot $slot) => [
                'id' => $slot->id,
                'slot_number' => $slot->slot_number,
                'zone_name' => $slot->parkingZone?->zone_name ?? 'Unassigned',
                'hourly_rate' => (float) ($slot->parkingZone?->hourly_rate ?? 0),
            ])->all();

        return Inertia::render('parking/reservations/create', [
            'slots' => $slots,
            'defaultStart' => $defaultStart->format('Y-m-d\\TH:i'),
            'defaultEnd' => $defaultEnd->format('Y-m-d\\TH:i'),
            'minimumStart' => $minimumStart->format('Y-m-d\\TH:i'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'driver_name' => ['required', 'string', 'max:255'],
            'vehicle_plate' => ['required', 'string', 'max:30'],
            'parking_slot_id' => ['required', 'integer', Rule::exists('parking_slots', 'id')->where('status', 'available')],
            'starts_at' => ['required', 'date', 'after_or_equal:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ]);

        $reservation = DB::transaction(function () use ($validated): Reservation {
            $slot = ParkingSlot::query()->lockForUpdate()->findOrFail($validated['parking_slot_id']);
            if ($slot->status !== 'available') {
                throw ValidationException::withMessages(['parking_slot_id' => 'That slot is no longer available.']);
            }

            $overlaps = Reservation::query()
                ->where('parking_slot_id', $slot->id)
                ->where('status', 'confirmed')
                ->where('starts_at', '<', $validated['ends_at'])
                ->where('ends_at', '>', $validated['starts_at'])
                ->exists();

            if ($overlaps) {
                throw ValidationException::withMessages(['parking_slot_id' => 'That slot is already reserved during the selected time.']);
            }

            $plate = strtoupper(trim($validated['vehicle_plate']));
            $driver = Driver::firstOrCreate(
                ['vehicle_plate' => $plate],
                ['driver_name' => trim($validated['driver_name'])]
            );

            return Reservation::create([
                'driver_id' => $driver->id,
                'parking_slot_id' => $slot->id,
                'starts_at' => $validated['starts_at'],
                'ends_at' => $validated['ends_at'],
                'status' => 'confirmed',
            ]);
        });

        return redirect()->route('parking.reservations')->with('success', 'Parking slot reserved successfully.');
    }

    public function cancel(Reservation $reservation)
    {
        if ($reservation->status !== 'confirmed') {
            return back()->withErrors(['reservation' => 'Only confirmed reservations can be cancelled.']);
        }

        $reservation->update(['status' => 'cancelled']);

        return back()->with('success', 'Reservation cancelled.');
    }
}