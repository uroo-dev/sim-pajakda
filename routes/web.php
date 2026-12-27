<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'login'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'loginProses'])->middleware('throttle:login')->name('login.store');
});

Route::middleware(['auth', 'account.active'])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    Route::post('/logout', [AuthenticatedSessionController::class, 'logout'])->name('logout');
});
