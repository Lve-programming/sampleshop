<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\OrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderItemTest extends TestCase
{
    use RefreshDatabase;

    private function createOrder()
    {
        $customer = Customer::create([
            'full_name' => 'احمد احمدی',
            'phone_number' => '09123456789',
            'password' => 'password123',
            'adress' => 'تهران',
            'is_active' => true,
        ]);

        return Order::create([
            'customer_id' => $customer->id,
            'total_price' => 500000,
            'status' => 'pending',
        ]);
    }

    private function createProduct()
    {
        return Product::create([
            'pro_name' => 'لپ تاپ',
            'description' => 'لپ تاپ تستی',
            'price' => 25000000,
            'count' => 10,
            'is_active' => true,
        ]);
    }

    public function test_can_create_order_item()
    {
        $order = $this->createOrder();
        $product = $this->createProduct();

        $response = $this->postJson(
            "/api/orders/{$order->id}/order-items",
            [
                'product_id' => $product->id,
                'quantity' => 2,
            ]
        );

        $response->assertCreated()
            ->assertJsonFragment([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'pro_name' => 'لپ تاپ',
                'quantity' => 2,
                'price' => 25000000,
            ]);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'pro_name' => 'لپ تاپ',
            'quantity' => 2,
            'price' => 25000000,
        ]);
    }

    public function test_can_get_order_items_list()
    {
        $order = $this->createOrder();
        $product = $this->createProduct();

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'pro_name' => $product->pro_name,
            'quantity' => 2,
            'price' => $product->price,
        ]);

        $response = $this->getJson('/api/order-items');

        $response->assertOk()
            ->assertJsonFragment([
                'id' => $item->id,
                'pro_name' => 'لپ تاپ',
            ]);
    }

    public function test_can_show_single_order_item()
    {
        $order = $this->createOrder();
        $product = $this->createProduct();

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'pro_name' => $product->pro_name,
            'quantity' => 2,
            'price' => $product->price,
        ]);

        $response = $this->getJson(
            "/api/order-items/{$item->id}"
        );

        $response->assertOk()
            ->assertJsonFragment([
                'id' => $item->id,
                'quantity' => 2,
            ]);
    }

    public function test_can_update_order_item_quantity()
    {
        $order = $this->createOrder();
        $product = $this->createProduct();

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'pro_name' => $product->pro_name,
            'quantity' => 2,
            'price' => $product->price,
        ]);

        $response = $this->putJson(
            "/api/order-items/{$item->id}",
            [
                'quantity' => 5,
            ]
        );

        $response->assertOk()
            ->assertJsonFragment([
                'quantity' => 5,
            ]);

        $this->assertDatabaseHas('order_items', [
            'id' => $item->id,
            'quantity' => 5,
        ]);
    }

    public function test_can_delete_order_item()
    {
        $order = $this->createOrder();
        $product = $this->createProduct();

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'pro_name' => $product->pro_name,
            'quantity' => 2,
            'price' => $product->price,
        ]);

        $response = $this->deleteJson(
            "/api/order-items/{$item->id}"
        );

        $response->assertOk();

        $this->assertDatabaseMissing('order_items', [
            'id' => $item->id,
        ]);
    }

    public function test_order_item_quantity_must_be_at_least_one()
    {
        $order = $this->createOrder();
        $product = $this->createProduct();

        $response = $this->postJson(
            "/api/orders/{$order->id}/order-items",
            [
                'product_id' => $product->id,
                'quantity' => 0,
            ]
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');
    }

    public function test_order_item_requires_valid_product()
    {
        $order = $this->createOrder();

        $response = $this->postJson(
            "/api/orders/{$order->id}/order-items",
            [
                'product_id' => 99999,
                'quantity' => 2,
            ]
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('product_id');
    }
}
