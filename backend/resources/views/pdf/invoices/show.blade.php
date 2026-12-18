
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $invoice->number }}</title>

    <style>
        @page {
            margin: 35px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #334155;
            line-height: 1.5;
        }

        .header {
            border-bottom: 3px solid {{ $brandColor }};
            padding-bottom: 18px;
            margin-bottom: 25px;
        }

        .header-table,
        .details-table,
        .items-table,
        .totals-table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-table td {
            vertical-align: top;
        }

        .logo {
            max-width: 120px;
            max-height: 65px;
            margin-bottom: 8px;
        }

        .workspace-name {
            color: {{ $brandColor }};
            font-size: 21px;
            font-weight: bold;
        }

        .invoice-heading {
            text-align: right;
            font-size: 25px;
            font-weight: bold;
            color: {{ $brandColor }};
        }

        .invoice-number {
            text-align: right;
            color: #64748b;
        }

        .section {
            margin-bottom: 22px;
        }

        .section-title {
            color: {{ $brandColor }};
            font-weight: bold;
            font-size: 12px;
            margin-bottom: 7px;
        }

        .details-table td {
            width: 50%;
            vertical-align: top;
            padding: 5px 0;
        }

        .muted {
            color: #64748b;
        }

        .items-table {
            margin-top: 15px;
        }

        .items-table th {
            background-color: {{ $brandColor }};
            color: #ffffff;
            text-align: left;
            padding: 10px 7px;
        }

        .items-table td {
            border-bottom: 1px solid #e2e8f0;
            padding: 9px 7px;
        }

        .text-right {
            text-align: right;
        }

        .totals-table {
            width: 45%;
            margin-left: auto;
            margin-top: 18px;
        }

        .totals-table td {
            padding: 6px;
        }

        .grand-total {
            border-top: 2px solid {{ $brandColor }};
            font-size: 14px;
            font-weight: bold;
            color: {{ $brandColor }};
        }

        .notes {
            margin-top: 30px;
            padding: 12px;
            background-color: #f8fafc;
        }

        .footer {
            margin-top: 45px;
            padding-top: 12px;
            border-top: 1px solid #e2e8f0;
            text-align: center;
            color: #64748b;
            font-size: 9px;
        }
    </style>
</head>

<body>

    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    @if ($logoPath)
                        <img
                            src="{{ $logoPath }}"
                            class="logo"
                            alt="Workspace logo"
                        >
                        <br>
                    @endif

                    <div class="workspace-name">
                        {{ $workspace->name }}
                    </div>
                </td>

                <td>
                    <div class="invoice-heading">INVOICE</div>

                    <div class="invoice-number">
                        {{ $invoice->number }}
                    </div>

                    <div class="invoice-number">
                        Status: {{ strtoupper(str_replace('_', ' ', $invoice->status->value)) }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="section">
        <table class="details-table">
            <tr>
                <td>
                    <div class="section-title">BILL TO</div>

                    <strong>
                        {{ $client->company ?: $client->name }}
                    </strong>

                    @if ($client->company && $client->name)
                        <br>{{ $client->name }}
                    @endif

                    @if ($client->email)
                        <br>{{ $client->email }}
                    @endif

                    @if ($client->address_line_1)
                        <br>{{ $client->address_line_1 }}
                    @endif

                    @if ($client->address_line_2)
                        <br>{{ $client->address_line_2 }}
                    @endif

                    @if ($client->city || $client->state)
                        <br>
                        {{ $client->city }}
                        {{ $client->state }}
                    @endif

                    @if ($client->postal_code)
                        {{ $client->postal_code }}
                    @endif

                    @if ($client->country)
                        <br>{{ $client->country }}
                    @endif
                </td>

                <td>
                    <div class="section-title">INVOICE DETAILS</div>

                    <strong>Issue Date:</strong>
                    {{ $invoice->issue_date->format('d M Y') }}

                    <br>

                    <strong>Due Date:</strong>
                    {{ $invoice->due_date->format('d M Y') }}

                    <br>

                    <strong>Currency:</strong>
                    {{ $invoice->currency }}
                </td>
            </tr>
        </table>
    </div>

    <div class="section">
        <table class="items-table">
            <thead>
                <tr>
                    <th>Description</th>
                    <th class="text-right">Quantity</th>
                    <th class="text-right">Unit Price</th>
                    <th class="text-right">Tax %</th>
                    <th class="text-right">Line Total</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($items as $item)
                    <tr>
                        <td>{{ $item->description }}</td>

                        <td class="text-right">
                            {{ number_format((float) $item->quantity, 3) }}
                        </td>

                        <td class="text-right">
                            {{ number_format($item->unit_price / 100, 2) }}
                        </td>

                        <td class="text-right">
                            {{ number_format((float) $item->tax_rate, 4) }}%
                        </td>

                        <td class="text-right">
                            {{ number_format($item->line_total / 100, 2) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="totals-table">
            <tr>
                <td>Subtotal</td>
                <td class="text-right">
                    {{ $invoice->currency }}
                    {{ number_format($invoice->subtotal / 100, 2) }}
                </td>
            </tr>

            <tr>
                <td>Tax</td>
                <td class="text-right">
                    {{ $invoice->currency }}
                    {{ number_format($invoice->tax_total / 100, 2) }}
                </td>
            </tr>

            <tr>
                <td>Discount</td>
                <td class="text-right">
                    {{ $invoice->currency }}
                    {{ number_format($invoice->discount_total / 100, 2) }}
                </td>
            </tr>

            <tr class="grand-total">
                <td>Total</td>
                <td class="text-right">
                    {{ $invoice->currency }}
                    {{ number_format($invoice->total / 100, 2) }}
                </td>
            </tr>

            <tr>
                <td>Amount Paid</td>
                <td class="text-right">
                    {{ $invoice->currency }}
                    {{ number_format($invoice->amount_paid / 100, 2) }}
                </td>
            </tr>

            <tr>
                <td><strong>Balance Due</strong></td>
                <td class="text-right">
                    <strong>
                        {{ $invoice->currency }}
                        {{ number_format(($invoice->total - $invoice->amount_paid) / 100, 2) }}
                    </strong>
                </td>
            </tr>
        </table>
    </div>

    @if ($invoice->notes)
        <div class="notes">
            <strong>Notes</strong>
            <p>{{ $invoice->notes }}</p>
        </div>
    @endif

    <div class="footer">
        Thank you for your business.
        <br>
        Generated by Invoice &amp; Payment Chaser
    </div>

</body>
</html>
