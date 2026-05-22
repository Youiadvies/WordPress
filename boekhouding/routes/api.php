<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BtwController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\TransactionController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/dashboard', [DashboardController::class, 'index']);

    Route::apiResource('contacts', ContactController::class);
    Route::apiResource('invoices', InvoiceController::class);
    Route::apiResource('transactions', TransactionController::class);

    Route::get('/btw', [BtwController::class, 'index']);
    Route::post('/btw/berekenen', [BtwController::class, 'berekenen']);
    Route::post('/btw/{btwPeriod}/indienen', [BtwController::class, 'indienen']);
});
