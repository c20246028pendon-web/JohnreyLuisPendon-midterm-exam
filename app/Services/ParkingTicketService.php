<?php

namespace App\Services;

use App\Models\Driver;
use App\Models\ParkingSlot;
use App\Models\ParkingTicket;
use Carbon\Carbon;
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
        $slot = ParkingSlot::findOrFail($payload['slot_id'] ?? $payload['parking_slot_id'] ?? null);

        if ($slot->status !== 'available') {
            throw new LogicException('The selected parking slot is not available.');
        }

        $driverName = trim((string) ($payload['driver_name'] ?? ''));
        if ($driverName === '') {
            throw new InvalidArgumentException('Driver name is required.');
        }

        $driver = Driver::firstOrCreate(
            ['driver_name' => $driverName],
            ['phone_number' => $payload['phone_number'] ?? null, 'email' => $payload['email'] ?? null]
        );

        $entryTime = Carbon::parse($payload['entry_time'] ?? now());
        $vehiclePlate = $this->normalizeVehiclePlate((string) ($payload['vehicle_plate'] ?? ''));

        if ($vehiclePlate === '') {
            throw new InvalidArgumentException('Vehicle plate is required.');
        }

        $ticket = ParkingTicket::create([
            'driver_id' => $driver->id,
            'parking_slot_id' => $slot->id,
            'vehicle_plate' => $vehiclePlate,
            'entry_time' => $entryTime,
            'exit_time' => $payload['exit_time'] ?? null,
            'total_hours' => 0,
            'total_fee' => 0,
            'payment_status' => 'pending',
            'status' => 'active',
        ]);

        $slot->update(['status' => 'occupied']);

        return $ticket;
    }

    public function completeTicket(ParkingTicket $ticket, string|\DateTimeInterface|null $exitTime = null): ParkingTicket
    {
        $exit = Carbon::parse($exitTime ?? now());
        $hours = $this->calculateHours($ticket->entry_time, $exit);
        $rate = (float) ($ticket->parkingSlot?->parkingZone?->hourly_rate ?? 0);

        $ticket->exit_time = $exit;
        $ticket->total_hours = $hours;
        $ticket->total_fee = $this->calculateFee($hours, $rate);
        $ticket->payment_status = 'pending';
        $ticket->status = 'completed';
        $ticket->save();

        if ($ticket->parkingSlot) {
            $ticket->parkingSlot->update(['status' => 'available']);
        }

        return $ticket;
    }
}
