<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;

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

        $order = DB::transaction(function () use ($request, $validated) {

            $product = Product::where('is_active', true)
                ->lockForUpdate()
                ->findOrFail($validated['product_id']);

            if ($product->count < $validated['quantity']) {
                return null;
            }

            $order = $request->user()->orders()->create([
                'total_price' => 0,
                'status' => 'pending',
            ]);

            $order->orderItems()->create([
                'product_id' => $product->id,
                'pro_name' => $product->pro_name,
                'quantity' => $validated['quantity'],
                'price' => $product->price,
            ]);

            $order->update([
                'total_price' => $order->orderItems()
                    ->sum(DB::raw('quantity * price')),
            ]);

            return $order;
        });

        if (!$order) {
            return response()->json([
                'message' => 'موجودی محصول کافی نیست.'
            ], 422);
        }

        return response()->json([
            'message' => 'سفارش با موفقیت ثبت شد.',
            'data' => $order->load(['user', 'orderItems.product']),
        ], 201);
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
