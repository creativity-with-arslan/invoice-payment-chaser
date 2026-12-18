
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $invoice->number }}</title>
</head>
<body style="margin:0; padding:30px; background:#f3f4f6; font-family:Arial,sans-serif; color:#334155;">

    <div style="max-width:600px; margin:auto; background:#ffffff; padding:30px; border-radius:10px;">

        <h2 style="color:#334155; margin-top:0;">
            {{ $workspace->name }}
        </h2>

        <p>Hello {{ $invoice->client->name }},</p>

        <p>
            Please find your invoice details below.
            Thank you for your business.
        </p>

        <div style="background:#f8fafc; padding:20px; border-radius:8px; margin:25px 0;">

            <h3 style="margin-top:0;">Invoice Summary</h3>

            <p><strong>Invoice Number:</strong> {{ $invoice->number }}</p>

            <p><strong>Issue Date:</strong> {{ $invoice->issue_date->format('d M Y') }}</p>

            <p><strong>Due Date:</strong> {{ $invoice->due_date->format('d M Y') }}</p>

            <p><strong>Total Amount:</strong>
                {{ $invoice->currency }}
                {{ number_format($invoice->total / 100, 2) }}
            </p>

            <p><strong>Amount Paid:</strong>
                {{ $invoice->currency }}
                {{ number_format($invoice->amount_paid / 100, 2) }}
            </p>

            <p><strong>Balance Due:</strong>
                {{ $invoice->currency }}
                {{ number_format(($invoice->total - $invoice->amount_paid) / 100, 2) }}
            </p>

        </div>

        <div style="text-align:center; margin:30px 0;">

            <a href="{{ $paymentUrl }}"
               style="display:inline-block; background:#2563eb; color:#ffffff; text-decoration:none; padding:14px 28px; border-radius:6px; font-weight:bold;">
                View Invoice
            </a>

        </div>

        <p>
            If you have already made the payment, please disregard this reminder.
        </p>

        <hr style="border:none; border-top:1px solid #e5e7eb; margin:30px 0;">

        <p style="font-size:13px; color:#64748b;">
            Regards,<br>
            {{ $workspace->name }}
        </p>

    </div>

</body>
</html>