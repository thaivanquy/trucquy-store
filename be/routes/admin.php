<?php

use App\Http\Controllers\Api\Admin\AuthController;
use App\Http\Controllers\Api\Admin\CategoryController;
use App\Http\Controllers\Api\Admin\CommonDataController;
use App\Http\Controllers\Api\Admin\CustomerController;
use App\Http\Controllers\Api\Admin\CustomerDebtController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\InventoryController;
use App\Http\Controllers\Api\Admin\NotificationController;
use App\Http\Controllers\Api\Admin\OrderController;
use App\Http\Controllers\Api\Admin\PosController;
use App\Http\Controllers\Api\Admin\ProductController;
use App\Http\Controllers\Api\Admin\PurchaseController;
use App\Http\Controllers\Api\Admin\SettingController;
use App\Http\Controllers\Api\Admin\StaffController;
use App\Http\Controllers\Api\Admin\SupplierController;
use App\Http\Controllers\Api\Admin\SupplierDebtController;
use App\Http\Controllers\Api\Admin\UnitController;
use App\Http\Middleware\Admin\AuthenticateAdminToken;
use App\Http\Middleware\Admin\RequireAdminRole;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware(AuthenticateAdminToken::class)->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/refresh', [AuthController::class, 'refresh']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/change-password', [AuthController::class, 'changePassword']);
    });
});

Route::middleware(AuthenticateAdminToken::class)->group(function () {
    // Routes accessible by both admin and POS staff
    Route::get('provinces', [CommonDataController::class, 'getProvinces']);
    Route::get('provinces/{province}/wards', [CommonDataController::class, 'getWards']);
    Route::get('banks', [CommonDataController::class, 'getBanks']);
    Route::get('settings', [SettingController::class, 'index']);

    Route::prefix('pos')->group(function () {
        Route::get('products', [PosController::class, 'products']);
        Route::get('categories', [PosController::class, 'categories']);
        Route::get('customers', [PosController::class, 'customers']);
        Route::post('customers', [PosController::class, 'storeCustomer']);
    });

    Route::apiResource('orders', OrderController::class)->only(['index', 'show', 'store']);

    // Admin-only routes
    Route::middleware(RequireAdminRole::class)->group(function () {
        Route::get('dashboard/stats', [DashboardController::class, 'stats']);

        Route::prefix('notifications')->group(function () {
            Route::get('/', [NotificationController::class, 'index']);
            Route::post('/read', [NotificationController::class, 'markAsRead']);
            Route::post('/read-all', [NotificationController::class, 'markAllAsRead']);
        });

        Route::patch('staff/{staff}/toggle-status', [StaffController::class, 'toggleStatus']);
        Route::apiResource('staff', StaffController::class);

        Route::get('categories/stats', [CategoryController::class, 'stats']);
        Route::patch('categories/reorder', [CategoryController::class, 'reorder']);
        Route::patch('categories/{category}/toggle-status', [CategoryController::class, 'toggleStatus']);
        Route::apiResource('categories', CategoryController::class);

        Route::get('products/stats', [ProductController::class, 'stats']);
        Route::patch('products/reorder', [ProductController::class, 'reorder']);
        Route::patch('products/{product}/toggle-status', [ProductController::class, 'toggleStatus']);
        Route::apiResource('products', ProductController::class);

        Route::prefix('inventories')->group(function () {
            Route::get('stats', [InventoryController::class, 'stats']);
            Route::get('/', [InventoryController::class, 'index']);
            Route::get('{inventory}', [InventoryController::class, 'show']);
            Route::patch('{inventory}', [InventoryController::class, 'update']);
        });

        Route::patch('suppliers/{supplier}/toggle-status', [SupplierController::class, 'toggleStatus']);
        Route::apiResource('suppliers', SupplierController::class);

        Route::prefix('supplier-debts')->group(function () {
            Route::get('stats', [SupplierDebtController::class, 'stats']);
            Route::get('/', [SupplierDebtController::class, 'index']);
            Route::get('{supplier}', [SupplierDebtController::class, 'show']);
            Route::post('{supplier}/pay', [SupplierDebtController::class, 'pay']);
        });

        Route::get('customers/stats', [CustomerController::class, 'stats']);
        Route::patch('customers/{customer}/toggle-status', [CustomerController::class, 'toggleStatus']);
        Route::apiResource('customers', CustomerController::class);

        Route::get('customer-debts/stats', [CustomerDebtController::class, 'stats']);
        Route::post('customer-debts/{customerDebt}/pay', [CustomerDebtController::class, 'pay']);
        Route::post('customer-debts/{customerDebt}/cancel', [CustomerDebtController::class, 'cancel']);
        Route::apiResource('customer-debts', CustomerDebtController::class)->only(['index', 'show', 'store']);

        Route::get('units/stats', [UnitController::class, 'stats']);
        Route::patch('units/reorder', [UnitController::class, 'reorder']);
        Route::patch('units/{unit}/toggle-status', [UnitController::class, 'toggleStatus']);
        Route::apiResource('units', UnitController::class);

        Route::prefix('purchases')->group(function () {
            Route::get('stats', [PurchaseController::class, 'stats']);
            Route::get('products', [PurchaseController::class, 'products']);
            Route::get('categories', [PurchaseController::class, 'categories']);
            Route::get('suppliers', [PurchaseController::class, 'suppliers']);
            Route::post('{purchase}/complete', [PurchaseController::class, 'complete']);
            Route::post('{purchase}/cancel', [PurchaseController::class, 'cancel']);
            Route::post('{purchase}/pay', [PurchaseController::class, 'pay']);
        });
        Route::apiResource('purchases', PurchaseController::class)->only(['index', 'show', 'store']);

        Route::put('settings', [SettingController::class, 'update']);
    });
});
