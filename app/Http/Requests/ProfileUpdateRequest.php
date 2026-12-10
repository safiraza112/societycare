<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($this->user()->id)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,30}$/'],
            'locale' => ['required', Rule::in(User::SUPPORTED_LOCALES)],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => __('app.fields.name'),
            'email' => __('app.fields.email'),
            'phone' => __('app.fields.phone'),
            'locale' => __('app.fields.language'),
        ];
    }
}
