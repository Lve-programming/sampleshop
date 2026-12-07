<?php

namespace App\Http\Controllers;
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with('categories')->get();

        return response()->json($products);
    }

    public function store(StoreProductRequest $request)
    {
        $validated = $request->validated();

        $categories = $validated['categories'];

        unset($validated['categories']);

        $product = Product::create($validated);

        $product->categories()->sync($categories);

        return response()->json(
            $product->load('categories'),
            201
        );
    }

    public function show(Product $product)
    {
        return response()->json(
            $product->load('categories')
        );
    }

    public function update(
        UpdateProductRequest $request,
        Product $product
    ) {
        $validated = $request->validated();

        $categories = $validated['categories'];

        unset($validated['categories']);

        $product->update($validated);

        $product->categories()->sync($categories);

        return response()->json(
            $product->load('categories')
        );
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return response()->json([
            'message' => 'محصول با موفقیت حذف شد.'
        ]);
    }
}
