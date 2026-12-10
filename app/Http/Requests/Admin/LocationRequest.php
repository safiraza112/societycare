<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('locations', 'name')->ignore($this->route('location'))],
            'code' => ['nullable', 'string', 'max:20', Rule::unique('locations', 'code')->ignore($this->route('location'))],
            'type' => ['required', Rule::in(['block', 'common_area'])],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => __('app.fields.name'),
            'code' => __('app.fields.code'),
            'type' => __('app.fields.type'),
            'description' => __('app.fields.description'),
        ];
    }
}
