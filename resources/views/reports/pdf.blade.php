<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Income Report</title>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; color: #0f172a; }
        h3, h4 { text-align: center; margin: 4px 0; }
        h4 { font-weight: normal; color: #475569; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        th { background: #f1f5f9; text-align: left; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        tr.total-row td { font-weight: bold; background: #f8fafc; }
    </style>
</head>
<body>
    <h3>Income Report</h3>
    <h4>{{ format_date($startDate, false) }} to {{ format_date($endDate, false) }}</h4>

    <table>
        <thead>
            <tr>
                <th width="5%" class="text-center">#</th>
                <th>Date</th>
                <th class="text-right">Sales</th>
                <th class="text-right">Purchases</th>
                <th class="text-right">Expenses</th>
                <th class="text-right">Net Income</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr class="{{ $row['DT_RowIndex'] === '' ? 'total-row' : '' }}">
                    <td class="text-center">{{ $row['DT_RowIndex'] }}</td>
                    <td>{{ $row['date'] }}</td>
                    <td class="text-right">{{ $row['sales'] }}</td>
                    <td class="text-right">{{ $row['purchases'] }}</td>
                    <td class="text-right">{{ $row['expenses'] }}</td>
                    <td class="text-right">{{ $row['income'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
