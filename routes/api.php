<?php

use App\Http\Controllers\Api\V1\AuthTokenController;
use App\Http\Controllers\Api\V1\ExpenseApiController;
use App\Http\Controllers\Api\V1\ReceiptScanApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public API token endpoint for mobile (Flutter) clients
    Route::post('/auth/token', [AuthTokenController::class, 'store']);

    // Protected Sanctum API V1 endpoints
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/receipts/scan', [ReceiptScanApiController::class, 'scan']);
        Route::get('/expenses', [ExpenseApiController::class, 'index']);
        Route::post('/expenses', [ExpenseApiController::class, 'store']);
        Route::get('/expenses/{expense}', [ExpenseApiController::class, 'show']);
        Route::delete('/auth/token', [AuthTokenController::class, 'destroy']);
    });
});
