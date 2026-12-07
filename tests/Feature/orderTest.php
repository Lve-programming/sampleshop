<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private function createCustomer()
    {
        return Customer::create([
            'full_name' => 'احمد احمدی',
            'phone_number' => '09123456789',
            'password' => 'password123',
            'adress' => 'تهران',
            'is_active' => true,
        ]);
    }

    public function test_can_create_order()
    {
        $customer = $this->createCustomer();

        $response = $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'total_price' => 500000,
            'status' => 'pending',
        ]);

        $response->assertCreated()
            ->assertJsonFragment([
                'customer_id' => $customer->id,
                'total_price' => 500000,
                'status' => 'pending',
            ]);

        $this->assertDatabaseHas('orders', [
            'customer_id' => $customer->id,
            'total_price' => 500000,
            'status' => 'pending',
        ]);
    }

    public function test_can_get_orders_list()
    {
        $customer = $this->createCustomer();

        Order::create([
            'customer_id' => $customer->id,
            'total_price' => 500000,
            'status' => 'pending',
        ]);

        $response = $this->getJson('/api/orders');

        $response->assertOk()
            ->assertJsonFragment([
                'status' => 'pending',
            ]);
    }

    public function test_can_show_single_order()
    {
        $customer = $this->createCustomer();

        $order = Order::create([
            'customer_id' => $customer->id,
            'total_price' => 500000,
            'status' => 'pending',
        ]);

        $response = $this->getJson("/api/orders/{$order->id}");

        $response->assertOk()
            ->assertJsonFragment([
                'id' => $order->id,
                'status' => 'pending',
            ]);
    }

    public function test_can_update_order()
    {
        $customer = $this->createCustomer();

        $order = Order::create([
            'customer_id' => $customer->id,
            'total_price' => 500000,
            'status' => 'pending',
        ]);

        $response = $this->putJson("/api/orders/{$order->id}", [
            'total_price' => 750000,
            'status' => 'paid',
        ]);

        $response->assertOk()
            ->assertJsonFragment([
                'total_price' => 750000,
                'status' => 'paid',
            ]);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'total_price' => 750000,
            'status' => 'paid',
        ]);
    }

    public function test_can_delete_order()
    {
        $customer = $this->createCustomer();

        $order = Order::create([
            'customer_id' => $customer->id,
            'total_price' => 500000,
            'status' => 'pending',
        ]);

        $response = $this->deleteJson("/api/orders/{$order->id}");

        $response->assertOk();

        $this->assertDatabaseMissing('orders', [
            'id' => $order->id,
        ]);
    }

    public function test_order_requires_valid_customer()
    {
        $response = $this->postJson('/api/orders', [
            'customer_id' => 99999,
            'total_price' => 500000,
            'status' => 'pending',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('customer_id');
    }

    public function test_order_rejects_negative_total_price()
    {
        $customer = $this->createCustomer();

        $response = $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'total_price' => -100,
            'status' => 'pending',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('total_price');
    }
}
