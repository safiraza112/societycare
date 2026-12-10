<?php

namespace App\Http\Requests;

class UpdateComplaintRequest extends StoreComplaintRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('complaint'));
    }

    public function rules(): array
    {
        return parent::rules() + [
            'remove_attachments' => ['nullable', 'array'],
            'remove_attachments.*' => ['integer'],
        ];
    }
}
