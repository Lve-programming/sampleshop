<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Customer;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    // تست ثبت مشتری
    public function test_customer_can_be_created(): void
    {
        $response = $this->postJson('/api/customers', [
            'full_name' => 'احمد احمدی',
            'phone_number' => '09123456789',
            'password' => '12345678',
            'adress' => 'تهران',
            'is_active' => true,
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('customers', [
            'full_name' => 'احمد احمدی',
            'phone_number' => '09123456789',
            'adress' => 'تهران',
        ]);
    }

    // تست نمایش لیست مشتریان
    public function test_customers_can_be_listed(): void
    {
        Customer::create([
            'full_name' => 'احمد احمدی',
            'phone_number' => '09123456789',
            'password' => '12345678',
            'adress' => 'تهران',
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/customers');

        $response->assertOk()
            ->assertJsonFragment([
            'full_name' => 'احمد احمدی',
        ]);
    }

    // تست نمایش یک مشتری
    public function test_customer_can_be_shown(): void
    {
        $customer = Customer::create([
            'full_name' => 'احمد احمدی',
            'phone_number' => '09123456789',
            'password' => '12345678',
            'adress' => 'تهران',
            'is_active' => true,
        ]);

        $response = $this->getJson(
            "/api/customers/{$customer->id}"
        );

        $response->assertOk()
            ->assertJsonFragment([
            'full_name' => 'احمد احمدی',
        ]);
    }

    // تست ویرایش مشتری
    public function test_customer_can_be_updated(): void
    {
        $customer = Customer::create([
            'full_name' => 'احمد احمدی',
            'phone_number' => '09123456789',
            'password' => '12345678',
            'adress' => 'تهران',
            'is_active' => true,
        ]);

        $response = $this->putJson(
            "/api/customers/{$customer->id}",
            [
                'full_name' => 'محمد رضایی',
                'phone_number' => '09123456789',
                'adress' => 'اصفهان',
                'is_active' => true,
            ]
        );

        $response->assertOk();

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'full_name' => 'محمد رضایی',
            'adress' => 'اصفهان',
        ]);
    }

    // تست حذف مشتری
    public function test_customer_can_be_deleted(): void
    {
        $customer = Customer::create([
            'full_name' => 'احمد احمدی',
            'phone_number' => '09123456789',
            'password' => '12345678',
            'adress' => 'تهران',
            'is_active' => true,
        ]);

        $response = $this->deleteJson(
            "/api/customers/{$customer->id}"
        );

        $response->assertOk();

        $this->assertDatabaseMissing('customers', [
            'id' => $customer->id,
        ]);
    }

    // تست اعتبارسنجی شماره تلفن تکراری
    public function test_customer_phone_number_must_be_unique(): void
    {
        Customer::create([
            'full_name' => 'احمد احمدی',
            'phone_number' => '09123456789',
            'password' => '12345678',
            'adress' => 'تهران',
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/customers', [
            'full_name' => 'احمد احمدی',
            'phone_number' => '09123456789',
            'password' => '12345678',
            'adress' => 'اصفهان',
            'is_active' => true,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['phone_number']);
    }
}
