<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'pro_name',
        'description',
        'price',
        'count',
        'is_active',
    ];
   

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
    public function categories()
    {
        return $this->belongsToMany(
            Category::class,
            'products_categories',
            'product_id',
            'category_id'
        );
    }
}
