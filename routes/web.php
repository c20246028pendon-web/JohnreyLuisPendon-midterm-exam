<?php

use App\Http\Controllers\ParkingController;
use App\Http\Controllers\ParkingDataController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReservationController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::get('/parking', [ParkingController::class, 'index'])->name('parking.index');
Route::post('/parking', [ParkingController::class, 'store'])->name('parking.store');
Route::post('/parking/{parkingTicket}/checkout', [ParkingController::class, 'checkout'])->name('parking.checkout');

Route::middleware(['auth'])->group(function () {
    Route::post('parking/payments/{payment}/record', [PaymentController::class, 'record'])->name('parking.payments.record');
    Route::get('parking/reservations', [ParkingDataController::class, 'reservations'])->name('parking.reservations');
    Route::get('parking/reservations/create', [ReservationController::class, 'create'])->name('parking.reservations.create');
    Route::post('parking/reservations', [ReservationController::class, 'store'])->name('parking.reservations.store');
    Route::patch('parking/reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('parking.reservations.cancel');
    Route::get('parking/drivers', [ParkingDataController::class, 'drivers'])->name('parking.drivers');
    Route::get('parking/zones', [ParkingDataController::class, 'zones'])->name('parking.zones');
    Route::get('parking/slots', [ParkingDataController::class, 'slots'])->name('parking.slots');
    Route::get('parking/tickets', [ParkingDataController::class, 'tickets'])->name('parking.tickets');
    Route::get('parking/payments', [ParkingDataController::class, 'payments'])->name('parking.payments');
    Route::get('parking/reports/export', [ParkingDataController::class, 'exportReport'])->name('parking.reports.export');

    Route::get('dashboard', function () {
        $tickets = \App\Models\ParkingTicket::query()
            ->select(['id', 'driver_id', 'parking_slot_id', 'entry_time', 'exit_time', 'total_hours', 'status'])
            ->with([
                'driver:id,driver_name,vehicle_plate',
                'parkingSlot:id,parking_zone_id,slot_number',
                'parkingSlot.parkingZone:id,zone_name',
                'payments:parking_ticket_id,amount',
            ])
            ->latest()
            ->get()
            ->map(fn ($ticket) => [
                'id' => $ticket->id,
                'driver_name' => $ticket->driver?->driver_name ?? 'Unknown',
                'vehicle_plate' => $ticket->vehicle_plate,
                'zone_name' => $ticket->parkingSlot?->parkingZone?->zone_name ?? 'Unassigned',
                'slot_number' => $ticket->parkingSlot?->slot_number ?? 'N/A',
                'entry_time' => $ticket->entry_time?->format('m/d/Y H:i') ?? 'N/A',
                'total_fee' => $ticket->total_fee,
                'status' => $ticket->status,
            ]);

        return Inertia::render('dashboard', ['tickets' => $tickets]);
    })->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
