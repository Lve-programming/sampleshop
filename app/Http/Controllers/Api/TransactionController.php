<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransactionController extends Controller
{
    // مشاهده تمام تراکنش‌ها (ادمین)
    public function index()
    {
        $transactions = Transaction::with('order')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'لیست تراکنش‌ها دریافت شد.',
            'data' => $transactions
        ]);
    }

    // ثبت تراکنش برای سفارش
    public function store(Order $order)
    {
        // بررسی مالکیت سفارش
        if ($order->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'شما به این سفارش دسترسی ندارید.'
            ], 403);
        }

        return DB::transaction(function () use ($order) {

            // قفل کردن سفارش برای جلوگیری از درخواست هم‌زمان
            $lockedOrder = Order::whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            // جلوگیری از ثبت تراکنش با نوع و وضعیت مشابه
            $exists = $lockedOrder->transactions()
                ->where('type', 'payment')
                ->where('status', 'pending')
                ->exists();

            if ($exists) {
                return response()->json([
                    'success' => false,
                    'message' => 'تراکنشی با همین نوع و وضعیت برای این سفارش قبلاً ثبت شده است.'
                ], 409);
            }

            $transaction = $lockedOrder->transactions()->create([
                'transaction_code' => (string) Str::uuid(),
                'amount' => $lockedOrder->total_price,
                'type' => 'payment',
                'status' => 'pending',
                'gateway' => null,
                'gateway_reference' => null,
                'description' => 'ثبت تراکنش پرداخت سفارش'
            ]);

            return response()->json([
                'success' => true,
                'message' => 'تراکنش با موفقیت ایجاد شد.',
                'data' => $transaction
            ], 201);
        });
    }

    // مشاهده یک تراکنش (ادمین)
    public function show(Transaction $transaction)
    {
        return response()->json([
            'success' => true,
            'message' => 'اطلاعات تراکنش دریافت شد.',
            'data' => $transaction->load('order')
        ]);
    }
}
