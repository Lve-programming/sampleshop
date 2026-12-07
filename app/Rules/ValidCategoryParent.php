<?php

namespace App\Rules;

use App\Models\Category;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidCategoryParent implements ValidationRule
{
    
    private ?int $currentCategoryId;

    public function __construct(?int $currentCategoryId = null)
    {
        $this->currentCategoryId = $currentCategoryId;
    }

    public function validate(
        string $attribute,
        mixed $value,
        Closure $fail
    ): void {

        $maxDepth = config('categories.max_depth', 3);

        // دریافت دسته‌بندی فعلی در زمان ویرایش
        $category = $this->currentCategoryId
            ? Category::find($this->currentCategoryId)
            : null;

        // محاسبه ارتفاع زیرشاخه‌های دسته‌بندی فعلی
        $subtreeDepth = $category
            ? $category->getMaxSubtreeDepth()
            : 1;

        // اگر دسته‌بندی والد انتخاب نشده باشد
        if ($value === null) {
            if ($subtreeDepth > $maxDepth) {
                $fail('عمق دسته‌بندی از حداکثر تعداد سطوح مجاز بیشتر است.');
            }

            return;
        }

        // دریافت والد انتخاب‌شده
        $parent = Category::find($value);

        if (!$parent) {
            return;
        }

        // جلوگیری از انتخاب خود دسته‌بندی به عنوان والد
        if ($category && $category->id === $parent->id) {
            $fail('یک دسته‌بندی نمی‌تواند والد خودش باشد.');
            return;
        }

        // جلوگیری از انتخاب زیرمجموعه به عنوان والد
        if ($category && $this->isDescendant($parent, $category->id)) {
            $fail('امکان انتخاب زیرمجموعه به عنوان والد وجود ندارد.');
            return;
        }

        // محاسبه عمق والد انتخاب‌شده
        $parentDepth = $parent->getDepth();

        // محاسبه عمق نهایی ساختار
        $finalDepth = $parentDepth + $subtreeDepth;

        // بررسی حداکثر عمق مجاز
        if ($finalDepth > $maxDepth) {
            $fail('عمق دسته‌بندی از حداکثر تعداد سطوح مجاز بیشتر است.');
        }
    }
   
    // بررسی اینکه دسته‌بندی موردنظر زیرمجموعه دسته‌بندی فعلی است یا خیر
    private function isDescendant(
        Category $category,
        int $ancestorId
    ): bool {

        while ($category->parent) {
            $category = $category->parent;

            if ($category->id === $ancestorId) {
                return true;
            }
        }

        return false;
    }
}
