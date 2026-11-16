<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use LogicException;

class PaymentController extends Controller
{
    public function record(Request $request, Payment $payment)
    {
        $validated = $request->validate([
            'payment_method' => ['required', Rule::in(['cash', 'gcash', 'bank_transfer'])],
        ]);

        try {
            DB::transaction(function () use ($payment, $validated): void {
                $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

                if ($payment->payment_status === 'paid') {
                    throw new LogicException('This payment has already been recorded as paid.');
                }

                if ($payment->parkingTicket()->where('status', 'completed')->doesntExist()) {
                    throw new LogicException('Only checked-out parking tickets can be paid.');
                }

                $payment->update([
                    'payment_method' => $validated['payment_method'],
                    'payment_status' => 'paid',
                    'paid_at' => now(),
                ]);
            });
        } catch (LogicException $exception) {
            return back()->withErrors(['payment' => $exception->getMessage()]);
        }

        return back()->with('success', 'Payment recorded successfully.');
    }
}