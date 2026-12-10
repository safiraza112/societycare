<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('assign', $this->route('complaint'));
    }

    public function rules(): array
    {
        return [
            'staff_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', UserRole::Staff->value)->where('is_active', true)],
            'note' => ['nullable', 'string', 'max:1000'],
            'apply_to_linked' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['staff_id' => __('app.fields.staff'), 'note' => __('app.fields.note')];
    }
}
