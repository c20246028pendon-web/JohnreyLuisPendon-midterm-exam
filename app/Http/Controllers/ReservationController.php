<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\ParkingSlot;
use App\Models\Reservation;
use App\Http\Requests\StoreReservationRequest;
use Illuminate\Support\Facades\DB;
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

        $slots = ParkingSlot::with([
                'parkingZone:id,zone_name,hourly_rate',
            ])
            ->select(['id', 'parking_zone_id', 'slot_number', 'status'])
            ->where('status', 'available')
            ->whereDoesntHave('reservations', fn ($query) => $query
                ->overlapping($defaultStart, $defaultEnd))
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

    public function store(StoreReservationRequest $request)
    {
        $validated = $request->validated();

        $reservation = DB::transaction(function () use ($validated): Reservation {
            $slot = ParkingSlot::query()->lockForUpdate()->findOrFail($validated['parking_slot_id']);
            if ($slot->status !== 'available') {
                throw ValidationException::withMessages(['parking_slot_id' => 'That slot is no longer available.']);
            }

            $overlaps = Reservation::query()
                ->where('parking_slot_id', $slot->id)
                ->overlapping($validated['starts_at'], $validated['ends_at'])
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