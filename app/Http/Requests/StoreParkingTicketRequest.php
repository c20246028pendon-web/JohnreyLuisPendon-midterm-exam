<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreParkingTicketRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'driver_name' => ['required', 'string', 'max:255'],
            'vehicle_plate' => ['required', 'string', 'max:30'],
            'slot_id' => [
                'required',
                'integer',
                Rule::exists('parking_slots', 'id')->where('status', 'available'),
            ],
            'entry_time' => [
                'required',
                'date_format:m/d/Y H:i',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value)) {
                        return;
                    }

                    $year = substr($value, 6, 4);
                    if (strlen($year) === 4 && (int) $year !== now()->year) {
                        $fail('Entry date must be within the current year.');
                    }
                },
                'before_or_equal:now',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'entry_time.before_or_equal' => 'Entry time cannot be in the future.',
        ];
    }
}
