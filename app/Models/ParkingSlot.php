<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class ParkingSlot extends Model
{
    use HasFactory;

    protected $fillable = [
        'parking_zone_id',
        'slot_number',
        'hourly_rate',
        'status',
    ];

    public function parkingZone(): BelongsTo
    {
        return $this->belongsTo(ParkingZone::class);
    }

    public function parkingTickets(): HasMany
    {
        return $this->hasMany(ParkingTicket::class, 'parking_slot_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->whereRaw('LOWER(status) = ?', ['available']);
    }
}
