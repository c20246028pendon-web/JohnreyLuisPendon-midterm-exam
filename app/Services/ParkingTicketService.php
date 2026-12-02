<?php

namespace App\Services;

use App\Models\Driver;
use App\Models\ParkingSlot;
use App\Models\ParkingTicket;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

class ParkingTicketService
{
    public function normalizeVehiclePlate(string $plate): string
    {
        return strtoupper(trim($plate));
    }

    public function calculateHours(string|\DateTimeInterface $entryTime, string|\DateTimeInterface $exitTime): float
    {
        $entry = Carbon::parse($entryTime);
        $exit = Carbon::parse($exitTime);

        if ($exit->lessThan($entry)) {
            throw new InvalidArgumentException('Exit time must be later than the entry time.');
        }

        $minutes = $entry->diffInMinutes($exit, false);

        return round(max(0, $minutes / 60), 2);
    }

    public function calculateFee(float $hours, float $hourlyRate): float
    {
        if ($hours < 0 || $hourlyRate < 0) {
            throw new InvalidArgumentException('Hours and rate cannot be negative.');
        }

        return round($hours * $hourlyRate, 2);
    }

    public function createTicket(array $payload): ParkingTicket
    {
        return DB::transaction(function () use ($payload): ParkingTicket {
            $slot = ParkingSlot::query()
                ->lockForUpdate()
                ->findOrFail($payload['slot_id'] ?? $payload['parking_slot_id'] ?? null);

            if (strtolower($slot->status) !== 'available') {
                throw new LogicException('The selected parking slot is not available.');
            }

            $entryTime = Carbon::parse($payload['entry_time'] ?? now());
            $hasReservation = $slot->reservations()
                ->overlapping($entryTime, $entryTime->copy()->addSecond())
                ->exists();

            if ($hasReservation) {
                throw new LogicException('The selected parking slot is reserved for this time.');
            }

            $driverName = trim((string) ($payload['driver_name'] ?? ''));
            if ($driverName === '') {
                throw new InvalidArgumentException('Driver name is required.');
            }

            $vehiclePlate = $this->normalizeVehiclePlate((string) ($payload['vehicle_plate'] ?? ''));
            if ($vehiclePlate === '') {
                throw new InvalidArgumentException('Vehicle plate is required.');
            }

            $driver = Driver::firstOrCreate(
                ['vehicle_plate' => $vehiclePlate],
                ['driver_name' => $driverName]
            );

            $ticket = ParkingTicket::create([
                'driver_id' => $driver->id,
                'parking_slot_id' => $slot->id,
                'entry_time' => $entryTime,
                'total_hours' => 0,
                'status' => 'active',
            ]);

            $slot->update(['status' => 'occupied']);

            return $ticket->load(['driver', 'parkingSlot.parkingZone']);
        });
    }

    public function completeTicket(ParkingTicket $ticket, string|\DateTimeInterface|null $exitTime = null): ParkingTicket
    {
        return DB::transaction(function () use ($ticket, $exitTime): ParkingTicket {
            $ticket = ParkingTicket::query()
                ->lockForUpdate()
                ->with([
                    'parkingSlot:id,parking_zone_id,slot_number,status',
                    'parkingSlot.parkingZone:id,hourly_rate',
                ])
                ->findOrFail($ticket->id);

            if ($ticket->status !== 'active') {
                throw new LogicException('This parking ticket has already been checked out.');
            }

            $exit = Carbon::parse($exitTime ?? now());
            $hours = $this->calculateHours($ticket->entry_time, $exit);
            $rate = (float) ($ticket->parkingSlot?->parkingZone?->hourly_rate ?? 0);
            $fee = $this->calculateFee($hours, $rate);

            $ticket->exit_time = $exit;
            $ticket->total_hours = $hours;
            $ticket->status = 'completed';
            $ticket->save();
            $ticket->payments()->updateOrCreate([], [
                'amount' => $fee,
                'payment_status' => 'unpaid',
            ]);

            $ticket->parkingSlot?->update(['status' => 'available']);
            $ticket->unsetRelation('payments');

            return $ticket->load(['driver', 'parkingSlot.parkingZone', 'payments']);
        });
    }
}
