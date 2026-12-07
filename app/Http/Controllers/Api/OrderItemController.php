<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Http\Requests\StoreOrderItemRequest;
use App\Http\Requests\UpdateOrderItemRequest;
use App\Models\Product;
use App\Models\Order;
class OrderItemController extends Controller
{
    // نمایش تمام اقلام سفارش
    public function index()
    {
        $orderItems = OrderItem::with(['order', 'product'])->get();

        return response()->json($orderItems);
    }

    // ثبت قلم سفارش


    public function store(StoreOrderItemRequest $request, Order $order)
    {
        $validated = $request->validated();

        $product = Product::findOrFail($validated['product_id']);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'pro_name' => $product->pro_name,
            'quantity' => $validated['quantity'],
            'price' => $product->price,
        ]);

        return response()->json($orderItem, 201);
    }
    // نمایش یک قلم سفارش
    public function show(OrderItem $orderItem)
    {
        return response()->json(
            $orderItem->load(['order', 'product'])
        );
    }

    // ویرایش قلم سفارش
    public function update(
        UpdateOrderItemRequest $request,
        OrderItem $orderItem
    ) {
        $validated = $request->validated();

        $orderItem->update($validated);

        return response()->json(
            $orderItem->load(['order', 'product'])
        );
    }

    // حذف قلم سفارش
    public function destroy(OrderItem $orderItem)
    {
        $orderItem->delete();

        return response()->json([
            'message' => 'موردی از سفارش با موفقیت حذف شد.'
        ]);
    }
}
