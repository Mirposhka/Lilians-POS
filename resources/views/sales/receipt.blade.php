<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt</title>
    @php
        $pageHeightRule = ! empty($_COOKIE['innerHeight'])
            ? 'size: 75mm ' . floatval($_COOKIE['innerHeight']) . 'mm;'
            : '';
    @endphp
    <style>
        * { font-family: "Consolas", monospace; }
        p { display: block; margin: 3px; font-size: 10pt; }
        table td { font-size: 9pt; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .btn-print { position: absolute; right: 1rem; top: 1rem; }
        @media print {
            @page { margin: 0; {{ $pageHeightRule }} }
            html, body { width: 70mm; }
            .btn-print { display: none; }
        }
    </style>
</head>
<body onload="window.print()">
    <button type="button" class="btn-print" onclick="window.print()">Print</button>
    <div class="text-center">
        <h3 style="margin-bottom: 5px;">{{ strtoupper($setting->company_name ?? 'POS') }}</h3>
        <p>{{ strtoupper($setting->address ?? '') }}</p>
    </div>
    <br>
    <div>
        <p style="float: left;">{{ $sale->created_at->format('d-m-Y') }}</p>
        <p style="float: right;">{{ strtoupper($sale->user?->name ?? auth()->user()->name) }}</p>
    </div>
    <div style="clear: both;"></div>
    <p>No: {{ pad_zero($sale->id, 10) }}</p>
    <p class="text-center">===================================</p>
    <br>

    <table width="100%" style="border: 0;">
        @foreach ($details as $item)
            <tr>
                <td colspan="3">{{ $item->product?->name ?? 'Deleted Product' }}</td>
            </tr>
            <tr>
                <td>{{ $item->quantity }} x ₱ {{ format_currency($item->selling_price) }}</td>
                <td></td>
                <td class="text-right">₱ {{ format_currency($item->subtotal) }}</td>
            </tr>
        @endforeach
    </table>
    <p class="text-center">-----------------------------------</p>

    <table width="100%" style="border: 0;">
        <tr>
            <td>Total Price:</td>
            <td class="text-right">₱ {{ format_currency($sale->total_price) }}</td>
        </tr>
        <tr>
            <td>Total Items:</td>
            <td class="text-right">{{ format_currency($sale->total_items) }}</td>
        </tr>
        <tr>
            <td>Discount:</td>
            <td class="text-right">{{ $sale->discount }}%</td>
        </tr>
        <tr>
            <td>Total Pay:</td>
            <td class="text-right">₱ {{ format_currency($sale->total_pay) }}</td>
        </tr>
        <tr>
            <td>Received:</td>
            <td class="text-right">₱ {{ format_currency($sale->received_amount) }}</td>
        </tr>
        <tr>
            <td>Change:</td>
            <td class="text-right">₱ {{ format_currency($sale->received_amount - $sale->total_pay) }}</td>
        </tr>
    </table>

    <p class="text-center">===================================</p>
    <p class="text-center">-- THANK YOU --</p>

    <script>
        (function () {
            var body = document.body;
            var html = document.documentElement;
            var height = Math.max(body.scrollHeight, body.offsetHeight, html.clientHeight, html.scrollHeight, html.offsetHeight);
            document.cookie = "innerHeight=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
            document.cookie = "innerHeight=" + ((height + 50) * 0.264583) + "; path=/;";
        })();
    </script>
</body>
</html>
