<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\RegistrationController;
use App\Http\Middleware\SupabaseAuth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::controller(AuthController::class)->group(function () {
    Route::get('/login', 'showLogin')->name('login');
    Route::get('/register', 'showRegister')->name('register');

    // Named prefixes keep each form's rate limit counter separate.
    Route::post('/login', 'login')->middleware('throttle:5,1,login');
    Route::post('/register', 'register')->middleware('throttle:5,1,register');
    Route::post('/logout', 'logout')->name('logout');
});

Route::middleware(SupabaseAuth::class)->group(function () {
    Route::post('/registrations', [RegistrationController::class, 'store'])
        ->middleware('throttle:10,1,booking')
        ->name('registrations.store');
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/realtime-token', [BookingController::class, 'realtimeToken'])->name('realtime.token');
});
