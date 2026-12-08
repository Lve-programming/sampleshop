<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Order;
use App\Models\Product;
use App\Http\Requests\StoreOrderItemRequest;
use App\Http\Requests\UpdateOrderItemRequest;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class OrderItemController extends Controller
{
    use AuthorizesRequests;

    // نمایش اقلام سفارش‌ها
    public function index(Request $request)
    {
        $user = $request->user();

        $query = OrderItem::with(['order', 'product']);

        // مدیر تمام اقلام سفارش‌ها را می‌بیند
        if (!$user->roles()->where('name', 'admin')->exists()) {
            $query->whereHas('order', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            });
        }

        return response()->json($query->get());
    }

    // ثبت قلم سفارش
    public function store(
        StoreOrderItemRequest $request,
        Order $order
    ) {
        $this->authorize('manageItems', $order);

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
        $this->authorize('manageItems', $orderItem->order);

        return response()->json(
            $orderItem->load(['order', 'product'])
        );
    }

    // ویرایش قلم سفارش
    public function update(
        UpdateOrderItemRequest $request,
        OrderItem $orderItem
    ) {
        $this->authorize('manageItems', $orderItem->order);

        $validated = $request->validated();

        $orderItem->update([
            'quantity' => $validated['quantity'],
        ]);

        return response()->json(
            $orderItem->load(['order', 'product'])
        );
    }

    // حذف قلم سفارش
    public function destroy(OrderItem $orderItem)
    {
        $this->authorize('manageItems', $orderItem->order);

        $orderItem->delete();

        return response()->json([
            'message' => 'موردی از سفارش با موفقیت حذف شد.'
        ]);
    }
}
