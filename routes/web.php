<?php

use App\Http\Controllers\ParkingController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::get('/parking', [ParkingController::class, 'index'])->name('parking.index');
Route::post('/parking', [ParkingController::class, 'store'])->name('parking.store');
Route::post('/parking/{parkingTicket}/checkout', [ParkingController::class, 'checkout'])->name('parking.checkout');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', function () {
        return Inertia::render('dashboard');
    })->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
