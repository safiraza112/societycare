<?php

namespace App\Http\Requests;

use App\Enums\ComplaintPriority;
use App\Models\Complaint;
use App\Services\SettingsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Complaint::class);
    }

    public function rules(): array
    {
        $settings = app(SettingsService::class);

        return [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'location_id' => ['required', 'integer', Rule::exists('locations', 'id')->where('is_active', true)],
            'house_no' => ['nullable', 'string', 'max:30'],
            'title' => ['required', 'string', 'min:5', 'max:160'],
            'description' => ['required', 'string', 'min:15', 'max:5000'],
            'priority' => ['required', Rule::in(ComplaintPriority::values())],
            'attachments' => ['nullable', 'array', 'max:'.(int) $settings->get('max_attachments', 4)],
            'attachments.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.(int) $settings->get('max_attachment_kb', 5120)],
        ];
    }

    public function attributes(): array
    {
        return [
            'category_id' => __('app.fields.category'),
            'location_id' => __('app.fields.location'),
            'house_no' => __('app.fields.house_no'),
            'title' => __('app.fields.title'),
            'description' => __('app.fields.description'),
            'priority' => __('app.fields.priority'),
            'attachments' => __('app.fields.photos'),
            'attachments.*' => __('app.fields.photo'),
        ];
    }
}
