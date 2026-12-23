<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quotation {{ $quotation->quote_no }} - NETS</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #1a1a1a; margin: 0; padding: 0; }
        .print-header { text-align: center; border-bottom: 3px double #1a1a1a; padding-bottom: 12px; margin-bottom: 18px; }
        .company-name { font-size: 20px; font-weight: bold; letter-spacing: 1px; margin: 0; }
        .company-address { font-size: 9px; color: #444; margin: 2px 0; }
        .gstin { font-size: 9px; color: #666; margin: 2px 0; }
        .doc-title { text-align: center; font-size: 14px; font-weight: bold; margin: 16px 0; letter-spacing: 2px; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; font-size: 10px; }
        .meta-table td { border: 1px solid #999; padding: 5px 8px; vertical-align: top; }
        .meta-table td.label { background: #f0f0f0; font-weight: bold; width: 22%; }
        table.items { width: 100%; border-collapse: collapse; margin-bottom: 16px; font-size: 10px; }
        table.items th { border: 1px solid #999; background: #e8e8e8; padding: 6px 8px; text-align: left; font-weight: bold; }
        table.items td { border: 1px solid #999; padding: 6px 8px; vertical-align: top; }
        .totals { width: 100%; border-collapse: collapse; float: right; font-size: 10px; }
        .totals td { border: 1px solid #999; padding: 5px 8px; }
        .totals td.label { text-align: right; font-weight: bold; width: 60%; }
        .grand-total { font-weight: bold; font-size: 12px; border-top: 2px solid #1a1a1a; }
        .notes { margin-top: 18px; font-size: 9px; color: #444; }
        .footer { margin-top: 24px; font-size: 8px; color: #666; border-top: 1px solid #ccc; padding-top: 8px; text-align: center; }
        @media print {
            body { -webkit-print-color-adjust: exact; }
            .no-print { display: none; }
        }
        .btn-print { margin: 10px 0; text-align: center; }
    </style>
</head>
<body>
    <div class="no-print btn-print">
        <button onclick="window.print()">Print Quotation</button>
    </div>

    <div class="print-header">
        <div class="company-name">NETS</div>
        <div class="company-address">B-575, Ganga Nagar, Mawana Road, Meerut – 250001, Uttar Pradesh</div>
        <div class="gstin">GSTIN: 09AUFPS8815E1ZA &nbsp;|&nbsp; Mobile: 9456030177</div>
    </div>

    <div class="doc-title">QUOTATION</div>

    <table class="meta-table">
        <tr>
            <td class="label">Quote No</td>
            <td>{{ e($quotation->quote_no) }}</td>
            <td class="label">Quote Date</td>
            <td>{{ e($quotation->quote_date) }}</td>
        </tr>
        <tr>
            <td class="label">Valid Until</td>
            <td>{{ e($quotation->valid_until) }}</td>
            <td class="label">Status</td>
            <td>{{ e($quotation->status) }}</td>
        </tr>
        <tr>
            <td class="label">Client</td>
            <td>{{ e($quotation->client->name) }}</td>
            <td class="label">City</td>
            <td>{{ e($quotation->client->city) }}</td>
        </tr>
        <tr>
            <td class="label">Contact Person</td>
            <td>{{ e($quotation->client->contact_person) }}</td>
            <td class="label">Mobile</td>
            <td>{{ e($quotation->client->mobile) }}</td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width:8%">Qty</th>
                <th style="width:42%">Item Description</th>
                <th style="width:14%">Rate (INR)</th>
                <th style="width:14%">Discount (INR)</th>
                <th style="width:14%">Total (INR)</th>
                <th style="width:8%"></th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ e($quotation->qty) }}</td>
                <td>{{ e($quotation->item_description) }}</td>
                <td>{{ number_format((float) $quotation->rate, 2) }}</td>
                <td>{{ number_format((float) $quotation->discount, 2) }}</td>
                <td>{{ number_format((float) $quotation->total, 2) }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td class="label">Subtotal</td>
            <td>{{ number_format((float) $quotation->qty * (float) $quotation->rate, 2) }}</td>
        </tr>
        <tr>
            <td class="label">Discount</td>
            <td>{{ number_format((float) $quotation->discount, 2) }}</td>
        </tr>
        <tr class="grand-total">
            <td class="label">Final Total</td>
            <td>{{ number_format((float) $quotation->total, 2) }}</td>
        </tr>
    </table>

    @if ($quotation->notes)
        <div class="notes"><strong>Notes:</strong> {{ e($quotation->notes) }}</div>
    @endif

    <div class="footer">
        NETS &nbsp;|&nbsp; B-575, Ganga Nagar, Mawana Road, Meerut – 250001, Uttar Pradesh &nbsp;|&nbsp;
        GSTIN: 09AUFPS8815E1ZA &nbsp;|&nbsp; Mobile: 9456030177
    </div>
</body>
</html>