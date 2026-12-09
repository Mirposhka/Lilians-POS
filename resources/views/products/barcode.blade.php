<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Product Barcodes</title>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; }
        table { width: 100%; border-collapse: separate; border-spacing: 8px; }
        td { border: 1px solid #333; padding: 8px; text-align: center; width: 33.3%; }
        p { margin: 0 0 6px; font-weight: bold; }
    </style>
</head>
<body>
    <table>
        <tr>
            @foreach ($products as $product)
                <td>
                    <p>{{ $product->name }} &ndash; ₱ {{ format_currency($product->selling_price) }}</p>
                    <img src="data:image/png;base64,{{ DNS1D::getBarcodePNG($product->code, 'C39') }}"
                         alt="{{ $product->code }}" width="180" height="55">
                    <div>{{ $product->code }}</div>
                </td>
                @if ($index++ % 3 === 0)
                    </tr><tr>
                @endif
            @endforeach
        </tr>
    </table>
</body>
</html>
