<?php

namespace App\Services;

use App\Models\InvoiceCounter;
use App\Support\CurrentWorkspace;
use Illuminate\Support\Facades\DB;
use LogicException;

class InvoiceNumberService
{
    public function __construct(
        private readonly CurrentWorkspace $currentWorkspace
    ) {
    }

    public function nextNumber(): string
    {
        $workspaceId = $this->currentWorkspace->id();

        if ($workspaceId === null) {
            throw new LogicException(
                'An active workspace is required to generate an invoice number.'
            );
        }

        return DB::transaction(function () use ($workspaceId) {
            // Create the counter if this workspace has none.
            DB::table('invoice_counters')->insertOrIgnore([
                'workspace_id' => $workspaceId,
                'last_number' => 0,
            ]);

            // Lock this workspace's counter during the update.
            $counter = InvoiceCounter::query()
                ->lockForUpdate()
                ->firstOrFail();

            $counter->increment('last_number');

            return 'INV-' . str_pad(
                (string) $counter->fresh()->last_number,
                4,
                '0',
                STR_PAD_LEFT
            );
        });
    }
}
