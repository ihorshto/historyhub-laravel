<?php

namespace App\Http\Requests\Topic;

use Illuminate\Foundation\Http\FormRequest;

class SubscribeForTopicRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email_enabled' => 'required|boolean',
            'telegram_enabled' => 'required|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'email_enabled.required' => 'The email field is required.',
            'email_enabled.boolean' => 'The email field must be a boolean.',
            'telegram_enabled.required' => 'The telegram field is required.',
            'telegram_enabled.boolean' => 'The telegram field must be a boolean.',
        ];
    }
}
