<?php

namespace App\Http\Requests\Admin;

use App\Models\Announcement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:10000'],
            'level' => ['required', Rule::in(Announcement::LEVELS)],
            'is_pinned' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:published_at'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => __('app.fields.title'),
            'body' => __('app.fields.message'),
            'level' => __('app.fields.level'),
            'published_at' => __('app.fields.publish_at'),
            'expires_at' => __('app.fields.expires_at'),
        ];
    }
}
