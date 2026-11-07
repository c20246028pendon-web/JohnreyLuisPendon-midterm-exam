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
        'vehicle_plate',
        'entry_time',
        'exit_time',
        'total_hours',
        'total_fee',
        'payment_status',
        'status',
    ];

    protected $casts = [
        'entry_time' => 'datetime',
        'exit_time' => 'datetime',
        'total_hours' => 'decimal:2',
        'total_fee' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $ticket): void {
            $ticket->vehicle_plate = strtoupper(trim((string) $ticket->vehicle_plate));
        });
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
        return $this->hasMany(Payment::class, 'ticket_id');
    }
}
