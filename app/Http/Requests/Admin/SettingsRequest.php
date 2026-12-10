<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'society_name' => ['required', 'string', 'max:120'],
            'society_address' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'tracking_prefix' => ['required', 'string', 'alpha', 'min:2', 'max:5'],
            'duplicate_policy' => ['required', Rule::in([SettingsService::DUPLICATE_STRICT, SettingsService::DUPLICATE_ALLOW])],
            'duplicate_match_scope' => ['required', Rule::in(['user', 'user_or_unit'])],
            'max_attachments' => ['required', 'integer', 'between:1,10'],
            'max_attachment_kb' => ['required', 'integer', 'between:256,20480'],
            'default_locale' => ['required', Rule::in(User::SUPPORTED_LOCALES)],
            'allow_registration' => ['nullable', 'boolean'],
            'email_notifications' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'society_name' => __('app.settings.society_name'),
            'tracking_prefix' => __('app.settings.tracking_prefix'),
            'duplicate_policy' => __('app.settings.duplicate_policy'),
            'max_attachments' => __('app.settings.max_attachments'),
            'max_attachment_kb' => __('app.settings.max_attachment_kb'),
        ];
    }
}
