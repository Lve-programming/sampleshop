<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{

    protected $fillable = [
        'name',
        'description',
        'parent_id',
    ];

    public function getDepth(): int
    {
        if (!$this->parent) {
            return 1;
        }

        return $this->parent->getDepth() + 1;
    }

    public function getMaxSubtreeDepth(): int
    {
        $children = $this->children;

        if ($children->isEmpty()) {
            return 1;
        }

        return 1 + $children->max(
            fn($child) => $child->getMaxSubtreeDepth()
        );
    }

    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    public function childrenRecursive()
    {
        return $this->children()->with('childrenRecursive');
    }


    public function products()
    {
        return $this->belongsToMany(
            Product::class,
            'product_categories',
            'category_id',
            'product_id'
        );
    }
}
