<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAuthTest extends TestCase
{
    use RefreshDatabase;

    private function createCustomer($isActive = true)
    {
        return Customer::create([
            'full_name' => 'احمد احمدی',
            'phone_number' => '09123456789',
            'password' => '12345678',
            'adress' => 'تهران',
            'is_active' => $isActive,
        ]);
    }

    // تست ثبت نام موفق
    public function test_customer_can_register()
    {
        $response = $this->postJson('/api/customer/register', [
            'full_name' => 'احمد احمدی',
            'phone_number' => '09123456789',
            'password' => '12345678',
            'password_confirmation' => '12345678',
            'adress' => 'تهران',
        ]);

        $response->assertCreated()
            ->assertJsonStructure([
                'message',
                'customer',
                'token',
            ]);

        $this->assertDatabaseHas('customers', [
            'phone_number' => '09123456789',
        ]);

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    // تست جلوگیری از شماره موبایل تکراری
    public function test_customer_cannot_register_with_duplicate_phone()
    {
        $this->createCustomer();

        $response = $this->postJson('/api/customer/register', [
            'full_name' => 'علی احمدی',
            'phone_number' => '09123456789',
            'password' => '12345678',
            'password_confirmation' => '12345678',
            'adress' => 'تهران',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('phone_number');
    }

    // تست ورود موفق
    public function test_customer_can_login()
    {
        $this->createCustomer();

        $response = $this->postJson('/api/customer/login', [
            'phone_number' => '09123456789',
            'password' => '12345678',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'message',
                'customer',
                'token',
            ]);

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    // تست ورود با رمز اشتباه
    public function test_customer_cannot_login_with_wrong_password()
    {
        $this->createCustomer();

        $response = $this->postJson('/api/customer/login', [
            'phone_number' => '09123456789',
            'password' => 'wrongpassword',
        ]);

        $response->assertUnauthorized();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    // تست جلوگیری از ورود مشتری غیرفعال
    public function test_inactive_customer_cannot_login()
    {
        $this->createCustomer(false);

        $response = $this->postJson('/api/customer/login', [
            'phone_number' => '09123456789',
            'password' => '12345678',
        ]);

        $response->assertForbidden();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    // تست خروج و حذف توکن
    public function test_customer_can_logout()
    {
        $customer = $this->createCustomer();

        $token = $customer->createToken('customer-token')->plainTextToken;

        $tokenId = $customer->tokens()->first()->id;

        $response = $this->withToken($token)
            ->postJson('/api/customer/logout');

        $response->assertOk()
            ->assertJsonFragment([
                'message' => 'خروج با موفقیت انجام شد.',
            ]);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $tokenId,
        ]);
    }


    public function test_customer_can_view_own_profile()
    {
        $customer = $this->createCustomer();

        $token = $customer->createToken('customer-token')->plainTextToken;

        $response = $this->withToken($token)
            ->getJson('/api/customer/profile');

        $response->assertOk()
            ->assertJsonPath('customer.id', $customer->id)
            ->assertJsonPath('customer.full_name', 'احمد احمدی');
    }

    public function test_guest_cannot_view_customer_profile()
    {
        $response = $this->getJson('/api/customer/profile');

        $response->assertUnauthorized();
    }
}
