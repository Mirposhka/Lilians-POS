<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sales Invoice</title>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; font-size: 12px; }
        table { border-collapse: collapse; }
        table td, table th { padding: 5px; }
        table.data td, table.data th { border: 1px solid #cbd5e1; }
        table.data th { background: #f8fafc; text-align: left; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    <table width="100%" style="margin-bottom: 14px;">
        <tr>
            <td rowspan="3" width="60%">
                <img src="{{ public_path($setting->logo_path) }}" alt="{{ $setting->company_name }}" width="110">
                <br>
                {{ $setting->address }}
            </td>
            <td>Date</td>
            <td>: {{ format_date($sale->created_at, false) }}</td>
        </tr>
        <tr>
            <td>Invoice No</td>
            <td>: #{{ pad_zero($sale->id, 8) }}</td>
        </tr>
        <tr>
            <td>Member Code</td>
            <td>: {{ $sale->member?->code ?? '-' }}</td>
        </tr>
    </table>

    <table class="data" width="100%">
        <thead>
            <tr>
                <th class="text-center" width="5%">#</th>
                <th>Code</th>
                <th>Name</th>
                <th class="text-right">Unit Price</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Discount</th>
                <th class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($details as $key => $item)
                <tr>
                    <td class="text-center">{{ $key + 1 }}</td>
                    <td>{{ $item->product?->code ?? 'N/A' }}</td>
                    <td>{{ $item->product?->name ?? 'Deleted Product' }}</td>
                    <td class="text-right">₱ {{ format_currency($item->selling_price) }}</td>
                    <td class="text-right">{{ format_currency($item->quantity) }}</td>
                    <td class="text-right">{{ $item->discount }}%</td>
                    <td class="text-right">₱ {{ format_currency($item->subtotal) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="6" class="text-right"><b>Total Price</b></td>
                <td class="text-right"><b>₱ {{ format_currency($sale->total_price) }}</b></td>
            </tr>
            <tr>
                <td colspan="6" class="text-right"><b>Member Discount</b></td>
                <td class="text-right"><b>{{ $sale->discount }}%</b></td>
            </tr>
            <tr>
                <td colspan="6" class="text-right"><b>Total Pay</b></td>
                <td class="text-right"><b>₱ {{ format_currency($sale->total_pay) }}</b></td>
            </tr>
            <tr>
                <td colspan="6" class="text-right"><b>Received</b></td>
                <td class="text-right"><b>₱ {{ format_currency($sale->received_amount) }}</b></td>
            </tr>
            <tr>
                <td colspan="6" class="text-right"><b>Change</b></td>
                <td class="text-right"><b>₱ {{ format_currency($sale->received_amount - $sale->total_pay) }}</b></td>
            </tr>
        </tfoot>
    </table>

    <table width="100%" style="margin-top: 20px;">
        <tr>
            <td><b>Thank you for your purchase.</b></td>
            <td class="text-center" width="30%">
                Cashier
                <br><br><br>
                {{ $sale->user?->name ?? auth()->user()->name }}
            </td>
        </tr>
    </table>
</body>
</html>
