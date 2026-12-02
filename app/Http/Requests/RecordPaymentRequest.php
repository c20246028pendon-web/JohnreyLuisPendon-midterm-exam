<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordPaymentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'payment_method' => [
                'required',
                Rule::in(['cash', 'gcash', 'bank_transfer']),
            ],
        ];
    }
}
