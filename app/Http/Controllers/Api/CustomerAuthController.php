<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerRegisterRequest;
use App\Models\Customer;
use App\Http\Requests\CustomerLoginRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;

class CustomerAuthController extends Controller
{
    public function register(CustomerRegisterRequest $request)
    {
        $customer = Customer::create([
            'full_name' => $request->full_name,
            'phone_number' => $request->phone_number,
            'password' => $request->password,
            'adress' => $request->adress,
            'is_active' => true,
        ]);

        $token = $customer->createToken('customer-token')->plainTextToken;

        return response()->json([
            'message' => 'ثبت نام با موفقیت انجام شد.',
            'customer' => $customer,
            'token' => $token,
        ], 201);
    }


    public function login(CustomerLoginRequest $request)
    {
        $customer = Customer::where(
            'phone_number',
            $request->phone_number
        )->first();

        if (!$customer || !Hash::check($request->password, $customer->password)) {
            return response()->json([
                'message' => 'شماره موبایل یا رمز عبور اشتباه است.'
            ], 401);
        }

        if (!$customer->is_active) {
            return response()->json([
                'message' => 'حساب کاربری شما غیرفعال است.'
            ], 403);
        }

        $token = $customer->createToken('customer-token')->plainTextToken;

        return response()->json([
            'message' => 'ورود با موفقیت انجام شد.',
            'customer' => $customer,
            'token' => $token,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'خروج با موفقیت انجام شد.'
        ]);
    }

    public function profile(Request $request)
    {
        return response()->json([
            'customer' => $request->user(),
        ]);
    }
}
