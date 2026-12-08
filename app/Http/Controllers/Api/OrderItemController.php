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
use Illuminate\Support\Facades\DB;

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

        $product = Product::where('is_active', true)
            ->lockForUpdate()
            ->findOrFail($validated['product_id']);

        if ($product->count < $validated['quantity']) {
            return response()->json([
                'message' => 'موجودی محصول کافی نیست.'
            ], 422);
        }

        $orderItem = $order->orderItems()->create([
            'product_id' => $product->id,
            'pro_name' => $product->pro_name,
            'quantity' => $validated['quantity'],
            'price' => $product->price,
        ]);

        $order->update([
            'total_price' => $order->orderItems()
                ->sum(DB::raw('quantity * price')),
        ]);

        return response()->json([
            'order_item' => $orderItem,
            'total_price' => $order->fresh()->total_price,
        ], 201);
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
    public function update(UpdateOrderItemRequest $request, OrderItem $orderItem)
    {
        $this->authorize('manageItems', $orderItem->order);

        $validated = $request->validated();

        $orderItem->update([
            'quantity' => $validated['quantity'],
        ]);

        $order = $orderItem->order;

        $order->update([
            'total_price' => $order->orderItems()
                ->sum(DB::raw('quantity * price')),
        ]);

        return response()->json([
            'message' => 'قلم سفارش با موفقیت ویرایش شد.',
            'data' => $order->load('orderItems'),
        ]);
    }
    // حذف قلم سفارش
    public function destroy(OrderItem $orderItem)
    {
        $this->authorize('manageItems', $orderItem->order);

        $order = $orderItem->order;

        $orderItem->delete();

        $order->update([
            'total_price' => $order->orderItems()
                ->sum(DB::raw('quantity * price')),
        ]);

        return response()->json([
            'message' => 'قلم سفارش با موفقیت حذف شد.',
            'total_price' => $order->fresh()->total_price,
        ]);
    }
}
