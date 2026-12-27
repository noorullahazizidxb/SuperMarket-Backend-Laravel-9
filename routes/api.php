<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\LoanController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SaleController;
use App\Http\Controllers\Api\SalesmanController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\SupplierBillController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');
    // Public: the sign-in screen needs the theme and logo.
    Route::get('settings', [SettingController::class, 'show']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::post('auth/profile', [AuthController::class, 'updateProfile']);

        Route::middleware('can:manage-appearance')->group(function () {
            Route::put('settings/theme', [SettingController::class, 'updateTheme']);
            Route::post('settings/logo', [SettingController::class, 'updateLogo']);
            Route::delete('settings/logo', [SettingController::class, 'destroyLogo']);
        });

        Route::get('products/low-stock', [ProductController::class, 'lowStock']);
        Route::get('products/lookup', [ProductController::class, 'lookup']);
        Route::get('products/{product}/barcode', [ProductController::class, 'barcode']);
        Route::apiResource('products', ProductController::class);

        Route::apiResource('customers', CustomerController::class);
        Route::apiResource('companies', CompanyController::class);
        Route::apiResource('salesmen', SalesmanController::class)->parameters(['salesmen' => 'salesman']);
        Route::apiResource('accounts', AccountController::class)->except('show');
        Route::apiResource('expenses', ExpenseController::class)->except('show');
        Route::apiResource('users', UserController::class)->except('show')->middleware('can:manage,App\Models\User');

        Route::apiResource('supplier-bills', SupplierBillController::class)->except('destroy');
        Route::put('stock-batches/{batch}', [SupplierBillController::class, 'updateBatch']);
        Route::delete('stock-batches/{batch}', [SupplierBillController::class, 'destroyBatch']);

        Route::get('sales', [SaleController::class, 'index']);
        Route::post('sales', [SaleController::class, 'store']);
        Route::put('sales/{sale}', [SaleController::class, 'update']);
        Route::get('sales/{sale}/receipt', [SaleController::class, 'receipt']);

        Route::get('loans', [LoanController::class, 'index']);
        Route::post('loans', [LoanController::class, 'store']);
        Route::put('loans/{loan}', [LoanController::class, 'update']);
        Route::delete('loans/{loan}', [LoanController::class, 'destroy']);
        Route::post('loans/{loan}/pay', [LoanController::class, 'pay']);
        Route::get('loans/{loan}/receipt', [LoanController::class, 'receipt']);

        Route::get('dashboard', DashboardController::class);
        Route::get('reports/sales', [ReportController::class, 'sales']);
        Route::get('reports/inventory', [ReportController::class, 'inventory']);
        Route::get('reports/low-stock', [ReportController::class, 'lowStock']);
        Route::get('reports/labels', [ReportController::class, 'labels']);
    });
});
