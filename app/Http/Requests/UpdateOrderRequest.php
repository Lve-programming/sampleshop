<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => 'sometimes|required|integer|exists:customers,id',
            'total_price' => 'sometimes|required|numeric|min:0',
            'status' => 'sometimes|required|string|max:50',
        ];
    }
}
