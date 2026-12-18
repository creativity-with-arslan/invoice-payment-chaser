<?php

namespace App\Jobs;

use App\Enums\InvoiceStatus;
use App\Jobs\Middleware\SetWorkspaceContext;
use App\Mail\InvoiceMail;
use App\Models\EmailLog;
use App\Models\Invoice;
use App\Services\InvoicePdfService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

class SendInvoiceEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public int $invoiceId,
        public int $workspaceId,
        public int $emailLogId,
    ) {
        $this->onQueue('emails');
    }

    public function middleware(): array
    {
        return [
            new SetWorkspaceContext($this->workspaceId),
        ];
    }

    public function handle(InvoicePdfService $pdfService): void
    {
        $invoice = Invoice::query()
            ->with(['workspace', 'client', 'items'])
            ->findOrFail($this->invoiceId);

        $emailLog = EmailLog::query()
            ->where('invoice_id', $invoice->id)
            ->findOrFail($this->emailLogId);

        if ($emailLog->status !== 'queued') {
            return;
        }

        if (
            ! in_array($invoice->status, [
                InvoiceStatus::DRAFT,
                InvoiceStatus::SENT,
                InvoiceStatus::VIEWED,
                InvoiceStatus::PARTIALLY_PAID,
                InvoiceStatus::OVERDUE,
            ], true)
        ) {
            throw new RuntimeException(
                'This invoice cannot be emailed in its current status.'
            );
        }

        if (! $invoice->client?->email) {
            throw new RuntimeException(
                'The client does not have an email address.'
            );
        }

        $pdfPath = $pdfService->generate($invoice);

        $paymentUrl = rtrim(
            config('app.frontend_url', 'http://localhost:4200'),
            '/'
        ) . '/i/' . $invoice->public_token;

        Mail::to($invoice->client->email)->queue(
            new InvoiceMail(
                invoiceId: $invoice->id,
                workspaceId: $this->workspaceId,
                emailLogId: $emailLog->id,
                paymentUrl: $paymentUrl,
                pdfPath: $pdfPath,
            )
        );
    }

    public function failed(Throwable $exception): void
    {
        DB::table('email_logs')
            ->where('id', $this->emailLogId)
            ->where('workspace_id', $this->workspaceId)
            ->where('status', 'queued')
            ->update([
                'status' => 'failed',
                'failure_reason' => mb_substr(
                    $exception->getMessage(),
                    0,
                    60000
                ),
                'updated_at' => now(),
            ]);
    }
}
