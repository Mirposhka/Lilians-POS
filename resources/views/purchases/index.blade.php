@extends('layouts.master')

@section('title')
    Purchase List
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Purchases</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <button type="button" onclick="openSupplierModal()" class="btn btn-success btn-flat">
                    <i class="fa fa-plus-circle"></i> New Purchase
                </button>
                @if (! empty($activePurchaseId))
                    <a href="{{ route('purchase_details.index') }}" class="btn btn-default btn-flat">
                        <i class="fa fa-pencil"></i> Resume Active Purchase
                    </a>
                @endif
            </div>
            <div class="box-body table-responsive">
                <table class="table table-striped table-bordered table-purchases table-hover">
                    <thead>
                        <tr>
                            <th width="5%">#</th>
                            <th>Date</th>
                            <th>Supplier</th>
                            <th>Items</th>
                            <th>Total Price</th>
                            <th>Discount</th>
                            <th>Total Paid</th>
                            <th width="12%">Actions</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

@includeIf('purchases.supplier')
@includeIf('purchases.detail')
@endsection

@push('scripts')
<script>
    let table, detailTable;

    $(function () {
        table = $('.table-purchases').DataTable({
            responsive: true,
            processing: true,
            serverSide: true,
            autoWidth: false,
            ajax: { url: '{{ route('purchases.data') }}' },
            columns: [
                { data: 'DT_RowIndex', searchable: false, sortable: false },
                { data: 'date' },
                { data: 'supplier_name', name: 'supplier.name' },
                { data: 'total_items' },
                { data: 'total_price' },
                { data: 'discount' },
                { data: 'paid_amount' },
                { data: 'actions', searchable: false, sortable: false }
            ]
        });

        $('.table-supplier').DataTable();
        detailTable = $('.table-detail').DataTable({
            processing: true,
            bSort: false,
            dom: 'Brt',
            columns: [
                { data: 'DT_RowIndex', searchable: false, sortable: false },
                { data: 'product_code' },
                { data: 'product_name' },
                { data: 'purchase_price' },
                { data: 'quantity' },
                { data: 'subtotal' }
            ]
        });
    });

    function openSupplierModal() {
        $('#modal-supplier').modal('show');
    }

    function showDetail(url) {
        $('#modal-detail').modal('show');
        detailTable.ajax.url(url).load();
    }

    function deleteData(url) {
        PosUI.confirm('Delete this purchase? Completed stock additions will be reversed.', function () {
            $.post(url, {
                _token: $('[name=csrf-token]').attr('content'),
                _method: 'delete'
            })
                .done(function () {
                    table.ajax.reload(null, false);
                    PosUI.notify('Purchase deleted.');
                })
                .fail(function (xhr) {
                    PosUI.notify(PosUI.extractError(xhr, 'Unable to delete purchase.'), 'danger');
                });
        }, 'Delete Purchase');
    }
</script>
@endpush
