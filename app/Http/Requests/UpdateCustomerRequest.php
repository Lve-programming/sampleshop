<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $customer = $this->route('customer');

        return [
            'full_name' => 'required|string|max:255',

            'phone_number' => [
                'required',
                'string',
                'max:11',
                Rule::unique('customers', 'phone_number')->ignore($customer),
            ],

            'password' => 'nullable|string|min:8',
            'adress' => 'nullable|string|max:255',
            'is_active' => 'required|boolean',
        ];
    }
}
