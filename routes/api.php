<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ItemController;
use App\Http\Controllers\Api\RentalController;
use App\Http\Controllers\Api\RenterController;
use Illuminate\Support\Facades\Route;

// Publik
Route::post('auth/register', [AuthController::class, 'register']);
Route::post('auth/login', [AuthController::class, 'login']);

// Wajib login (belum login => 401)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);

    // Semua role boleh membaca katalog
    Route::apiResource('categories', CategoryController::class)->only(['index', 'show']);
    Route::apiResource('items', ItemController::class)->only(['index', 'show']);

    // Rental: semua role; customer dibatasi ke data miliknya di dalam controller
    Route::get('rentals', [RentalController::class, 'index']);
    Route::post('rentals', [RentalController::class, 'store']);
    Route::get('rentals/{rental}', [RentalController::class, 'show']);

    // Admin saja (role lain => 403)
    Route::middleware('role:admin')->group(function () {
        Route::apiResource('categories', CategoryController::class)->except(['index', 'show']);
        Route::apiResource('items', ItemController::class)->except(['index', 'show']);
    });

    // Admin dan petugas
    Route::middleware('role:admin,petugas')->group(function () {
        Route::get('dashboard/summary', [DashboardController::class, 'summary']);
        Route::apiResource('renters', RenterController::class);
        Route::patch('rentals/{rental}/return', [RentalController::class, 'return']);
    });
});
