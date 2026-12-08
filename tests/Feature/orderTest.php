<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(
            ['name' => 'customer'],
            ['title' => 'مشتری']
        );

        Role::firstOrCreate(
            ['name' => 'admin'],
            ['title' => 'مدیر']
        );
    }

    // ساخت مشتری آزمایشی
    private function createCustomer(array $data = []): User
    {
        $user = User::create(array_merge([
            'full_name' => 'احمد احمدی',
            'phone_number' => '09123456789',
            'password' => 'password123',
            'is_active' => true,
        ], $data));

        $user->roles()->attach(
            Role::where('name', 'customer')->first()->id
        );

        return $user;
    }

    // ساخت مدیر آزمایشی
    private function createAdmin(): User
    {
        $user = User::create([
            'full_name' => 'مدیر سیستم',
            'phone_number' => '09111111111',
            'password' => 'password123',
            'is_active' => true,
        ]);

        $user->roles()->attach(
            Role::where('name', 'admin')->first()->id
        );

        return $user;
    }

    // ساخت محصول آزمایشی
    private function createProduct(array $data = []): Product
    {
        return Product::create(array_merge([
            'pro_name' => 'لپ تاپ ایسوس',
            'description' => 'لپ تاپ آزمایشی',
            'price' => 250000,
            'count' => 10,
            'is_active' => true,
        ], $data));
    }

    // ساخت سفارش آزمایشی
    private function createOrder(User $user): Order
    {
        return $user->orders()->create([
            'total_price' => 500000,
            'status' => 'pending',
        ]);
    }

    // مشتری می‌تواند سفارش همراه با اولین قلم ثبت کند
    public function test_customer_can_create_order(): void
    {
        $customer = $this->createCustomer();
        $product = $this->createProduct();

        $response = $this->actingAs($customer, 'sanctum')
            ->postJson('/api/orders', [
                'product_id' => $product->id,
                'quantity' => 2,
            ]);

        $response->assertCreated()
            ->assertJsonFragment([
                'user_id' => $customer->id,
                'total_price' => "500000",
                'status' => 'pending',
            ]);

        $this->assertDatabaseHas('orders', [
            'user_id' => $customer->id,
            'total_price' => 500000,
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'pro_name' => $product->pro_name,
            'quantity' => 2,
            'price' => 250000,
        ]);
    }

    // مشتری نمی‌تواند سفارش را به نام کاربر دیگری ثبت کند
    public function test_customer_cannot_create_order_for_another_user(): void
    {
        $customer = $this->createCustomer();

        $anotherCustomer = $this->createCustomer([
            'full_name' => 'رضا احمدی',
            'phone_number' => '09222222222',
        ]);

        $product = $this->createProduct();

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/orders', [
                'user_id' => $anotherCustomer->id,
                'product_id' => $product->id,
                'quantity' => 2,
            ])
            ->assertCreated();

        $this->assertDatabaseHas('orders', [
            'user_id' => $customer->id,
            'total_price' => 500000,
        ]);

        $this->assertDatabaseMissing('orders', [
            'user_id' => $anotherCustomer->id,
        ]);
    }

    // مشتری فقط سفارش‌های خودش را مشاهده می‌کند
    public function test_customer_can_only_view_own_orders(): void
    {
        $customer = $this->createCustomer();

        $anotherCustomer = $this->createCustomer([
            'full_name' => 'رضا احمدی',
            'phone_number' => '09222222222',
        ]);

        $ownOrder = $this->createOrder($customer);
        $otherOrder = $this->createOrder($anotherCustomer);

        $response = $this->actingAs($customer, 'sanctum')
            ->getJson('/api/orders');

        $response->assertOk()
            ->assertJsonFragment(['id' => $ownOrder->id])
            ->assertJsonMissing(['id' => $otherOrder->id]);
    }

    // مشتری می‌تواند سفارش خودش را مشاهده کند
    public function test_customer_can_view_own_order(): void
    {
        $customer = $this->createCustomer();
        $order = $this->createOrder($customer);

        $this->actingAs($customer, 'sanctum')
            ->getJson("/api/orders/{$order->id}")
            ->assertOk()
            ->assertJsonFragment([
                'id' => $order->id,
                'status' => 'pending',
            ]);
    }

    // مشتری نمی‌تواند سفارش دیگران را مشاهده کند
    public function test_customer_cannot_view_another_users_order(): void
    {
        $customer = $this->createCustomer();

        $anotherCustomer = $this->createCustomer([
            'full_name' => 'رضا احمدی',
            'phone_number' => '09222222222',
        ]);

        $order = $this->createOrder($anotherCustomer);

        $this->actingAs($customer, 'sanctum')
            ->getJson("/api/orders/{$order->id}")
            ->assertForbidden();
    }

    // مشتری می‌تواند سفارش خودش را حذف کند
    public function test_customer_can_delete_own_order(): void
    {
        $customer = $this->createCustomer();
        $order = $this->createOrder($customer);

        $this->actingAs($customer, 'sanctum')
            ->deleteJson("/api/orders/{$order->id}")
            ->assertOk();

        $this->assertDatabaseMissing('orders', [
            'id' => $order->id,
        ]);
    }

    // مشتری نمی‌تواند سفارش دیگران را حذف کند
    public function test_customer_cannot_delete_another_users_order(): void
    {
        $customer = $this->createCustomer();

        $anotherCustomer = $this->createCustomer([
            'full_name' => 'رضا احمدی',
            'phone_number' => '09222222222',
        ]);

        $order = $this->createOrder($anotherCustomer);

        $this->actingAs($customer, 'sanctum')
            ->deleteJson("/api/orders/{$order->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
        ]);
    }

    // مدیر می‌تواند تمام سفارش‌ها را مشاهده کند
    public function test_admin_can_view_all_orders(): void
    {
        $admin = $this->createAdmin();

        $customer1 = $this->createCustomer();

        $customer2 = $this->createCustomer([
            'full_name' => 'رضا احمدی',
            'phone_number' => '09222222222',
        ]);

        $order1 = $this->createOrder($customer1);
        $order2 = $this->createOrder($customer2);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/orders');

        $response->assertOk()
            ->assertJsonFragment(['id' => $order1->id])
            ->assertJsonFragment(['id' => $order2->id]);
    }

    // مدیر می‌تواند جزئیات سفارش هر مشتری را مشاهده کند
    public function test_admin_can_view_any_order(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createCustomer();

        $order = $this->createOrder($customer);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/admin/orders/{$order->id}")
            ->assertOk()
            ->assertJsonFragment([
                'id' => $order->id,
                'status' => 'pending',
            ]);
    }

    // مدیر می‌تواند سفارش هر مشتری را حذف کند
    public function test_admin_can_delete_any_order(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createCustomer();

        $order = $this->createOrder($customer);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/admin/orders/{$order->id}")
            ->assertOk();

        $this->assertDatabaseMissing('orders', [
            'id' => $order->id,
        ]);
    }

    // مشتری به مسیر مدیریتی سفارش‌ها دسترسی ندارد
    public function test_customer_cannot_access_admin_orders(): void
    {
        $customer = $this->createCustomer();

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/admin/orders')
            ->assertForbidden();
    }

    // کاربر بدون احراز هویت نمی‌تواند سفارش‌ها را مشاهده کند
    public function test_guest_cannot_view_orders(): void
    {
        $this->getJson('/api/orders')
            ->assertUnauthorized();
    }

    // سفارش بدون اطلاعات معتبر ثبت نمی‌شود
    public function test_order_requires_valid_data(): void
    {
        $customer = $this->createCustomer();

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/orders', [
                'product_id' => 99999,
                'quantity' => 0,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'product_id',
                'quantity',
            ]);
    }

    // سفارش با موجودی ناکافی ثبت نمی‌شود
    public function test_order_cannot_be_created_with_insufficient_stock(): void
    {
        $customer = $this->createCustomer();
        $product = $this->createProduct(['count' => 1]);

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/orders', [
                'product_id' => $product->id,
                'quantity' => 2,
            ])
            ->assertUnprocessable();

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }
}
