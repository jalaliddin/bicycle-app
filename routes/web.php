<?php

use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\RentRouteController;
use App\Http\Controllers\Api\BookingController as ApiBookingController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::get('/', HomeController::class)->name('home');

Route::post('/api/bookings', [ApiBookingController::class, 'store'])->name('api.bookings.store');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('routes', [RentRouteController::class, 'index'])->name('routes.index');
        Route::post('routes', [RentRouteController::class, 'store'])->name('routes.store');
        Route::put('routes/{route}', [RentRouteController::class, 'update'])->name('routes.update');
        Route::delete('routes/{route}', [RentRouteController::class, 'destroy'])->name('routes.destroy');
        Route::post('routes/{route}/points', [RentRouteController::class, 'storePoint'])->name('routes.points.store');
        Route::delete('routes/{route}/points/{point}', [RentRouteController::class, 'destroyPoint'])->name('routes.points.destroy');
        Route::post('routes/{route}/prices', [RentRouteController::class, 'storePrice'])->name('routes.prices.store');
        Route::delete('routes/{route}/prices/{price}', [RentRouteController::class, 'destroyPrice'])->name('routes.prices.destroy');

        Route::get('bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
        Route::put('bookings/{booking}/status', [AdminBookingController::class, 'updateStatus'])->name('bookings.updateStatus');
    });
});

require __DIR__.'/settings.php';
