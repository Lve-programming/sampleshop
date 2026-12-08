<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ProductTest extends TestCase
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

    // ایجاد مشتری
    private function createCustomer(): User
    {
        $user = User::create([
            'full_name' => 'احمد احمدی',
            'phone_number' => '09' . fake()->unique()->numerify('#########'),
            'password' => 'password123',
            'is_active' => true,
        ]);

        $user->roles()->attach(
            Role::where('name', 'customer')->first()
        );

        return $user;
    }

    // ایجاد مدیر
    private function createAdmin(): User
    {
        $user = User::create([
            'full_name' => 'مدیر سیستم',
            'phone_number' => '09' . fake()->unique()->numerify('#########'),
            'password' => 'password123',
            'is_active' => true,
        ]);

        $user->roles()->attach(
            Role::where('name', 'admin')->first()
        );

        return $user;
    }

    // ایجاد دسته بندی
    private function createCategory(): Category
    {
        return Category::create([
            'name' => 'لوازم دیجیتال',
            'parent_id' => null,
        ]);
    }

    // ایجاد محصول
    private function createProduct(): Product
    {
        return Product::create([
            'pro_name' => 'لپ تاپ ایسوس',
            'description' => 'توضیحات محصول',
            'price' => 45000000,
            'count' => 10,
            'is_active' => true,
        ]);
    }

    // مهمان می‌تواند محصولات را ببیند
    public function test_guest_can_list_products(): void
    {
        $product = $this->createProduct();

        $response = $this->getJson('/api/products');

        $response->assertOk()
            ->assertJsonFragment([
                'pro_name' => $product->pro_name,
            ]);
    }

    // مهمان می‌تواند یک محصول را ببیند
    public function test_guest_can_show_product(): void
    {
        $product = $this->createProduct();

        $response = $this->getJson("/api/products/{$product->id}");

        $response->assertOk()
            ->assertJsonFragment([
                'pro_name' => $product->pro_name,
            ]);
    }

    // مشتری می‌تواند محصولات را ببیند
    public function test_customer_can_list_products(): void
    {
        $user = $this->createCustomer();
        $product = $this->createProduct();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/products');

        $response->assertOk()
            ->assertJsonFragment([
                'pro_name' => $product->pro_name,
            ]);
    }

    // مدیر می‌تواند محصول ثبت کند
    public function test_admin_can_create_product(): void
    {
        $admin = $this->createAdmin();
        $category = $this->createCategory();

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/products', [
                'pro_name' => 'لپ تاپ ایسوس',
                'description' => 'لپ تاپ مناسب کارهای روزمره',
                'price' => 45000000,
                'count' => 10,
                'is_active' => true,
                'categories' => [$category->id],
            ]);

        $response->assertCreated();

        $this->assertDatabaseHas('products', [
            'pro_name' => 'لپ تاپ ایسوس',
            'price' => 45000000,
            'count' => 10,
        ]);

        $this->assertDatabaseHas('products_categories', [
            'category_id' => $category->id,
        ]);
    }

    // مشتری نمی‌تواند محصول ثبت کند
    public function test_customer_cannot_create_product(): void
    {
        $user = $this->createCustomer();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/admin/products', [
                'pro_name' => 'لپ تاپ ایسوس',
                'description' => 'توضیحات محصول',
                'price' => 45000000,
                'count' => 10,
                'is_active' => true,
            ]);

        $response->assertForbidden();
    }

    // مهمان نمی‌تواند محصول ثبت کند
    public function test_guest_cannot_create_product(): void
    {
        $response = $this->postJson('/api/admin/products', [
            'pro_name' => 'لپ تاپ ایسوس',
            'description' => 'توضیحات محصول',
            'price' => 45000000,
            'count' => 10,
            'is_active' => true,
        ]);

        $response->assertUnauthorized();
    }

    // مدیر می‌تواند محصول را ویرایش کند
    public function test_admin_can_update_product(): void
    {
        $admin = $this->createAdmin();
        $product = $this->createProduct();
        $category = $this->createCategory();

        $response = $this->actingAs($admin, 'sanctum')
            ->putJson("/api/admin/products/{$product->id}", [
                'pro_name' => 'لپ تاپ دل',
                'description' => 'توضیحات جدید',
                'price' => 50000000,
                'count' => 5,
                'is_active' => true,
                'categories' => [$category->id],
            ]);

        $response->assertOk();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'pro_name' => 'لپ تاپ دل',
            'price' => 50000000,
        ]);
    }

    // مشتری نمی‌تواند محصول را ویرایش کند
    public function test_customer_cannot_update_product(): void
    {
        $user = $this->createCustomer();
        $product = $this->createProduct();

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/admin/products/{$product->id}", [
                'pro_name' => 'لپ تاپ دل',
                'price' => 50000000,
            ]);

        $response->assertForbidden();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'pro_name' => 'لپ تاپ ایسوس',
        ]);
    }

    // مدیر می‌تواند محصول را حذف کند
    public function test_admin_can_delete_product(): void
    {
        $admin = $this->createAdmin();
        $product = $this->createProduct();

        $response = $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/admin/products/{$product->id}");

        $response->assertOk();

        $this->assertDatabaseMissing('products', [
            'id' => $product->id,
        ]);
    }

    // مشتری نمی‌تواند محصول را حذف کند
    public function test_customer_cannot_delete_product(): void
    {
        $user = $this->createCustomer();
        $product = $this->createProduct();

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/admin/products/{$product->id}");

        $response->assertForbidden();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
        ]);
    }

    // اعتبارسنجی قیمت منفی
    public function test_product_price_must_not_be_negative(): void
    {
        $admin = $this->createAdmin();
        $category = $this->createCategory();

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/products', [
                'pro_name' => 'لپ تاپ ایسوس',
                'description' => 'توضیحات محصول',
                'price' => -1000,
                'count' => 10,
                'is_active' => true,
                'categories' => [$category->id],
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['price']);
    }
}
