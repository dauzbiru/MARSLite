<?php

namespace App\Http\Requests\Settings;

use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveApiKeyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    public function rules(): array
    {
        return [
            'key' => ['required', 'string', Rule::in(Setting::ENCRYPTED_API_KEYS)],
            'value' => ['nullable', 'string', 'max:500'],
        ];
    }
}
