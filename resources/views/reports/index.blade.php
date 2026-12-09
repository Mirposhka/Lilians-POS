@extends('layouts.master')

@section('title')
    Income Report ({{ format_date($startDate, false) }} &ndash; {{ format_date($endDate, false) }})
@endsection

@push('css')
<link rel="stylesheet" href="{{ asset('/AdminLTE-2/bower_components/bootstrap-datepicker/dist/css/bootstrap-datepicker.min.css') }}">
@endpush

@section('breadcrumb')
    @parent
    <li class="active">Income Report</li>
@endsection

@section('content')
@php
    $today = now()->toDateString();
    $last7 = now()->subDays(6)->toDateString();
    $monthStart = now()->startOfMonth()->toDateString();
    $lastMonthStart = now()->subMonthNoOverflow()->startOfMonth()->toDateString();
    $lastMonthEnd = now()->subMonthNoOverflow()->endOfMonth()->toDateString();
@endphp

<div class="row pos-kpi-grid">
    <div class="col-md-3 col-sm-6">
        <div class="pos-kpi-card">
            <div>
                <div class="pos-kpi-label">Sales</div>
                <div class="pos-kpi-value">₱ {{ format_currency($summarySales) }}</div>
            </div>
            <div class="pos-kpi-icon"><i class="fa fa-line-chart" aria-hidden="true"></i></div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="pos-kpi-card kpi-info">
            <div>
                <div class="pos-kpi-label">Purchases</div>
                <div class="pos-kpi-value">₱ {{ format_currency($summaryPurchases) }}</div>
            </div>
            <div class="pos-kpi-icon"><i class="fa fa-shopping-bag" aria-hidden="true"></i></div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="pos-kpi-card kpi-danger">
            <div>
                <div class="pos-kpi-label">Expenses</div>
                <div class="pos-kpi-value">₱ {{ format_currency($summaryExpenses) }}</div>
            </div>
            <div class="pos-kpi-icon"><i class="fa fa-credit-card" aria-hidden="true"></i></div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="pos-kpi-card {{ $summaryIncome < 0 ? 'kpi-danger' : '' }}">
            <div>
                <div class="pos-kpi-label">Net Income</div>
                <div class="pos-kpi-value">{{ $summaryIncome < 0 ? '-₱ ' : '₱ ' }}{{ format_currency(abs($summaryIncome)) }}</div>
            </div>
            <div class="pos-kpi-icon"><i class="fa fa-balance-scale" aria-hidden="true"></i></div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <div class="btn-group" role="group" aria-label="Date range presets">
                    <a href="{{ route('reports.index', ['start_date' => $today, 'end_date' => $today]) }}" class="btn btn-default btn-sm btn-flat {{ $startDate === $today && $endDate === $today ? 'active' : '' }}">Today</a>
                    <a href="{{ route('reports.index', ['start_date' => $last7, 'end_date' => $today]) }}" class="btn btn-default btn-sm btn-flat {{ $startDate === $last7 && $endDate === $today ? 'active' : '' }}">Last 7 Days</a>
                    <a href="{{ route('reports.index', ['start_date' => $monthStart, 'end_date' => $today]) }}" class="btn btn-default btn-sm btn-flat {{ $startDate === $monthStart && $endDate === $today ? 'active' : '' }}">This Month</a>
                    <a href="{{ route('reports.index', ['start_date' => $lastMonthStart, 'end_date' => $lastMonthEnd]) }}" class="btn btn-default btn-sm btn-flat {{ $startDate === $lastMonthStart && $endDate === $lastMonthEnd ? 'active' : '' }}">Last Month</a>
                </div>
                <button type="button" onclick="openPeriodModal()" class="btn btn-primary btn-sm btn-flat" style="margin-left: 6px;">
                    <i class="fa fa-calendar"></i> Custom Range
                </button>
                <a href="{{ route('reports.export_pdf', [$startDate, $endDate]) }}" target="_blank" class="btn btn-default btn-sm btn-flat pull-right">
                    <i class="fa fa-file-pdf-o"></i> Export PDF
                </a>
            </div>
            <div class="box-body table-responsive">
                <table class="table table-striped table-bordered table-hover">
                    <thead>
                        <tr>
                            <th width="5%">#</th>
                            <th>Date</th>
                            <th>Sales</th>
                            <th>Purchases</th>
                            <th>Expenses</th>
                            <th>Net Income</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

@includeIf('reports.form')
@endsection

@push('scripts')
<script src="{{ asset('/AdminLTE-2/bower_components/bootstrap-datepicker/dist/js/bootstrap-datepicker.min.js') }}"></script>
<script>
    let table;

    $(function () {
        table = $('.table').DataTable({
            responsive: true,
            processing: true,
            serverSide: true,
            autoWidth: false,
            ajax: { url: '{{ route('reports.data', [$startDate, $endDate]) }}' },
            columns: [
                { data: 'DT_RowIndex', searchable: false, sortable: false },
                { data: 'date' },
                { data: 'sales' },
                { data: 'purchases' },
                { data: 'expenses' },
                { data: 'income' }
            ],
            dom: 'Brt',
            bSort: false,
            bPaginate: false
        });

        $('.datepicker').datepicker({
            format: 'yyyy-mm-dd',
            autoclose: true
        });
    });

    function openPeriodModal() {
        $('#modal-form').modal('show');
    }
</script>
@endpush
