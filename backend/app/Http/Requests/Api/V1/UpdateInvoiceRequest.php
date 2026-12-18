<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:clients,id',
            ],
            'issue_date' => ['sometimes', 'required', 'date'],
            'due_date' => [
                'sometimes',
                'required',
                'date',
            ],
            'currency' => [
                'sometimes',
                'required',
                'string',
                'size:3',
                'regex:/^[A-Za-z]{3}$/',
            ],
            'discount_total' => [
                'sometimes',
                'required',
                'integer',
                'min:0',
            ],
            'notes' => ['sometimes', 'nullable', 'string', 'max:10000'],

            'items' => ['sometimes', 'required', 'array', 'min:1'],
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
