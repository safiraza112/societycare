<?php

namespace App\Http\Requests;

use App\Enums\ComplaintStatus;
use App\Services\SettingsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StatusUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('updateStatus', $this->route('complaint'));
    }

    public function rules(): array
    {
        $settings = app(SettingsService::class);

        return [
            'status' => ['required', Rule::in(ComplaintStatus::values())],
            'remarks' => [
                Rule::requiredIf(fn () => in_array($this->input('status'), ['resolved', 'closed'], true)),
                'nullable', 'string', 'max:3000',
            ],
            'photos' => ['nullable', 'array', 'max:'.(int) $settings->get('max_attachments', 4)],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.(int) $settings->get('max_attachment_kb', 5120)],
            'apply_to_linked' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'status' => __('app.fields.status'),
            'remarks' => __('app.fields.remarks'),
            'photos' => __('app.fields.completion_photos'),
            'photos.*' => __('app.fields.photo'),
        ];
    }
}
