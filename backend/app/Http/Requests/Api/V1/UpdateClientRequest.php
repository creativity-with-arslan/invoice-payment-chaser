<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'company' => ['sometimes', 'nullable', 'string', 'max:255'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'extra_emails' => ['sometimes', 'nullable', 'array'],
            'extra_emails.*' => ['email', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:50'],

            'address_line_1' => ['sometimes', 'nullable', 'string', 'max:255'],
            'address_line_2' => ['sometimes', 'nullable', 'string', 'max:255'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'state' => ['sometimes', 'nullable', 'string', 'max:100'],
            'postal_code' => ['sometimes', 'nullable', 'string', 'max:30'],
            'country' => ['sometimes', 'nullable', 'string', 'max:100'],

            'tax_id' => ['sometimes', 'nullable', 'string', 'max:100'],
            'default_currency' => [
                'sometimes', 'nullable', 'string', 'size:3',
                'regex:/^[A-Za-z]{3}$/',
            ],
            'default_payment_terms_days' => [
                'sometimes', 'nullable', 'integer', 'min:0', 'max:365',
            ],
            'notes' => ['sometimes', 'nullable', 'string'],
            'reminders_enabled' => ['sometimes', 'boolean'],
        ];
    }
}
