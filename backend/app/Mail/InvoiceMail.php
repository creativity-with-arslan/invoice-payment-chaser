<?php

namespace App\Mail;
use Illuminate\Support\Facades\DB;
use Throwable;
use Illuminate\Mail\Mailables\Headers;
use App\Jobs\Middleware\SetWorkspaceContext;
use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvoiceMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public int $invoiceId,
        public int $workspaceId,
        public int $emailLogId,
        public string $paymentUrl,
        public string $pdfPath,
    ) {
        $this->onQueue('emails');
    }

    public function middleware(): array
    {
        return [
            new SetWorkspaceContext($this->workspaceId),
        ];
    }

    private function invoice(): Invoice
    {
        return Invoice::query()
            ->with(['workspace', 'client', 'items'])
            ->findOrFail($this->invoiceId);
    }

    public function envelope(): Envelope
    {
        $invoice = $this->invoice();
        $workspace = $invoice->workspace;

        return new Envelope(
            from: new Address(
                config('mail.from.address'),
                $workspace->name
            ),
            replyTo: $workspace->reply_to_email
                ? [
                    new Address(
                        $workspace->reply_to_email,
                        $workspace->name
                    ),
                ]
                : [],
            subject: 'Invoice ' . $invoice->number,
        );
    }

    public function content(): Content
    {
        $invoice = $this->invoice();

        return new Content(
            view: 'emails.invoices.send',
            with: [
                'invoice' => $invoice,
                'workspace' => $invoice->workspace,
                'paymentUrl' => $this->paymentUrl,
            ],
        );
    }

    public function attachments(): array
    {
        $invoice = $this->invoice();

        return [
            Attachment::fromStorageDisk('local', $this->pdfPath)
                ->as($invoice->number . '.pdf')
                ->withMime('application/pdf'),
        ];
    }
    public function headers(): Headers
{
    return new Headers(
        text: [
            'X-Email-Log-ID' => (string) $this->emailLogId,
        ],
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
