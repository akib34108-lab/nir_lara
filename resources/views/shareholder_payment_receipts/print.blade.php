<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payment Receipt {{ $paymentReceipt->receipt_no }}</title>
    <style>
        :root {
            color-scheme: light;
            --navy: #142c4e;
            --navy-soft: #24466f;
            --accent: #c59b55;
            --ink: #263445;
            --muted: #64748b;
            --line: #dce4ed;
            --pale: #f3f6fa;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #e9eef4;
            color: var(--ink);
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
            line-height: 1.5;
        }

        .print-toolbar {
            display: flex;
            justify-content: center;
            padding: 18px;
        }

        .print-button {
            border: 0;
            border-radius: 4px;
            padding: 10px 18px;
            background: var(--navy);
            color: #fff;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
        }

        .receipt {
            display: flex;
            flex-direction: column;
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto 24px;
            padding: 14mm;
            background: #fff;
            box-shadow: 0 8px 32px rgba(20, 44, 78, .12);
        }

        .receipt-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 24px;
            padding-bottom: 20px;
            border-bottom: 3px solid var(--navy);
        }

        .company-brand {
            display: flex;
            align-items: center;
            gap: 16px;
            min-width: 0;
        }

        .company-logo {
            display: block;
            width: 148px;
            max-height: 76px;
            object-fit: contain;
            object-position: left center;
        }

        .company-details {
            padding-left: 16px;
            border-left: 1px solid var(--line);
        }

        .company-name {
            margin: 0 0 5px;
            color: var(--navy);
            font-size: 18px;
            font-weight: 700;
            letter-spacing: .04em;
        }

        .company-contact {
            margin: 2px 0;
            color: var(--muted);
            font-size: 11px;
        }

        .receipt-heading {
            min-width: 170px;
            text-align: right;
        }

        .receipt-heading h1 {
            margin: 0 0 9px;
            color: var(--navy);
            font-size: 20px;
            letter-spacing: .09em;
        }

        .receipt-number-label {
            display: block;
            color: var(--muted);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
        }

        .receipt-number {
            color: var(--navy);
            font-size: 14px;
            font-weight: 700;
        }

        .receipt-section {
            margin-top: 20px;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .section-heading {
            margin: 0 0 10px;
            padding-bottom: 7px;
            border-bottom: 1px solid var(--line);
            color: var(--navy);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
        }

        .information-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            border: 1px solid var(--line);
            border-radius: 4px;
            overflow: hidden;
        }

        .information-item {
            min-width: 0;
            padding: 10px 12px;
            border-bottom: 1px solid var(--line);
        }

        .information-item:nth-child(odd) {
            border-right: 1px solid var(--line);
        }

        .information-item:nth-last-child(-n+2) {
            border-bottom: 0;
        }

        .information-label {
            display: block;
            margin-bottom: 3px;
            color: var(--muted);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        .information-value {
            overflow-wrap: anywhere;
            color: var(--ink);
            font-size: 12px;
            font-weight: 600;
        }

        .investment-reference {
            padding: 11px 13px;
            border-left: 3px solid var(--accent);
            background: var(--pale);
            color: var(--navy);
            font-size: 13px;
            font-weight: 700;
        }

        .installment-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }

        .installment-table thead {
            display: table-header-group;
        }

        .installment-table th {
            padding: 9px 10px;
            background: var(--navy);
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .04em;
            text-align: left;
            text-transform: uppercase;
        }

        .installment-table td {
            padding: 9px 10px;
            border-bottom: 1px solid var(--line);
            vertical-align: top;
        }

        .installment-table tbody tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .installment-table tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        .numeric {
            text-align: right !important;
            white-space: nowrap;
        }

        .payment-summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin-top: 16px;
            padding: 15px 17px;
            border: 1px solid #d5e0eb;
            border-left: 4px solid var(--accent);
            background: var(--pale);
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .summary-label {
            color: var(--navy);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .05em;
            text-transform: uppercase;
        }

        .summary-amount {
            color: var(--navy);
            font-size: 21px;
            font-weight: 700;
            white-space: nowrap;
        }

        .amount-in-words {
            margin: 10px 0 0;
            color: var(--muted);
            font-size: 11px;
            font-style: italic;
        }

        .notes {
            min-height: 36px;
            margin: 0;
            color: var(--ink);
            white-space: pre-line;
        }

        .receipt-footer {
            margin-top: auto;
            padding-top: 42px;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .signature-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 50px;
            margin-bottom: 28px;
        }

        .signature {
            padding-top: 8px;
            border-top: 1px solid #8794a5;
            color: var(--muted);
            font-size: 10px;
        }

        .signature strong {
            display: block;
            margin-bottom: 2px;
            color: var(--navy);
            font-size: 11px;
        }

        .footer-message {
            padding-top: 13px;
            border-top: 1px solid var(--line);
            color: var(--muted);
            font-size: 10px;
            text-align: center;
        }

        .footer-message strong {
            display: block;
            margin-bottom: 3px;
            color: var(--navy);
            font-size: 11px;
        }

        @media screen and (max-width: 760px) {
            .receipt {
                width: 100%;
                min-height: 100vh;
                margin: 0;
                padding: 24px;
            }

            .receipt-header {
                flex-direction: column;
            }

            .receipt-heading {
                text-align: left;
            }
        }

        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        @media print {
            html,
            body {
                width: 100%;
                min-height: 0;
                margin: 0;
                background: #fff;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }

            .print-toolbar {
                display: none !important;
            }

            .receipt {
                width: 100%;
                min-height: 273mm;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }

            .receipt-section,
            .payment-summary,
            .receipt-footer {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>
<div class="print-toolbar">
    <button class="print-button" type="button" onclick="window.print()">Print Receipt</button>
</div>
<main class="receipt">
    <header class="receipt-header">
        <div class="company-brand">
            <img class="company-logo" src="{{ asset('assets/images/logo.svg') }}" alt="{{ config('app.name') }} logo">
            <div class="company-details">
                @if(config('company.address'))
                    <p class="company-contact">{{ config('company.address') }}</p>
                @endif
                @if(config('company.phone'))
                    <p class="company-contact">Phone: {{ config('company.phone') }}</p>
                @endif
                @if(config('company.email'))
                    <p class="company-contact">Email: {{ config('company.email') }}</p>
                @endif
            </div>
        </div>
        <div class="receipt-heading">
            <h1>PAYMENT RECEIPT</h1>
            <span class="receipt-number-label">Receipt Number</span>
            <span class="receipt-number">{{ $paymentReceipt->receipt_no }}</span>
        </div>
    </header>

    <section class="receipt-section">
        <h2 class="section-heading">Payment Information</h2>
        <div class="information-grid">
            <div class="information-item">
                <span class="information-label">Payment Reference</span>
                <span class="information-value">{{ $snapshot['payment_reference'] ?? $paymentReceipt->payment?->payment_reference ?? 'N/A' }}</span>
            </div>
            <div class="information-item">
                <span class="information-label">Payment Date</span>
                <span class="information-value">
                    {{ !empty($snapshot['payment_date']) ? \Carbon\Carbon::parse($snapshot['payment_date'])->format('d M Y') : ($paymentReceipt->payment?->payment_date?->format('d M Y') ?? 'N/A') }}
                </span>
            </div>
            <div class="information-item">
                <span class="information-label">Transaction Reference</span>
                <span class="information-value">{{ $snapshot['transaction_reference'] ?? $paymentReceipt->payment?->transaction_reference ?: 'N/A' }}</span>
            </div>
            <div class="information-item">
                <span class="information-label">Payment Method</span>
                <span class="information-value">{{ $snapshot['payment_method'] ?? 'N/A' }}</span>
            </div>
            <div class="information-item">
                <span class="information-label">Received By</span>
                <span class="information-value">{{ $paymentReceipt->issuer->name ?? 'N/A' }}</span>
            </div>
            <div class="information-item">
                <span class="information-label">Receipt Issued</span>
                <span class="information-value">{{ $paymentReceipt->issued_at?->format('d M Y, h:i A') ?? 'N/A' }}</span>
            </div>
        </div>
    </section>

    <section class="receipt-section">
        <h2 class="section-heading">Shareholder Information</h2>
        <div class="information-grid">
            <div class="information-item">
                <span class="information-label">Shareholder Name</span>
                <span class="information-value">{{ $snapshot['shareholder']['name'] ?? $paymentReceipt->payment?->shareholder?->name ?? 'N/A' }}</span>
            </div>
            <div class="information-item">
                <span class="information-label">Shareholder Code</span>
                <span class="information-value">{{ $snapshot['shareholder']['code'] ?? $paymentReceipt->payment?->shareholder?->shareholder_code ?? 'N/A' }}</span>
            </div>
            <div class="information-item">
                <span class="information-label">Phone</span>
                <span class="information-value">{{ $snapshot['shareholder']['phone'] ?? $paymentReceipt->payment?->shareholder?->phone ?? 'N/A' }}</span>
            </div>
            <div class="information-item">
                <span class="information-label">Email</span>
                <span class="information-value">{{ $snapshot['shareholder']['email'] ?? $paymentReceipt->payment?->shareholder?->email ?? 'N/A' }}</span>
            </div>
            <div class="information-item">
                <span class="information-label">Address</span>
                <span class="information-value">{{ $snapshot['shareholder']['present_address'] ?? $paymentReceipt->payment?->shareholder?->present_address ?? $paymentReceipt->payment?->shareholder?->permanent_address ?? 'N/A' }}</span>
            </div>
            <div class="information-item">
                <span class="information-label">Investment Agreement</span>
                <span class="information-value">{{ $snapshot['agreement']['agreement_no'] ?? $paymentReceipt->payment?->agreement?->agreement_no ?? 'N/A' }}</span>
            </div>
        </div>
    </section>

    <section class="receipt-section">
        <h2 class="section-heading">Installment Allocation Details</h2>
        <table class="installment-table">
            <thead>
                <tr>
                    <th>Installment Number</th>
                    <th>Due Date</th>
                    <th class="numeric">Installment Amount</th>
                    <th class="numeric">Allocated Amount</th>
                </tr>
            </thead>
            <tbody>
                @forelse($snapshot['allocations'] ?? [] as $allocation)
                    <tr>
                        <td>#{{ $allocation['installment_no'] ?? 'N/A' }}</td>
                        <td>{{ !empty($allocation['due_date']) ? \Carbon\Carbon::parse($allocation['due_date'])->format('d M Y') : 'N/A' }}</td>
                        <td class="numeric">
                            {{ isset($allocation['installment_amount']) ? number_format((float) $allocation['installment_amount'], 2).' BDT' : 'N/A' }}
                        </td>
                        <td class="numeric">{{ number_format((float) ($allocation['amount'] ?? 0), 2) }} BDT</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">No installment allocation details are available.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <section class="receipt-section">
        <h2 class="section-heading">Payment Summary</h2>
        <div class="payment-summary">
            <span class="summary-label">Total Amount Received</span>
            <span class="summary-amount">{{ number_format((float) ($snapshot['amount'] ?? $paymentReceipt->payment?->amount ?? 0), 2) }} BDT</span>
        </div>
        <p class="amount-in-words"><strong>Amount in words:</strong> {{ $amountInWords }}</p>
    </section>

    <section class="receipt-section">
        <h2 class="section-heading">Payment Notes</h2>
        <p class="notes">{{ $snapshot['notes'] ?? $paymentReceipt->payment?->notes ?: 'No payment notes.' }}</p>
    </section>

    <footer class="receipt-footer">
        <div class="signature-grid">
            <div class="signature">
                <strong>Authorized Signature</strong>
                <span>{{ config('app.name') }}</span>
            </div>
            <div class="signature">
                <strong>Received By Signature</strong>
                <span>{{ $paymentReceipt->issuer->name ?? 'Authorized Receiver' }}</span>
            </div>
        </div>
        <div class="footer-message">
            <strong>{{ config('app.name') }}</strong>
            Thank you for your payment. Please retain this receipt for your records.
        </div>
    </footer>
</main>
</body>
</html>
