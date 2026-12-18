<?php

namespace App\Http\Controllers\Api\V1;
use App\Models\Scopes\WorkspaceScope;
use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Resend\Exceptions\WebhookSignatureVerificationException;
use Resend\WebhookSignature;
use Throwable;

class ResendWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $secret = config('services.resend.webhook_secret');

        if (! is_string($secret) || $secret === '') {
            return response()->json([
                'message' => 'Webhook signing secret is not configured.',
            ], 500);
        }

        $payload = $request->getContent();

        $headers = [
            'svix-id' => $request->header('svix-id', ''),
            'svix-timestamp' => $request->header('svix-timestamp', ''),
            'svix-signature' => $request->header('svix-signature', ''),
        ];

        try {
            WebhookSignature::verify($payload, $headers, $secret);
        } catch (WebhookSignatureVerificationException $exception) {
            return response()->json([
                'message' => 'Invalid webhook signature.',
            ], 401);
        } catch (Throwable $exception) {
            return response()->json([
                'message' => 'Webhook verification failed.',
            ], 401);
        }

        $event = json_decode($payload, true);

        if (
            ! is_array($event) ||
            ! isset($event['type']) ||
            ! is_string($event['type']) ||
            ! isset($event['data']) ||
            ! is_array($event['data'])
        ) {
            return response()->json([
                'message' => 'Invalid webhook payload.',
            ], 400);
        }

        $eventId = $headers['svix-id'];
        $eventType = $event['type'];
        $providerMessageId = $event['data']['email_id'] ?? null;

        if ($eventId === '') {
            return response()->json([
                'message' => 'Missing event ID.',
            ], 400);
        }

        try {
            DB::transaction(function () use (
                $eventId,
                $eventType,
                $providerMessageId,
                $event
            ) {
                $inserted = DB::table('resend_webhook_events')
                    ->insertOrIgnore([
                        'event_id' => $eventId,
                        'event_type' => $eventType,
                        'provider_message_id' => $providerMessageId,
                        'processed_at' => now(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                // Resend may retry an event. Process it only once.
                if ($inserted === 0) {
                    return;
                }

                if (! is_string($providerMessageId) || $providerMessageId === '') {
                    return;
                }

              $emailLog = EmailLog::withoutGlobalScope(WorkspaceScope::class)
    ->where('provider_message_id', $providerMessageId)
    ->first();

                if (! $emailLog) {
                    return;
                }

                $eventTime = isset($event['created_at'])
                    ? Carbon::parse($event['created_at'])
                    : now();

                $this->updateEmailLog(
                    $emailLog,
                    $eventType,
                    $event['data'],
                    $eventTime
                );
            });
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Webhook processing failed.',
            ], 500);
        }

        return response()->json([
            'message' => 'Webhook processed.',
        ]);
    }

    private function updateEmailLog(
        EmailLog $emailLog,
        string $eventType,
        array $data,
        Carbon $eventTime
    ): void {
        $updates = [];

        switch ($eventType) {
            case 'email.delivered':
                $updates = [
                    'status' => 'delivered',
                    'delivered_at' => $eventTime,
                    'failure_reason' => null,
                ];
                break;

            case 'email.bounced':
                $updates = [
                    'status' => 'bounced',
                    'bounced_at' => $eventTime,
                    'failure_reason' => data_get(
                        $data,
                        'bounce.message',
                        'Email bounced.'
                    ),
                ];
                break;

            case 'email.opened':
                $updates = [
                    'opened_at' => $eventTime,
                ];

                if (in_array($emailLog->status, ['sent', 'delivered'], true)) {
                    $updates['status'] = 'opened';
                }
                break;

            case 'email.clicked':
                $updates = [
                    'clicked_at' => $eventTime,
                ];

                if (in_array($emailLog->status, ['sent', 'delivered', 'opened'], true)) {
                    $updates['status'] = 'clicked';
                }
                break;

            case 'email.complained':
                $updates = [
                    'status' => 'complained',
                    'complained_at' => $eventTime,
                ];
                break;

            case 'email.delivery_delayed':
                $updates = [
                    'delayed_at' => $eventTime,
                ];

                if ($emailLog->status === 'sent') {
                    $updates['status'] = 'delayed';
                }
                break;

            default:
                // Unknown or currently unsupported event.
                return;
        }

        $emailLog->forceFill($updates)->save();
    }
}
