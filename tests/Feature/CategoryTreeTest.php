<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CategoryTreeTest extends TestCase
{
    use RefreshDatabase;

    private function createCategory(?Category $parent = null): Category
    {
        return Category::query()->forceCreate([
            'name' => 'Category ' . uniqid(),
            'parent_id' => $parent?->id,
        ]);
    }

    public function test_index_returns_all_categories_as_tree(): void
    {
        // ایجاد ساختار دسته‌بندی
        $parent = $this->createCategory();
        $child = $this->createCategory($parent);
        $grandchild = $this->createCategory($child);

        $anotherParent = $this->createCategory();

        // ارسال درخواست به API
        $response = $this->getJson('/api/categories');

        // بررسی وضعیت پاسخ
        $response->assertOk();

        // بررسی تعداد دسته‌بندی‌های اصلی
        $response->assertJsonCount(2, 'data');

        // بررسی ساختار درختی
        $response->assertJsonFragment([
            'id' => $parent->id,
            'name' => $parent->name,
        ]);

        $response->assertJsonFragment([
            'id' => $child->id,
            'name' => $child->name,
        ]);

        $response->assertJsonFragment([
            'id' => $grandchild->id,
            'name' => $grandchild->name,
        ]);

        $response->assertJsonFragment([
            'id' => $anotherParent->id,
            'name' => $anotherParent->name,
        ]);
    }

    public function test_show_returns_category_and_all_its_descendants(): void
    {
        // ایجاد ساختار دسته‌بندی
        $parent = $this->createCategory();
        $child = $this->createCategory($parent);
        $grandchild = $this->createCategory($child);

        // ایجاد دسته‌بندی مستقل
        $anotherParent = $this->createCategory();

        // درخواست دریافت دسته‌بندی مشخص
        $response = $this->getJson(
            "/api/categories/{$parent->id}"
        );

        // بررسی وضعیت پاسخ
        $response->assertOk();

        // بررسی اطلاعات دسته‌بندی اصلی
        $response->assertJsonPath('data.id', $parent->id);

        // بررسی زیرمجموعه
        $response->assertJsonPath(
            'data.children.0.id',
            $child->id
        );

        // بررسی زیرمجموعه در سطح بعدی
        $response->assertJsonPath(
            'data.children.0.children.0.id',
            $grandchild->id
        );

        // بررسی عدم بازگشت دسته‌بندی مستقل
        $response->assertJsonMissing([
            'id' => $anotherParent->id,
        ]);
    }

    public function test_show_returns_404_for_nonexistent_category(): void
    {
        $response = $this->getJson('/api/categories/999999');

        $response->assertNotFound();
    }
}
