<?php

use App\Http\Controllers\Api\App\AssistantController;
use App\Http\Controllers\Api\App\AuthController;
use App\Http\Controllers\Api\App\MediaController;
use App\Http\Controllers\Api\App\OrderController;
use App\Http\Controllers\Api\App\SaleController;
use App\Http\Controllers\Api\App\ShipmentController;
use App\Http\Controllers\Api\App\StockController;
use App\Http\Controllers\Api\App\SummaryController;
use App\Http\Controllers\Admin\SystemStatusController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::middleware(['auth', 'admin.access'])->prefix('system')->group(function () {
    Route::get('/status', [SystemStatusController::class, 'status']);
    Route::post('/verify', [SystemStatusController::class, 'verify']);
});

Route::prefix('app')->group(function () {
    Route::get('/media/{path}', [MediaController::class, 'show'])->where('path', '.*');

    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware(['auth:sanctum', 'api.admin'])->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::get('/summary', [SummaryController::class, 'index']);

        Route::get('/sales', [SaleController::class, 'index']);

        Route::get('/orders', [OrderController::class, 'index']);
        Route::get('/orders/{order}', [OrderController::class, 'show']);
        Route::post('/orders/{order}/pack', [OrderController::class, 'pack']);
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel']);

        Route::get('/shipments', [ShipmentController::class, 'index']);
        Route::patch('/shipments/{shipment}', [ShipmentController::class, 'update']);

        Route::get('/stock', [StockController::class, 'index']);
        Route::get('/stock/{product}', [StockController::class, 'show']);

        Route::post('/assistant/chat', [AssistantController::class, 'chat']);
    });
});
