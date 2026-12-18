<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreInvoiceRequest;
use App\Http\Requests\Api\V1\UpdateInvoiceRequest;
use App\Http\Resources\Api\V1\InvoiceResource;
use App\Jobs\SendInvoiceEmailJob;
use App\Models\EmailLog;
use App\Models\Invoice;
use App\Services\InvoicePdfService;
use App\Services\InvoiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly InvoiceService $invoiceService,
        private readonly InvoicePdfService $invoicePdfService
    ) {
    }

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Invoice::class);

        $invoices = $this->invoiceService->list(
            $request->only(['search', 'status', 'client_id'])
        );

        return InvoiceResource::collection($invoices);
    }

    public function store(StoreInvoiceRequest $request)
    {
        Gate::authorize('create', Invoice::class);

        $invoice = $this->invoiceService->create(
            $request->validated()
        );

        return (new InvoiceResource($invoice))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $invoice)
    {
        $invoice = Invoice::query()->findOrFail($invoice);

        Gate::authorize('view', $invoice);

        return new InvoiceResource(
            $this->invoiceService->find($invoice)
        );
    }

    public function pdf(int $invoice)
    {
        $invoice = Invoice::query()->findOrFail($invoice);

        Gate::authorize('view', $invoice);

        $path = $this->invoicePdfService->generate($invoice);

        return Storage::disk('local')->download(
            $path,
            $invoice->number . '.pdf',
            ['Content-Type' => 'application/pdf']
        );
    }

    /**
     * Queue an invoice email for sending.
     */
    public function send(int $invoice): JsonResponse
    {
        $invoice = Invoice::query()
            ->with('client')
            ->findOrFail($invoice);

        Gate::authorize('send', $invoice);

        if (! $invoice->client?->email) {
            return response()->json([
                'message' => 'The client does not have an email address.',
            ], 422);
        }

        $allowedStatuses = [
            InvoiceStatus::DRAFT,
            InvoiceStatus::SENT,
            InvoiceStatus::VIEWED,
            InvoiceStatus::PARTIALLY_PAID,
            InvoiceStatus::OVERDUE,
        ];

        if (! in_array($invoice->status, $allowedStatuses, true)) {
            return response()->json([
                'message' => 'This invoice cannot be emailed in its current status.',
            ], 422);
        }

        $emailLog = DB::transaction(function () use ($invoice) {
            return EmailLog::create([
                'invoice_id' => $invoice->id,
                'type' => 'invoice',
                'to' => $invoice->client->email,
                'status' => 'queued',
            ]);
        });

        SendInvoiceEmailJob::dispatch(
            $invoice->id,
            (int) $invoice->workspace_id,
            $emailLog->id
        );

        return response()->json([
            'message' => 'Invoice email has been queued successfully.',
            'email_log_id' => $emailLog->id,
            'status' => $emailLog->status,
        ], 202);
    }

    public function update(
        UpdateInvoiceRequest $request,
        int $invoice
    ) {
        $invoice = Invoice::query()->findOrFail($invoice);

        Gate::authorize('update', $invoice);

        $updatedInvoice = $this->invoiceService->update(
            $invoice,
            $request->validated()
        );

        return new InvoiceResource($updatedInvoice);
    }

    public function destroy(int $invoice): JsonResponse
    {
        $invoice = Invoice::query()->findOrFail($invoice);

        Gate::authorize('delete', $invoice);

        $this->invoiceService->delete($invoice);

        return response()->json([
            'message' => 'Invoice deleted successfully.',
        ]);
    }
}
