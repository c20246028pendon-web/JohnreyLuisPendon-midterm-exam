<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReservationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'driver_name' => ['required', 'string', 'max:255'],
            'vehicle_plate' => ['required', 'string', 'max:30'],
            'parking_slot_id' => [
                'required',
                'integer',
                Rule::exists('parking_slots', 'id')->where('status', 'available'),
            ],
            'starts_at' => ['required', 'date', 'after_or_equal:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ];
    }
}
