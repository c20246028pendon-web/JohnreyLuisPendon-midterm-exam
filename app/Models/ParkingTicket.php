<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ParkingTicket extends Model
{
    use HasFactory;

    protected $fillable = [
        'driver_id',
        'parking_slot_id',
        'entry_time',
        'exit_time',
        'total_hours',
        'status',
    ];

    protected $casts = [
        'entry_time' => 'datetime',
        'exit_time' => 'datetime',
        'total_hours' => 'decimal:2',
    ];

    public function getVehiclePlateAttribute(): string
    {
        return (string) ($this->driver?->vehicle_plate ?? '');
    }

    public function getTotalFeeAttribute(): float
    {
        $payment = $this->relationLoaded('payments') ? $this->payments->first() : $this->payments()->first();

        return (float) ($payment?->amount ?? 0);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function parkingSlot(): BelongsTo
    {
        return $this->belongsTo(ParkingSlot::class, 'parking_slot_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'parking_ticket_id');
    }
}
