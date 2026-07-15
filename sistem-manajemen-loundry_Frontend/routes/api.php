<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Public catalog routes
Route::get('/services', [ServiceController::class, 'index']);
Route::get('/services/{id}', [ServiceController::class, 'show']);
Route::get('/settings', [SettingController::class, 'index']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // General transaction routes (Accessible by all roles)
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{id}', [OrderController::class, 'show']);
    Route::get('/orders/{id}/qrcode', [OrderController::class, 'qrCode']);
    Route::get('/payments/history/{order_id}', [PaymentController::class, 'history']);

    // Services CRUD & Order/Payment/Dashboard/Reports Management (Admin & Kasir)
    Route::middleware('role:admin,kasir')->group(function () {
        Route::post('/services', [ServiceController::class, 'store']);
        Route::put('/services/{id}', [ServiceController::class, 'update']);
        Route::delete('/services/{id}', [ServiceController::class, 'destroy']);
        
        // Orders write & status
        Route::post('/orders', [OrderController::class, 'store']);
        Route::patch('/orders/{id}/status', [OrderController::class, 'updateStatus']);
        
        // Payments input
        Route::post('/payments', [PaymentController::class, 'store']);

        // Dashboard summary & top services
        Route::get('/dashboard/summary', [DashboardController::class, 'summary']);
        Route::get('/dashboard/top-services', [DashboardController::class, 'topServices']);

        // Reports
        Route::get('/reports/revenue', [ReportController::class, 'revenue']);
        Route::get('/reports/revenue/export-excel', [ReportController::class, 'exportExcel']);
        Route::get('/reports/revenue/export-pdf', [ReportController::class, 'exportPdf']);
    });

    // Stock Management Read (Admin & Kasir)
    Route::middleware('role:admin,kasir')->group(function () {
        Route::get('/stock', [StockController::class, 'index']);
        Route::get('/stock/low', [StockController::class, 'low']);
        Route::get('/stock/{id}', [StockController::class, 'show']);
        Route::get('/stock/{id}/movements', [StockController::class, 'movements']);
        Route::get('/users', [UserController::class, 'index']);
    });

    // Stock Management Write (Admin only)
    Route::middleware('role:admin')->group(function () {
        Route::post('/stock', [StockController::class, 'store']);
        Route::put('/stock/{id}', [StockController::class, 'update']);
        Route::delete('/stock/{id}', [StockController::class, 'destroy']);
        Route::post('/stock/{id}/adjust', [StockController::class, 'adjust']);
        
        // Settings update
        Route::put('/settings', [SettingController::class, 'update']);

        // User management write
        Route::post('/users', [UserController::class, 'store']);
        Route::get('/users/{id}', [UserController::class, 'show']);
        Route::put('/users/{id}', [UserController::class, 'update']);
        Route::delete('/users/{id}', [UserController::class, 'destroy']);
    });
});
