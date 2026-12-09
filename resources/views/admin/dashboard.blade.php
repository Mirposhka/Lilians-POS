@extends('layouts.master')

@section('title')
    Dashboard
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Dashboard</li>
@endsection

@section('content')
<div class="row pos-kpi-grid">
    <div class="col-lg-3 col-sm-6">
        <div class="pos-kpi-card">
            <div>
                <div class="pos-kpi-label">Categories</div>
                <div class="pos-kpi-value">{{ format_currency($categories) }}</div>
                <a href="{{ route('categories.index') }}" class="pos-kpi-link">Manage categories <i class="fa fa-arrow-right"></i></a>
            </div>
            <div class="pos-kpi-icon"><i class="fa fa-cube" aria-hidden="true"></i></div>
        </div>
    </div>

    <div class="col-lg-3 col-sm-6">
        <div class="pos-kpi-card kpi-info">
            <div>
                <div class="pos-kpi-label">Products</div>
                <div class="pos-kpi-value">{{ format_currency($products) }}</div>
                <a href="{{ route('products.index') }}" class="pos-kpi-link">Manage products <i class="fa fa-arrow-right"></i></a>
            </div>
            <div class="pos-kpi-icon"><i class="fa fa-cubes" aria-hidden="true"></i></div>
        </div>
    </div>

    <div class="col-lg-3 col-sm-6">
        <div class="pos-kpi-card kpi-warning">
            <div>
                <div class="pos-kpi-label">Members</div>
                <div class="pos-kpi-value">{{ format_currency($members) }}</div>
                <a href="{{ route('members.index') }}" class="pos-kpi-link">Manage members <i class="fa fa-arrow-right"></i></a>
            </div>
            <div class="pos-kpi-icon"><i class="fa fa-id-card" aria-hidden="true"></i></div>
        </div>
    </div>

    <div class="col-lg-3 col-sm-6">
        <div class="pos-kpi-card">
            <div>
                <div class="pos-kpi-label">Suppliers</div>
                <div class="pos-kpi-value">{{ format_currency($suppliers) }}</div>
                <a href="{{ route('suppliers.index') }}" class="pos-kpi-link">Manage suppliers <i class="fa fa-arrow-right"></i></a>
            </div>
            <div class="pos-kpi-icon"><i class="fa fa-truck" aria-hidden="true"></i></div>
        </div>
    </div>
</div>

<div class="row pos-kpi-grid">
    <div class="col-md-4">
        <div class="pos-kpi-card">
            <div>
                <div class="pos-kpi-label">Completed Sales</div>
                <div class="pos-kpi-value">₱ {{ format_currency($salesTotal) }}</div>
                <a href="{{ route('sales.index') }}" class="pos-kpi-link">View sales history <i class="fa fa-arrow-right"></i></a>
            </div>
            <div class="pos-kpi-icon"><i class="fa fa-line-chart" aria-hidden="true"></i></div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="pos-kpi-card kpi-danger">
            <div>
                <div class="pos-kpi-label">Total Expenses</div>
                <div class="pos-kpi-value">₱ {{ format_currency($expensesTotal) }}</div>
                <a href="{{ route('expenses.index') }}" class="pos-kpi-link">View expenses <i class="fa fa-arrow-right"></i></a>
            </div>
            <div class="pos-kpi-icon"><i class="fa fa-credit-card" aria-hidden="true"></i></div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="pos-kpi-card kpi-info">
            <div>
                <div class="pos-kpi-label">Total Purchases</div>
                <div class="pos-kpi-value">₱ {{ format_currency($purchasesTotal) }}</div>
                <a href="{{ route('purchases.index') }}" class="pos-kpi-link">View purchases <i class="fa fa-arrow-right"></i></a>
            </div>
            <div class="pos-kpi-icon"><i class="fa fa-shopping-bag" aria-hidden="true"></i></div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Daily Net Income ({{ format_date($startDate, false) }} &ndash; {{ format_date($endDate, false) }})</h3>
                <div class="box-tools pull-right">
                    <a href="{{ route('pos.new') }}" class="btn btn-xs btn-success btn-flat"><i class="fa fa-cart-plus"></i> New Sale</a>
                    <a href="{{ route('reports.index') }}" class="btn btn-xs btn-default btn-flat">Full Report</a>
                </div>
            </div>
            <div class="box-body">
                <div class="chart">
                    <canvas id="salesChart" style="height: 260px;"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Low Stock Alerts</h3>
                <div class="box-tools pull-right">
                    <a href="{{ route('purchases.index') }}" class="btn btn-xs btn-default btn-flat">Restock</a>
                </div>
            </div>
            <div class="box-body table-responsive no-padding">
                @if ($lowStockProducts->isEmpty())
                    <p class="text-muted" style="padding: 16px; margin: 0;">All products are above the low-stock threshold (5 units).</p>
                @else
                    <table class="table table-striped table-hover" style="margin-bottom: 0;">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Product</th>
                                <th>Category</th>
                                <th class="text-right">Stock</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($lowStockProducts as $item)
                                <tr>
                                    <td><span class="label label-default">{{ $item->code }}</span></td>
                                    <td>{{ $item->name }}</td>
                                    <td>{{ $item->category?->name ?? '-' }}</td>
                                    <td class="text-right">
                                        @if ($item->stock <= 0)
                                            <span class="label label-danger">Out (0)</span>
                                        @else
                                            <span class="label label-warning">{{ format_currency($item->stock) }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Recent Sales</h3>
                <div class="box-tools pull-right">
                    <a href="{{ route('sales.index') }}" class="btn btn-xs btn-default btn-flat">View All</a>
                </div>
            </div>
            <div class="box-body table-responsive no-padding">
                @if ($recentSales->isEmpty())
                    <p class="text-muted" style="padding: 16px; margin: 0;">No completed sales recorded yet.</p>
                @else
                    <table class="table table-striped table-hover" style="margin-bottom: 0;">
                        <thead>
                            <tr>
                                <th>Sale #</th>
                                <th>Cashier</th>
                                <th class="text-right">Items</th>
                                <th class="text-right">Total</th>
                                <th class="text-right">Receipt</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentSales as $sale)
                                @php
                                    $printUrl = $receiptType === 1
                                        ? route('pos.receipt', ['sale_id' => $sale->id])
                                        : route('pos.invoice_pdf', ['sale_id' => $sale->id]);
                                @endphp
                                <tr>
                                    <td>#{{ pad_zero($sale->id, 6) }}</td>
                                    <td>{{ $sale->user?->name ?? 'Unknown' }}</td>
                                    <td class="text-right">{{ format_currency($sale->total_items) }}</td>
                                    <td class="text-right"><strong>₱ {{ format_currency($sale->total_pay) }}</strong></td>
                                    <td class="text-right">
                                        <a href="{{ $printUrl }}" target="_blank" class="btn btn-xs btn-default btn-flat" title="Reprint receipt" aria-label="Reprint receipt">
                                            <i class="fa fa-print"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('AdminLTE-2/bower_components/chart.js/Chart.js') }}"></script>
<script>
$(function () {
    var salesChartCanvas = $('#salesChart').get(0).getContext('2d');
    var salesChart = new Chart(salesChartCanvas);

    var salesChartData = {
        labels: {{ json_encode($chartLabels) }},
        datasets: [
            {
                label: 'Net Income',
                fillColor: 'rgba(5, 150, 105, 0.14)',
                strokeColor: '#059669',
                pointColor: '#047857',
                pointStrokeColor: '#ffffff',
                pointHighlightFill: '#ffffff',
                pointHighlightStroke: '#059669',
                data: {{ json_encode($chartIncome) }}
            }
        ]
    };

    salesChart.Line(salesChartData, {
        pointDot: true,
        responsive: true
    });
});
</script>
@endpush
