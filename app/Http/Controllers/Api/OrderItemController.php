<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\Customer;
use App\Http\Requests\StoreOrderItemRequest;
use App\Http\Requests\UpdateOrderItemRequest;
use Illuminate\Http\Request;

class OrderItemController extends Controller
{
    // نمایش اقلام سفارش‌های مشتری
    public function index(Request $request)
    {
        $customer = $request->user();

        if (!$customer instanceof Customer) {
            return response()->json([
                'message' => 'شما اجازه دسترسی ندارید.'
            ], 403);
        }

        $orderItems = OrderItem::with(['order', 'product'])
            ->whereHas('order', function ($query) use ($customer) {
                $query->where('customer_id', $customer->id);
            })
            ->get();

        return response()->json($orderItems);
    }

    // ثبت قلم سفارش
    public function store(
        StoreOrderItemRequest $request,
        Order $order
    ) {
        $customer = $request->user();

        if (
            !$customer instanceof Customer ||
            $order->customer_id != $customer->id
        ) {
            return response()->json([
                'message' => 'شما اجازه افزودن محصول به این سفارش را ندارید.'
            ], 403);
        }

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
    public function show(Request $request, OrderItem $orderItem)
    {
        $customer = $request->user();

        if (
            !$customer instanceof Customer ||
            $orderItem->order->customer_id != $customer->id
        ) {
            return response()->json([
                'message' => 'شما اجازه دسترسی به این قلم سفارش را ندارید.'
            ], 403);
        }

        return response()->json(
            $orderItem->load(['order', 'product'])
        );
    }

    // ویرایش قلم سفارش
    public function update(
        UpdateOrderItemRequest $request,
        OrderItem $orderItem
    ) {
        $customer = $request->user();

        if (
            !$customer instanceof Customer ||
            $orderItem->order->customer_id != $customer->id
        ) {
            return response()->json([
                'message' => 'شما اجازه ویرایش این قلم سفارش را ندارید.'
            ], 403);
        }

        $validated = $request->validated();

        $orderItem->update([
            'quantity' => $validated['quantity'],
        ]);

        return response()->json(
            $orderItem->load(['order', 'product'])
        );
    }

    // حذف قلم سفارش
    public function destroy(
        Request $request,
        OrderItem $orderItem
    ) {
        $customer = $request->user();

        if (
            !$customer instanceof Customer ||
            $orderItem->order->customer_id != $customer->id
        ) {
            return response()->json([
                'message' => 'شما اجازه حذف این قلم سفارش را ندارید.'
            ], 403);
        }

        $orderItem->delete();

        return response()->json([
            'message' => 'موردی از سفارش با موفقیت حذف شد.'
        ]);
    }
}
