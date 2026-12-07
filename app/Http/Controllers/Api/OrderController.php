<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderRequest;
use App\Http\Resources\OrderResource;
use Illuminate\Http\Request;


class OrderController extends Controller
{
    // نمایش لیست سفارش‌ها
    public function index(Request $request)
    {
        $orders = Order::where(
            'customer_id',
            $request->user()->id
        )->get();

        return OrderResource::collection($orders);
    }

    // ثبت سفارش جدید
    public function store(StoreOrderRequest $request)
    {
        $validated = $request->validated();

        $order = Order::create($validated);

        return response()->json(
            $order->load(['customer', 'orderItems']),
            201
        );
    }

    // نمایش یک سفارش
    public function show(Request $request, Order $order)
    {
        if ($order->customer_id !== $request->user()->id) {
            return response()->json([
                'message' => 'شما اجازه دسترسی به این سفارش را ندارید.'
            ], 403);
        }

        return new OrderResource($order);
    }

    // ویرایش سفارش
    public function update(
        UpdateOrderRequest $request,
        Order $order
    ) {
        $validated = $request->validated();

        $order->update($validated);

        return response()->json(
            $order->load(['customer', 'orderItems'])
        );
    }

    // حذف سفارش
    public function destroy(Order $order)
    {
        $order->delete();

        return response()->json([
            'message' => 'سفارش با موفقیت حذف شد.'
        ]);
    }
}
