<?php

use App\Http\Controllers\ApiTokenWebController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ReceiptScanController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
    Route::post('/demo-login', [AuthenticatedSessionController::class, 'demoLogin'])->name('demo.login');

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/receipts/scan', [ReceiptScanController::class, 'create'])->name('receipts.create');
    Route::post('/receipts/scan', [ReceiptScanController::class, 'scan'])->name('receipts.scan');
    Route::get('/receipts/review', [ReceiptScanController::class, 'review'])->name('receipts.review');

    Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
    Route::get('/expenses/export/csv', [ExpenseController::class, 'exportCsv'])->name('expenses.export.csv');

    Route::get('/api-access', [ApiTokenWebController::class, 'index'])->name('api-tokens.index');
    Route::post('/api-access/tokens', [ApiTokenWebController::class, 'store'])->name('api-tokens.store');
    Route::delete('/api-access/tokens/{tokenId}', [ApiTokenWebController::class, 'destroy'])->name('api-tokens.destroy');
});
