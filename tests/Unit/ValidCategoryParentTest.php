<?php
namespace Tests\Unit;
use Tests\TestCase;
use App\Models\Category;
use App\Rules\ValidCategoryParent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;

class ValidCategoryParentTest extends TestCase
{
    use RefreshDatabase;

    private int $maxDepth;

    protected function setUp(): void
    {
        parent::setUp();

        $this->maxDepth = config('categories.max_depth', 3);
    }

    // ساخت یک دسته‌بندی آزمایشی
    private function createCategory(?Category $parent = null): Category
    {
        return Category::query()->forceCreate([
            'name' => 'Category ' . uniqid(),
            'parent_id' => $parent?->id,
        ]);
    }

    // اجرای اعتبارسنجی
    private function validateParent(
        ?int $currentCategoryId,
        ?int $parentId
    ): bool {
        $validator = Validator::make(
            ['parent_id' => $parentId],
            [
                'parent_id' => [
                    new ValidCategoryParent($currentCategoryId),
                ],
            ]
        );

        return !$validator->fails();
    }

    // ۱. اجازه ایجاد دسته بدون والد
    public function test_allows_category_without_parent(): void
    {
        $this->assertTrue(
            $this->validateParent(null, null)
        );
    }

    // ۲. اجازه انتخاب والد معتبر
    public function test_allows_valid_parent(): void
    {
        $parent = $this->createCategory();

        $this->assertTrue(
            $this->validateParent(null, $parent->id)
        );
    }

    // ۳. جلوگیری از انتخاب خود دسته به عنوان والد
    public function test_prevents_category_from_being_its_own_parent(): void
    {
        $category = $this->createCategory();

        $this->assertFalse(
            $this->validateParent(
                $category->id,
                $category->id
            )
        );
    }

    // ۴. جلوگیری از انتخاب زیرمجموعه به عنوان والد
    public function test_prevents_selecting_descendant_as_parent(): void
    {
        $parent = $this->createCategory();

        $child = $this->createCategory($parent);

        $this->assertFalse(
            $this->validateParent(
                $parent->id,
                $child->id
            )
        );
    }

    public function test_prevents_creating_category_beyond_max_depth(): void
    {
        $parent = null;

        // ساخت زنجیره‌ای از دسته‌بندی‌ها تا حداکثر عمق مجاز
        for ($i = 1; $i <= $this->maxDepth; $i++) {
            $parent = $this->createCategory($parent);
        }

        // تلاش برای ایجاد یک سطح بیشتر از حد مجاز
        $this->assertFalse(
            $this->validateParent(null, $parent->id)
        );
    }

    // ۶. اجازه انتقال دسته به والد معتبر
    public function test_allows_moving_category_to_valid_parent(): void
    {
        $category = $this->createCategory();

        $this->createCategory($category);

        $newParent = $this->createCategory();

        $this->assertTrue(
            $this->validateParent(
                $category->id,
                $newParent->id
            )
        );
    }

    // ۷. جلوگیری از انتقال زیرشاخه به عمق غیرمجاز
    public function test_prevents_moving_subtree_beyond_max_depth(): void
    {
        // ایجاد دسته‌بندی اصلی با یک زیرشاخه
        $category = $this->createCategory();
        $this->createCategory($category);

        // ایجاد زنجیره والد جدید تا حداکثر عمق مجاز
        $newParent = null;

        for ($i = 1; $i <= $this->maxDepth; $i++) {
            $newParent = $this->createCategory($newParent);
        }

        // تلاش برای انتقال دسته‌بندی به عمق غیرمجاز
        $this->assertFalse(
            $this->validateParent(
                $category->id,
                $newParent->id
            )
        );
    }
}
