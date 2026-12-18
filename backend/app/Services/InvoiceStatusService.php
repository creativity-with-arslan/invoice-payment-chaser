<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use DomainException;

class InvoiceStatusService
{
    private const TRANSITIONS = [
        'draft' => ['sent', 'void'],
        'sent' => [
            'viewed',
            'partially_paid',
            'paid',
            'overdue',
            'void',
        ],
        'viewed' => [
            'partially_paid',
            'paid',
            'overdue',
            'void',
        ],
        'partially_paid' => [
            'paid',
            'overdue',
            'void',
        ],
        'overdue' => [
            'partially_paid',
            'paid',
            'void',
        ],
        'paid' => [],
        'void' => [],
    ];

    public function transition(
        Invoice $invoice,
        InvoiceStatus $newStatus
    ): Invoice {
        $currentStatus = $invoice->status;

        if (! $currentStatus instanceof InvoiceStatus) {
            throw new DomainException(
                'Invoice has an invalid current status.'
            );
        }

        if ($currentStatus === $newStatus) {
            return $invoice;
        }

        $allowed = self::TRANSITIONS[$currentStatus->value] ?? [];

        if (! in_array($newStatus->value, $allowed, true)) {
            throw new DomainException(
                "Cannot change invoice status from {$currentStatus->value} to {$newStatus->value}."
            );
        }

        $invoice->status = $newStatus;

        if ($newStatus === InvoiceStatus::SENT) {
            $invoice->sent_at = now();
        }

        if ($newStatus === InvoiceStatus::PAID) {
            $invoice->paid_at = now();
        }

        $invoice->save();

        return $invoice->refresh();
    }
}
