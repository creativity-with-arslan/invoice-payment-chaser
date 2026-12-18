<?php

namespace App\Listeners;

use App\Enums\InvoiceStatus;
use App\Models\EmailLog;
use App\Models\Invoice;
use App\Services\InvoiceStatusService;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Log;

class UpdateInvoiceEmailLog
{
    public function handle(MessageSent $event): void
    {
        $message = $event->sent->getOriginalMessage();

        $header = $message->getHeaders()->get('X-Email-Log-ID');

        if (! $header) {
            return;
        }

        $emailLogId = (int) $header->getBodyAsString();

        $emailLog = EmailLog::query()
            ->where('status', 'queued')
            ->find($emailLogId);

        if (! $emailLog) {
            Log::warning('Invoice email log not found or no longer queued.', [
                'email_log_id' => $emailLogId,
            ]);

            return;
        }

        $emailLog->update([
            'status' => 'sent',
            'sent_at' => now(),
            'provider_message_id' => $event->sent->getMessageId(),
            'failure_reason' => null,
        ]);

        $invoice = Invoice::query()->find($emailLog->invoice_id);

        if ($invoice && $invoice->status === InvoiceStatus::DRAFT) {
            app(InvoiceStatusService::class)->transition(
                $invoice,
                InvoiceStatus::SENT
            );
        }
    }
}
