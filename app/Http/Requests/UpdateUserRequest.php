<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'full_name' => 'sometimes|required|string|max:255',

            'phone_number' => [
                'sometimes',
                'required',
                'string',
                'size:11',
                'regex:/^09[0-9]{9}$/',
                Rule::unique('users', 'phone_number')->ignore($user->id),
            ],

            'password' => 'nullable|string|min:8',

            'is_active' => 'sometimes|boolean',

            'roles' => 'sometimes|required|array|min:1',

            'roles.*' => 'required|integer|distinct|exists:roles,id',
        ];
    }
}
