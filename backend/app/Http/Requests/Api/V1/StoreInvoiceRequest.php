<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'issue_date' => ['required', 'date'],
            'due_date' => [
                'required',
                'date',
                'after_or_equal:issue_date',
            ],
            'currency' => [
                'nullable',
                'string',
                'size:3',
                'regex:/^[A-Za-z]{3}$/',
            ],
            'discount_total' => ['sometimes', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:10000'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => [
                'required',
                'string',
                'max:255',
            ],
            'items.*.quantity' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,3',
            ],
            'items.*.unit_price' => [
                'required',
                'integer',
                'min:0',
            ],
            'items.*.tax_rate' => [
                'sometimes',
                'numeric',
                'min:0',
                'max:100',
                'decimal:0,4',
            ],
        ];
    }
}
