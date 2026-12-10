<?php

namespace App\Http\Requests\Admin;

use App\Enums\ComplaintPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('categories', 'name')->ignore($this->route('category'))],
            'icon' => ['nullable', 'string', 'max:60', 'regex:/^bi-[a-z0-9\-]+$/'],
            'description' => ['nullable', 'string', 'max:500'],
            'default_priority' => ['required', Rule::in(ComplaintPriority::values())],
            'sla_hours' => ['required', 'integer', 'min:1', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => __('app.fields.name'),
            'icon' => __('app.fields.icon'),
            'description' => __('app.fields.description'),
            'default_priority' => __('app.fields.default_priority'),
            'sla_hours' => __('app.fields.sla_hours'),
        ];
    }
}
