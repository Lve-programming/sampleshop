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
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
    public function categories()
    {
        return $this->belongsToMany(Category::class, 'product_categories');
    }
}
