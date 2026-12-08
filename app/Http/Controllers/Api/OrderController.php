<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderRequest;
use App\Http\Resources\OrderResource;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class OrderController extends Controller
{

    // نمایش لیست سفارش‌ها
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $this->authorize('viewAny', Order::class);

        $user = $request->user();

        // مدیر تمام سفارش‌ها را مشاهده می‌کند
        if ($user->roles()->where('name', 'admin')->exists()) {
            $orders = Order::with('orderItems')->get();
        } else {
            // مشتری فقط سفارش‌های خودش را می‌بیند
            $orders = Order::where('user_id', $user->id)
                ->with('orderItems')
                ->get();
        }

        return OrderResource::collection($orders);
    }

    // ثبت سفارش جدید
    public function store(StoreOrderRequest $request)
    {
        $this->authorize('create', Order::class);

        $validated = $request->validated();

        // کاربر نمی‌تواند سفارش را به نام کاربر دیگری ثبت کند
        unset($validated['user_id']);
        $order = $request->user()->orders()->create($validated);

        return response()->json(
            $order->load(['user', 'orderItems']),
            201
        );
    }

    // نمایش یک سفارش
    public function show(Order $order)
    {
        $this->authorize('view', $order);

        return new OrderResource(
            $order->load(['user', 'orderItems'])
        );
    }

    // ویرایش سفارش
    public function update(
        UpdateOrderRequest $request,
        Order $order
    ) {
        $this->authorize('update', $order);

        $validated = $request->validated();

        unset($validated['user_id'], $validated['customer_id']);

        $order->update($validated);

        return response()->json(
            $order->load(['user', 'orderItems'])
        );
    }

    // حذف سفارش
    public function destroy(Order $order)
    {
        $this->authorize('delete', $order);

        $order->delete();

        return response()->json([
            'message' => 'سفارش با موفقیت حذف شد.'
        ]);
    }
}
