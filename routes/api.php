<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OrderItemController;
use App\Http\Controllers\Api\UserAuthController;

// مسیرهای عمومی
Route::post('/register', [UserAuthController::class, 'register']);
Route::post('/login', [UserAuthController::class, 'login']);

Route::apiResource('categories', CategoryController::class)
    ->only(['index', 'show']);


// مسیرهای کاربران احراز هویت شده
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/profile', [UserAuthController::class, 'profile']);

    Route::post('/logout', [UserAuthController::class, 'logout']);
});


// مسیرهای مشتری
Route::middleware(['auth:sanctum', 'role:customer'])->group(function () {

    Route::get('/orders', [OrderController::class, 'index']);

    Route::get('/orders/{order}', [OrderController::class, 'show']);

    Route::post(
        '/orders/{order}/order-items',
        [OrderItemController::class, 'store']
    );

    Route::apiResource('order-items', OrderItemController::class);
});


// مسیرهای مخصوص مدیر
Route::middleware(['auth:sanctum', 'role:admin'])
    ->prefix('admin')
    ->group(function () {

        Route::get('/user', function (Request $request) {
            return $request->user()->load('roles');
        });

        Route::apiResource('users', UserController::class);

        Route::apiResource('categories', CategoryController::class)
            ->except(['index', 'show']);

        Route::apiResource('products', ProductController::class);

        Route::apiResource('orders', OrderController::class);
    });

