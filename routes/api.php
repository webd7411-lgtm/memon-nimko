<?php

use App\Http\Controllers\Api\OrderBookerApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Order Booker Mobile App APIs (Flutter + Offline Sync + Live GPS)
Route::prefix('booker')->group(function () {
    Route::post('/login', [OrderBookerApiController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [OrderBookerApiController::class, 'logout']);
        Route::get('/me', [OrderBookerApiController::class, 'me']);
        Route::get('/sync-data', [OrderBookerApiController::class, 'syncData']);
        Route::get('/dashboard', [OrderBookerApiController::class, 'dashboard']);
        Route::get('/bookings', [OrderBookerApiController::class, 'bookings']);
        Route::post('/bookings', [OrderBookerApiController::class, 'storeBooking']);
        Route::post('/bookings/sync', [OrderBookerApiController::class, 'syncBookings']);
        Route::post('/location', [OrderBookerApiController::class, 'updateLocation']);
    });
});
