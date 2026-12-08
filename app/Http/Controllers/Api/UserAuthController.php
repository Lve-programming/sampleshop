<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Role;
use App\Http\Requests\RegisterUserRequest;
use App\Http\Requests\LoginUserRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserAuthController extends Controller
{
    // ثبت نام
    public function register(RegisterUserRequest $request)
    {
        $validated = $request->validated();

        $role = Role::where('name', 'customer')->first();

        if (!$role) {
            return response()->json([
                'message' => 'نقش مشتری تعریف نشده است.',
            ], 500);
        }

        $user = User::create([
            'full_name' => $validated['full_name'],
            'phone_number' => $validated['phone_number'],
            'password' => $validated['password'],
            'is_active' => true,
        ]);

        $user->roles()->attach($role->id);

        $token = $user->createToken('user-token')->plainTextToken;

        return response()->json([
            'message' => 'ثبت نام با موفقیت انجام شد.',
            'user' => $user->load('roles'),
            'token' => $token,
        ], 201);
    }

    // ورود
    public function login(LoginUserRequest $request)
    {
        $validated = $request->validated();

        $user = User::where(
            'phone_number',
            $validated['phone_number']
        )->first();

        if (!$user || !Hash::check(
            $validated['password'],
            $user->password
        )) {
            throw ValidationException::withMessages([
                'phone_number' => [
                    'شماره موبایل یا رمز عبور اشتباه است.'
                ],
            ]);
        }

        if (!$user->is_active) {
            return response()->json([
                'message' => 'حساب کاربری شما غیرفعال است.',
            ], 403);
        }

        $token = $user->createToken('user-token')->plainTextToken;

        return response()->json([
            'message' => 'ورود با موفقیت انجام شد.',
            'user' => $user->load('roles'),
            'token' => $token,
        ]);
    }

    // پروفایل
    public function profile(Request $request)
    {
        return response()->json([
            'user' => $request->user()->load('roles'),
        ]);
    }

    // خروج
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'خروج با موفقیت انجام شد.',
        ]);
    }
}
