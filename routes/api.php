
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OrderItemController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\UserAuthController;


// مسیرهای عمومی
Route::post('/register', [UserAuthController::class, 'register']);
Route::post('/login', [UserAuthController::class, 'login']);

// مشاهده دسته‌بندی‌ها و محصولات برای همه
Route::apiResource('categories', CategoryController::class)
    ->only(['index', 'show']);

Route::apiResource('products', ProductController::class)
    ->only(['index', 'show']);


// مسیرهای کاربران احراز هویت شده
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/profile', [UserAuthController::class, 'profile']);
    Route::post('/logout', [UserAuthController::class, 'logout']);
});


// مسیرهای مشتری
Route::middleware(['auth:sanctum', 'role:customer'])->group(function () {

    // سفارش‌های مشتری
    Route::apiResource('orders', OrderController::class)
        ->only(['index', 'store', 'show', 'destroy']);

    // اقلام سفارش مشتری
    Route::get('/order-items', [OrderItemController::class, 'index']);
    Route::get('/order-items/{orderItem}', [OrderItemController::class, 'show']);
    Route::post('/orders/{order}/order-items', [OrderItemController::class, 'store']);
    Route::delete('/order-items/{orderItem}', [OrderItemController::class, 'destroy']);
    Route::put(
        '/order-items/{orderItem}',
        [OrderItemController::class, 'update']
    );
});


// مسیرهای مخصوص مدیر
Route::middleware(['auth:sanctum', 'role:admin'])
    ->prefix('admin')
    ->group(function () {

        Route::get('/user', function (Request $request) {
            return $request->user()->load('roles');
        });

        // مدیریت کاربران
        Route::apiResource('users', UserController::class);

        // مدیریت دسته‌بندی‌ها
        Route::apiResource('categories', CategoryController::class)
            ->except(['index', 'show']);

        // مدیریت محصولات
        Route::apiResource('products', ProductController::class)
            ->only(['store', 'update', 'destroy']);

        // مدیریت تمام سفارش‌ها
        Route::apiResource('orders', OrderController::class)
            ->only(['index', 'store', 'show', 'destroy']);
        Route::put('/orders/{order}', [OrderController::class, 'update']);

        // مدیریت اقلام تمام سفارش‌ها
        Route::get('/order-items', [OrderItemController::class, 'index']);
        Route::get('/order-items/{orderItem}', [OrderItemController::class, 'show']);
        Route::post('/orders/{order}/order-items', [OrderItemController::class, 'store']);
        Route::delete('/order-items/{orderItem}', [OrderItemController::class, 'destroy']);
        Route::put(
            '/order-items/{orderItem}',
            [OrderItemController::class, 'update']
        );

    //تراکنش ها
    Route::get('/transactions', [TransactionController::class, 'index']);

    Route::get('/transactions/{transaction}', [TransactionController::class, 'show']);

    Route::put('/transactions/{transaction}', [TransactionController::class, 'update']);
    });
