<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'full_name' => 'required|string|max:255',
            'phone_number' => 'required|string|max:11|unique:customers,phone_number',
            'password' => 'required|string|min:8',
            'adress' => 'nullable|string|max:255',
            'is_active' => 'required|boolean',
        ];
    }
}
