<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicInvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'number' => $this->number,
            'status' => $this->status?->value ?? $this->status,
            'issue_date' => $this->issue_date?->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'currency' => $this->currency,

            // Monetary values are stored in minor units.
            'subtotal' => $this->subtotal,
            'tax_total' => $this->tax_total,
            'discount_total' => $this->discount_total,
            'total' => $this->total,
            'amount_paid' => $this->amount_paid,
            'balance_due' => max(0, $this->total - $this->amount_paid),

            'workspace' => [
                'name' => $this->workspace?->name,
                'logo_url' => $this->workspace?->logo_path
                    ? url('storage/' . $this->workspace->logo_path)
                    : null,
                'brand_color' => $this->workspace?->brand_color,
            ],

            'client' => [
                'name' => $this->client?->name,
                'company' => $this->client?->company,
            ],

            'items' => $this->items->map(fn ($item) => [
                'description' => $item->description,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'tax_rate' => $item->tax_rate,
                'line_total' => $item->line_total,
            ])->values(),
        ];
    }
}
