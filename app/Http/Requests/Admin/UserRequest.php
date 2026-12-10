<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'lowercase', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(UserRole::values())],
            'designation' => ['nullable', 'string', 'max:100'],
            'location_id' => ['nullable', Rule::requiredIf($this->input('role') === UserRole::Resident->value), 'integer', 'exists:locations,id'],
            'house_no' => ['nullable', Rule::requiredIf($this->input('role') === UserRole::Resident->value), 'string', 'max:30'],
            'locale' => ['nullable', Rule::in(User::SUPPORTED_LOCALES)],
            'can_submit_duplicates' => ['nullable', 'boolean'],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::defaults()],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => __('app.fields.name'),
            'email' => __('app.fields.email'),
            'phone' => __('app.fields.phone'),
            'role' => __('app.fields.role'),
            'designation' => __('app.fields.designation'),
            'location_id' => __('app.fields.block'),
            'house_no' => __('app.fields.house_no'),
            'password' => __('app.fields.password'),
        ];
    }
}
