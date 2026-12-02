<?php

use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\RentalController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('rentals', [RentalController::class, 'index']);
    Route::post('rentals', [RentalController::class, 'store']);
    Route::get('rentals/{rental}', [RentalController::class, 'show']);
    Route::patch('rentals/{rental}/return', [RentalController::class, 'return']);

    Route::get('dashboard/summary', DashboardController::class);
});