<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    // ایجاد دسته بندی برای استفاده در تست ها
    private function createCategory(): Category
    {
        return Category::create([
            'name' => 'لوازم دیجیتال',
            'parent_id' => null,
        ]);
    }

    // تست ثبت محصول
    public function test_product_can_be_created(): void
    {
        $category = $this->createCategory();

        $response = $this->postJson('/api/products', [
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

    // تست نمایش محصولات
    public function test_products_can_be_listed(): void
    {
        $category = $this->createCategory();

        $product = Product::create([
            'pro_name' => 'لپ تاپ ایسوس',
            'description' => 'توضیحات محصول',
            'price' => 45000000,
            'count' => 10,
            'is_active' => true,
        ]);

        $product->categories()->attach($category->id);

        $response = $this->getJson('/api/products');

        $response->assertOk()
            ->assertJsonFragment([
                'pro_name' => 'لپ تاپ ایسوس',
            ]);
    }

    // تست نمایش یک محصول
    public function test_product_can_be_shown(): void
    {
        $category = $this->createCategory();

        $product = Product::create([
            'pro_name' => 'لپ تاپ ایسوس',
            'description' => 'توضیحات محصول',
            'price' => 45000000,
            'count' => 10,
            'is_active' => true,
        ]);

        $product->categories()->attach($category->id);

        $response = $this->getJson(
            "/api/products/{$product->id}"
        );

        $response->assertOk()
            ->assertJsonFragment([
                'pro_name' => 'لپ تاپ ایسوس',
            ]);
    }

    // تست ویرایش محصول
    public function test_product_can_be_updated(): void
    {
        $category = $this->createCategory();

        $product = Product::create([
            'pro_name' => 'لپ تاپ ایسوس',
            'description' => 'توضیحات محصول',
            'price' => 45000000,
            'count' => 10,
            'is_active' => true,
        ]);

        $response = $this->putJson(
            "/api/products/{$product->id}",
            [
                'pro_name' => 'لپ تاپ دل',
                'description' => 'توضیحات جدید',
                'price' => 50000000,
                'count' => 5,
                'is_active' => true,
                'categories' => [$category->id],
            ]
        );

        $response->assertOk();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'pro_name' => 'لپ تاپ دل',
            'price' => 50000000,
        ]);
    }

    // تست حذف محصول
    public function test_product_can_be_deleted(): void
    {
        $product = Product::create([
            'pro_name' => 'لپ تاپ ایسوس',
            'description' => 'توضیحات محصول',
            'price' => 45000000,
            'count' => 10,
            'is_active' => true,
        ]);

        $response = $this->deleteJson(
            "/api/products/{$product->id}"
        );

        $response->assertOk();

        $this->assertDatabaseMissing('products', [
            'id' => $product->id,
        ]);
    }

    // تست اعتبارسنجی قیمت منفی
    public function test_product_price_must_not_be_negative(): void
    {
        $category = $this->createCategory();

        $response = $this->postJson('/api/products', [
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
