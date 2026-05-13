<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->hasRole('Admin');
    }

    public function rules(): array
    {
        $userId = $this->route('user')->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:255', Rule::unique('users', 'username')->ignore($userId)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'phone' => ['nullable', 'string', 'max:30'],
            'designation' => ['nullable', 'string', 'max:255'],
            'role' => ['required', Rule::in([
                'Store Manager',
                'Sales',
                'Accounts',
                'Delivery',
                'Billing'
            ])],
            'status' => ['nullable', 'boolean'],
            'can_login' => ['nullable', 'boolean'],
            'reset_password' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $canLogin = (bool) $this->input('can_login');

            if ($canLogin && empty($this->email)) {
                $validator->errors()->add('email', 'Email is required when login access is enabled.');
            }
        });
    }
}
