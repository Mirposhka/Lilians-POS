@extends('layouts.master')

@section('title')
    Cashier Workspace
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Dashboard</li>
@endsection

@section('content')
<div class="row pos-kpi-grid">
    <div class="col-md-4">
        <div class="pos-kpi-card">
            <div>
                <div class="pos-kpi-label">Your Sales Today</div>
                <div class="pos-kpi-value">{{ format_currency($todaySalesCount) }}</div>
                <span class="text-muted" style="font-size: 12px;">Completed transactions</span>
            </div>
            <div class="pos-kpi-icon"><i class="fa fa-shopping-cart" aria-hidden="true"></i></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="pos-kpi-card kpi-info">
            <div>
                <div class="pos-kpi-label">Today's Revenue</div>
                <div class="pos-kpi-value">₱ {{ format_currency($todaySalesTotal) }}</div>
                <span class="text-muted" style="font-size: 12px;">Collected by {{ auth()->user()->name }}</span>
            </div>
            <div class="pos-kpi-icon"><i class="fa fa-money" aria-hidden="true"></i></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="pos-kpi-card" style="display: block;">
            <div class="pos-kpi-label">Quick Actions</div>
            <div style="margin-top: 10px;">
                <a href="{{ route('pos.new') }}" class="btn btn-success btn-flat">
                    <i class="fa fa-cart-plus"></i> New Sale
                </a>
                @if (session('sale_id'))
                    <a href="{{ route('pos.index') }}" class="btn btn-default btn-flat" style="margin-left: 6px;">
                        <i class="fa fa-cart-arrow-down"></i> Resume Sale
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Your Recent Sales</h3>
            </div>
            <div class="box-body table-responsive no-padding">
                @if ($recentSales->isEmpty())
                    <p class="text-muted" style="padding: 16px; margin: 0;">You have not completed any sales yet. Click "New Sale" to start checkout.</p>
                @else
                    <table class="table table-striped table-hover" style="margin-bottom: 0;">
                        <thead>
                            <tr>
                                <th>Sale #</th>
                                <th>Date</th>
                                <th>Member</th>
                                <th class="text-right">Items</th>
                                <th class="text-right">Total Pay</th>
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
                                    <td>{{ format_date($sale->created_at, false) }}</td>
                                    <td>{{ $sale->member?->code ?? 'Walk-in' }}</td>
                                    <td class="text-right">{{ format_currency($sale->total_items) }}</td>
                                    <td class="text-right"><strong>₱ {{ format_currency($sale->total_pay) }}</strong></td>
                                    <td class="text-right">
                                        <a href="{{ $printUrl }}" target="_blank" class="btn btn-xs btn-default btn-flat" title="Reprint receipt" aria-label="Reprint receipt">
                                            <i class="fa fa-print"></i> Reprint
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
