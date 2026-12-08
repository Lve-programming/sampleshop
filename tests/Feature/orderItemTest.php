<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use App\Models\Order;
use App\Models\Product;
use App\Models\OrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OrderItemTest extends TestCase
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

    private function createCustomer(): User
    {
        $user = User::create([
            'full_name' => 'احمد احمدی',
            'phone_number' => '09' . fake()->unique()->numerify('#########'),
            'password' => 'password123',
            'is_active' => true,
        ]);

        $user->roles()->attach(Role::where('name', 'customer')->first());

        return $user;
    }

    private function createAdmin(): User
    {
        $user = User::create([
            'full_name' => 'مدیر سیستم',
            'phone_number' => '09' . fake()->unique()->numerify('#########'),
            'password' => 'password123',
            'is_active' => true,
        ]);

        $user->roles()->attach(Role::where('name', 'admin')->first());

        return $user;
    }

    private function createOrder(User $user): Order
    {
        return $user->orders()->create([
            'total_price' => 0,
            'status' => 'pending',
        ]);
    }

    private function createProduct(): Product
    {
        return Product::create([
            'pro_name' => 'لپ تاپ',
            'description' => 'لپ تاپ تستی',
            'price' => 25000000,
            'count' => 10,
            'is_active' => true,
        ]);
    }

    private function createOrderItem(Order $order, Product $product): OrderItem
    {
        $item = $order->orderItems()->create([
            'product_id' => $product->id,
            'pro_name' => $product->pro_name,
            'quantity' => 2,
            'price' => $product->price,
        ]);

        $order->update([
            'total_price' => $order->orderItems()
                ->sum(DB::raw('quantity * price')),
        ]);

        return $item;
    }

    // ثبت قلم سفارش توسط مشتری
    public function test_customer_can_create_order_item(): void
    {
        $user = $this->createCustomer();
        $order = $this->createOrder($user);
        $product = $this->createProduct();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/orders/{$order->id}/order-items", [
                'product_id' => $product->id,
                'quantity' => 2,
            ]);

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
            'quantity' => 2,
        ]);

        $this->assertEquals(
            50000000,
            (float) $order->fresh()->total_price
        );
    }

    // مشاهده لیست اقلام سفارش
    public function test_customer_can_get_own_order_items_list(): void
    {
        $user = $this->createCustomer();
        $order = $this->createOrder($user);
        $product = $this->createProduct();
        $item = $this->createOrderItem($order, $product);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/order-items');

        $response->assertOk()
            ->assertJsonFragment([
                'id' => $item->id,
                'pro_name' => 'لپ تاپ',
            ]);
    }

    // مشاهده یک قلم سفارش
    public function test_customer_can_show_own_order_item(): void
    {
        $user = $this->createCustomer();
        $order = $this->createOrder($user);
        $product = $this->createProduct();
        $item = $this->createOrderItem($order, $product);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/order-items/{$item->id}");

        $response->assertOk()
            ->assertJsonFragment([
                'id' => $item->id,
                'quantity' => 2,
            ]);
    }

    // عدم دسترسی به قلم سفارش دیگران
    public function test_customer_cannot_show_another_users_order_item(): void
    {
        $user1 = $this->createCustomer();
        $user2 = $this->createCustomer();

        $order = $this->createOrder($user2);
        $product = $this->createProduct();
        $item = $this->createOrderItem($order, $product);

        $response = $this->actingAs($user1, 'sanctum')
            ->getJson("/api/order-items/{$item->id}");

        $response->assertForbidden();
    }

    // ویرایش تعداد قلم سفارش توسط مشتری
    public function test_customer_can_update_own_order_item_and_total_price(): void
    {
        $user = $this->createCustomer();
        $order = $this->createOrder($user);
        $product = $this->createProduct();
        $item = $this->createOrderItem($order, $product);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/order-items/{$item->id}", [
                'quantity' => 3,
            ]);

        $response->assertOk();

        $this->assertDatabaseHas('order_items', [
            'id' => $item->id,
            'quantity' => 3,
        ]);

        $this->assertEquals(
            75000000,
            (float) $order->fresh()->total_price
        );
    }

    // مشتری نمی‌تواند قلم سفارش دیگران را ویرایش کند
    public function test_customer_cannot_update_another_users_order_item(): void
    {
        $user1 = $this->createCustomer();
        $user2 = $this->createCustomer();

        $order = $this->createOrder($user2);
        $product = $this->createProduct();
        $item = $this->createOrderItem($order, $product);

        $response = $this->actingAs($user1, 'sanctum')
            ->putJson("/api/order-items/{$item->id}", [
                'quantity' => 3,
            ]);

        $response->assertForbidden();

        $this->assertDatabaseHas('order_items', [
            'id' => $item->id,
            'quantity' => 2,
        ]);
    }

    // حذف قلم سفارش توسط مشتری و محاسبه مجدد قیمت
    public function test_customer_can_delete_own_order_item_and_total_price_is_updated(): void
    {
        $user = $this->createCustomer();
        $order = $this->createOrder($user);
        $product = $this->createProduct();
        $item = $this->createOrderItem($order, $product);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/order-items/{$item->id}");

        $response->assertOk();

        $this->assertDatabaseMissing('order_items', [
            'id' => $item->id,
        ]);

        $this->assertEquals(
            0,
            (float) $order->fresh()->total_price
        );
    }

    // مشتری نمی‌تواند قلم سفارش دیگران را حذف کند
    public function test_customer_cannot_delete_another_users_order_item(): void
    {
        $user1 = $this->createCustomer();
        $user2 = $this->createCustomer();

        $order = $this->createOrder($user2);
        $product = $this->createProduct();
        $item = $this->createOrderItem($order, $product);

        $response = $this->actingAs($user1, 'sanctum')
            ->deleteJson("/api/order-items/{$item->id}");

        $response->assertForbidden();

        $this->assertDatabaseHas('order_items', [
            'id' => $item->id,
        ]);
    }

    // تعداد باید حداقل یک باشد
    public function test_order_item_quantity_must_be_at_least_one(): void
    {
        $user = $this->createCustomer();
        $order = $this->createOrder($user);
        $product = $this->createProduct();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/orders/{$order->id}/order-items", [
                'product_id' => $product->id,
                'quantity' => 0,
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');
    }

    // محصول باید معتبر باشد
    public function test_order_item_requires_valid_product(): void
    {
        $user = $this->createCustomer();
        $order = $this->createOrder($user);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/orders/{$order->id}/order-items", [
                'product_id' => 99999,
                'quantity' => 2,
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('product_id');
    }

    // کاربر مهمان دسترسی ندارد
    public function test_guest_cannot_access_order_items(): void
    {
        $response = $this->getJson('/api/order-items');

        $response->assertUnauthorized();
    }

    // مدیر می‌تواند همه اقلام را مشاهده کند
    public function test_admin_can_view_all_order_items(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createCustomer();

        $order = $this->createOrder($customer);
        $product = $this->createProduct();
        $item = $this->createOrderItem($order, $product);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/order-items');

        $response->assertOk()
            ->assertJsonFragment([
                'id' => $item->id,
            ]);
    }

    // مدیر می‌تواند هر قلمی را مشاهده کند
    public function test_admin_can_show_any_order_item(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createCustomer();

        $order = $this->createOrder($customer);
        $product = $this->createProduct();
        $item = $this->createOrderItem($order, $product);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/admin/order-items/{$item->id}");

        $response->assertOk()
            ->assertJsonFragment([
                'id' => $item->id,
            ]);
    }

    // مدیر می‌تواند هر قلمی را ویرایش کند
    public function test_admin_can_update_any_order_item_and_total_price(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createCustomer();

        $order = $this->createOrder($customer);
        $product = $this->createProduct();
        $item = $this->createOrderItem($order, $product);

        $response = $this->actingAs($admin, 'sanctum')
            ->putJson("/api/admin/order-items/{$item->id}", [
                'quantity' => 4,
            ]);

        $response->assertOk();

        $this->assertDatabaseHas('order_items', [
            'id' => $item->id,
            'quantity' => 4,
        ]);

        $this->assertEquals(
            100000000,
            (float) $order->fresh()->total_price
        );
    }

    // مدیر می‌تواند هر قلمی را حذف کند
    public function test_admin_can_delete_any_order_item(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createCustomer();

        $order = $this->createOrder($customer);
        $product = $this->createProduct();
        $item = $this->createOrderItem($order, $product);

        $response = $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/admin/order-items/{$item->id}");

        $response->assertOk();

        $this->assertDatabaseMissing('order_items', [
            'id' => $item->id,
        ]);

        $this->assertEquals(
            0,
            (float) $order->fresh()->total_price
        );
    }

    // مدیر می‌تواند به هر سفارشی قلم اضافه کند
    public function test_admin_can_add_item_to_any_order(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createCustomer();

        $order = $this->createOrder($customer);
        $product = $this->createProduct();

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/orders/{$order->id}/order-items", [
                'product_id' => $product->id,
                'quantity' => 3,
            ]);

        $response->assertCreated();

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ]);

        $this->assertEquals(
            75000000,
            (float) $order->fresh()->total_price
        );
    }
}
