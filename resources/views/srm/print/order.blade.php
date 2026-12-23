<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order {{ $order->order_no }} - NETS</title>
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
        @media print { body { -webkit-print-color-adjust: exact; } .no-print { display: none; } }
        .btn-print { margin: 10px 0; text-align: center; }
    </style>
</head>
<body>
    <div class="no-print btn-print">
        <button onclick="window.print()">Print Order</button>
    </div>

    <div class="print-header">
        <div class="company-name">NETS</div>
        <div class="company-address">B-575, Ganga Nagar, Mawana Road, Meerut – 250001, Uttar Pradesh</div>
        <div class="gstin">GSTIN: 09AUFPS8815E1ZA &nbsp;|&nbsp; Mobile: 9456030177</div>
    </div>

    <div class="doc-title">SALES ORDER</div>

    <table class="meta-table">
        <tr>
            <td class="label">Order No</td>
            <td>{{ e($order->order_no) }}</td>
            <td class="label">Order Date</td>
            <td>{{ e($order->order_date) }}</td>
        </tr>
        <tr>
            <td class="label">Delivery Due</td>
            <td>{{ e($order->delivery_due) }}</td>
            <td class="label">Status</td>
            <td>{{ e($order->status) }}</td>
        </tr>
        <tr>
            <td class="label">Client</td>
            <td>{{ e($order->client->name) }}</td>
            <td class="label">City</td>
            <td>{{ e($order->client->city) }}</td>
        </tr>
        <tr>
            <td class="label">Contact Person</td>
            <td>{{ e($order->client->contact_person) }}</td>
            <td class="label">Mobile</td>
            <td>{{ e($order->client->mobile) }}</td>
        </tr>
        @if ($order->quotation_id)
            <tr>
                <td class="label">Converted From</td>
                <td>{{ e($order->quotation->quote_no) }}</td>
                <td class="label">Quotation Date</td>
                <td>{{ e($order->quotation->quote_date) }}</td>
            </tr>
        @endif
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
                <td>{{ e($order->qty) }}</td>
                <td>{{ e($order->item_description) }}</td>
                <td>{{ number_format((float) $order->rate, 2) }}</td>
                <td>{{ number_format((float) $order->discount, 2) }}</td>
                <td>{{ number_format((float) $order->total, 2) }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td class="label">Subtotal</td>
            <td>{{ number_format((float) $order->qty * (float) $order->rate, 2) }}</td>
        </tr>
        <tr>
            <td class="label">Discount</td>
            <td>{{ number_format((float) $order->discount, 2) }}</td>
        </tr>
        <tr>
            <td class="label">Final Total</td>
            <td>{{ number_format((float) $order->total, 2) }}</td>
        </tr>
        <tr>
            <td class="label">Paid Amount</td>
            <td>{{ number_format((float) $order->paid_amount, 2) }}</td>
        </tr>
        <tr class="grand-total">
            <td class="label">Balance Due</td>
            <td>{{ number_format(max(0, (float) $order->total - (float) $order->paid_amount), 2) }}</td>
        </tr>
    </table>

    @if ($order->notes)
        <div class="notes"><strong>Notes:</strong> {{ e($order->notes) }}</div>
    @endif

    <div class="footer">
        NETS &nbsp;|&nbsp; B-575, Ganga Nagar, Mawana Road, Meerut – 250001, Uttar Pradesh &nbsp;|&nbsp;
        GSTIN: 09AUFPS8815E1ZA &nbsp;|&nbsp; Mobile: 9456030177
    </div>
</body>
</html>