<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\PublicInvoiceResource;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Scopes\WorkspaceScope;
use App\Services\InvoiceStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class PublicInvoiceController extends Controller
{
    public function show(
        string $token,
        InvoiceStatusService $statusService
    ): JsonResponse|PublicInvoiceResource {
        $invoice = Invoice::withoutGlobalScope(WorkspaceScope::class)
            ->where('public_token', $token)
            ->first();

        if (! $invoice) {
            return response()->json([
                'message' => 'Invoice not found.',
            ], 404);
        }

        $invoice = DB::transaction(function () use ($invoice, $statusService) {
            $lockedInvoice = Invoice::withoutGlobalScope(WorkspaceScope::class)
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedInvoice->status === InvoiceStatus::SENT) {
                $statusService->transition(
                    $lockedInvoice,
                    InvoiceStatus::VIEWED
                );
            }

            $client = Client::withoutGlobalScope(WorkspaceScope::class)
                ->where('workspace_id', $lockedInvoice->workspace_id)
                ->whereKey($lockedInvoice->client_id)
                ->first();

            $lockedInvoice->setRelation('client', $client);

            return $lockedInvoice->load([
                'items',
                'workspace',
            ]);
        });

        return new PublicInvoiceResource($invoice);
    }
}
