<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Member Cards</title>
    <style>
        .box { position: relative; }
        .logo {
            position: absolute;
            top: 3pt;
            right: 0pt;
            font-size: 16pt;
            font-family: Arial, Helvetica, sans-serif;
            font-weight: bold;
            color: #fff !important;
        }
        .logo p { text-align: right; margin-right: 16pt; }
        .logo img {
            position: absolute;
            margin-top: -5pt;
            width: 40px;
            height: 40px;
            right: 16pt;
        }
        .member-name {
            position: absolute;
            top: 100pt;
            right: 16pt;
            font-size: 12pt;
            font-family: Arial, Helvetica, sans-serif;
            font-weight: bold;
            color: #fff !important;
        }
        .member-phone {
            position: absolute;
            margin-top: 120pt;
            right: 16pt;
            color: #fff;
        }
        .barcode {
            position: absolute;
            top: 105pt;
            left: .860rem;
            border: 1px solid #fff;
            padding: 1px;
            background: #fff;
        }
        .text-left { text-align: left; }
        .text-center { text-align: center; }
    </style>
</head>
<body>
    <section>
        <table width="100%">
            @foreach ($memberChunks as $chunk)
                <tr>
                    @foreach ($chunk as $item)
                        <td class="text-center">
                            <div class="box">
                                <img src="{{ public_path($setting->member_card_path) }}" alt="Member card background" width="50%">
                                <div class="logo">
                                    <p>{{ $setting->company_name }}</p>
                                    <img src="{{ public_path($setting->logo_path) }}" alt="Company logo">
                                </div>
                                <div class="member-name">{{ $item->name }}</div>
                                <div class="member-phone">{{ $item->phone }}</div>
                                <div class="barcode text-left">
                                    <img src="data:image/png;base64,{{ DNS2D::getBarcodePNG((string) $item->code, 'QRCODE') }}"
                                         alt="{{ $item->code }}" height="45" width="45">
                                </div>
                            </div>
                        </td>
                        @if ($chunk->count() === 1)
                            <td class="text-center" style="width: 50%;"></td>
                        @endif
                    @endforeach
                </tr>
            @endforeach
        </table>
    </section>
</body>
</html>
