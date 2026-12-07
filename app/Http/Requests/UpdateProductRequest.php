<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {

        return [
            'pro_name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'count' => 'required|integer|min:0',
            'is_active' => 'required|boolean',
            'categories' => 'required|array|min:1',
            'categories.*' => 'required|integer|exists:categories,id',
        ];
    }
}
