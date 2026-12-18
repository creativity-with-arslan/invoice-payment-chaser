<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\Invoice;
use App\Support\CurrentWorkspace;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;

class InvoiceService
{
    public function __construct(
        private readonly CurrentWorkspace $currentWorkspace,
        private readonly InvoiceCalculator $calculator,
        private readonly InvoiceNumberService $numberService
    ) {
    }

    public function list(array $filters = []): LengthAwarePaginator
    {
        $query = Invoice::query()
            ->with('client');

        if (! empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($builder) use ($search) {
                $builder->where('number', 'like', "%{$search}%")
                    ->orWhereHas('client', function ($clientQuery) use ($search) {
                        $clientQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('company', 'like', "%{$search}%");
                    });
            });
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['client_id'])) {
            $query->where('client_id', $filters['client_id']);
        }

        return $query
            ->latest()
            ->paginate(15)
            ->withQueryString();
    }

    public function create(array $data): Invoice
    {
        return DB::transaction(function () use ($data) {
            $client = Client::query()
                ->findOrFail($data['client_id']);

            $workspace = $this->currentWorkspace->get();

            if (! $workspace || $client->workspace_id !== $workspace->id) {
                throw ValidationException::withMessages([
                    'client_id' => 'The selected client does not belong to this workspace.',
                ]);
            }

            $discount = (int) ($data['discount_total'] ?? 0);

            $calculation = $this->calculator->calculate(
                $data['items'],
                $discount
            );

            $invoice = Invoice::create([
                'client_id' => $client->id,
                'number' => $this->numberService->nextNumber(),
                'status' => InvoiceStatus::DRAFT,
                'issue_date' => $data['issue_date'],
                'due_date' => $data['due_date'],
                'currency' => strtoupper(
                    $data['currency'] ?? $workspace->currency
                ),
                'subtotal' => $calculation['subtotal'],
                'tax_total' => $calculation['tax_total'],
                'discount_total' => $calculation['discount_total'],
                'total' => $calculation['total'],
                'amount_paid' => 0,
                'notes' => $data['notes'] ?? null,
                'public_token' => (string) Str::ulid(),
            ]);

            $invoice->items()->createMany(
                $calculation['items']
            );

            return $invoice->load(['client', 'items']);
        });
    }

    public function find(Invoice $invoice): Invoice
    {
        return $invoice->load(['client', 'items']);
    }

    public function update(Invoice $invoice, array $data): Invoice
    {
        return DB::transaction(function () use ($invoice, $data) {
            $invoice = Invoice::query()
                ->lockForUpdate()
                ->findOrFail($invoice->id);

            if ($invoice->status !== InvoiceStatus::DRAFT) {
                throw ValidationException::withMessages([
                    'invoice' => 'Only draft invoices can be edited.',
                ]);
            }

            if (isset($data['client_id'])) {
                $client = Client::query()
                    ->findOrFail($data['client_id']);

                if ($client->workspace_id !== $this->currentWorkspace->id()) {
                    throw ValidationException::withMessages([
                        'client_id' => 'The selected client does not belong to this workspace.',
                    ]);
                }
            }

            $items = $data['items'] ?? $invoice->items
                ->map(fn ($item) => [
                    'description' => $item->description,
                    'quantity' => (string) $item->quantity,
                    'unit_price' => $item->unit_price,
                    'tax_rate' => (string) $item->tax_rate,
                ])
                ->all();

            $discount = (int) (
                $data['discount_total'] ?? $invoice->discount_total
            );

            $calculation = $this->calculator->calculate(
                $items,
                $discount
            );

            $invoice->fill([
                'client_id' => $data['client_id'] ?? $invoice->client_id,
                'issue_date' => $data['issue_date'] ?? $invoice->issue_date,
                'due_date' => $data['due_date'] ?? $invoice->due_date,
                'currency' => strtoupper(
                    $data['currency'] ?? $invoice->currency
                ),
                'subtotal' => $calculation['subtotal'],
                'tax_total' => $calculation['tax_total'],
                'discount_total' => $calculation['discount_total'],
                'total' => $calculation['total'],
                'notes' => $data['notes'] ?? $invoice->notes,
            ]);

            $invoice->save();

            if (array_key_exists('items', $data)) {
                $invoice->items()->delete();

                $invoice->items()->createMany(
                    $calculation['items']
                );
            }

            return $invoice->load(['client', 'items']);
        });
    }

    public function delete(Invoice $invoice): void
    {
        if ($invoice->status !== InvoiceStatus::DRAFT) {
            throw ValidationException::withMessages([
                'invoice' => 'Only draft invoices can be deleted.',
            ]);
        }

        $invoice->delete();
    }
}
