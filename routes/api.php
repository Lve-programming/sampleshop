
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OrderItemController;
use App\Http\Controllers\Api\CustomerAuthController;

// مسیرهای عمومی
Route::post('/customer/register', [CustomerAuthController::class, 'register']);
Route::post('/customer/login', [CustomerAuthController::class, 'login']);

Route::apiResource('categories', CategoryController::class)
    ->only(['index', 'show']);


// مسیرهای مشتری
Route::middleware(['auth:sanctum'])->group(function () {

    Route::get('/customer/profile', [
        CustomerAuthController::class,
        'profile'
    ]);

    Route::post('/customer/logout', [
        CustomerAuthController::class,
        'logout'
    ]);

    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);

    Route::apiResource('order-items', OrderItemController::class);

    Route::post(
        'orders/{order}/order-items',
        [OrderItemController::class, 'store']
    );
});


// مسیرهای مخصوص مدیر
Route::middleware(['auth:sanctum', 'admin'])->group(function () {

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::apiResource('customers', CustomerController::class);
    Route::apiResource('categories', CategoryController::class)
        ->except(['index', 'show']);

    Route::apiResource('products', ProductController::class);
    Route::apiResource('orders', OrderController::class);
});
