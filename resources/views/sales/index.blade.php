@extends('layouts.master')

@section('title')
    Sales History
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Sales History</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-body table-responsive">
                <table class="table table-striped table-bordered table-sales table-hover">
                    <thead>
                        <tr>
                            <th width="5%">#</th>
                            <th>Date</th>
                            <th>Member Code</th>
                            <th>Items</th>
                            <th>Total Price</th>
                            <th>Discount</th>
                            <th>Total Pay</th>
                            <th>Cashier</th>
                            <th width="12%">Actions</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

@includeIf('sales.detail')
@endsection

@push('scripts')
<script>
    let table, detailTable;

    $(function () {
        table = $('.table-sales').DataTable({
            responsive: true,
            processing: true,
            serverSide: true,
            autoWidth: false,
            ajax: { url: '{{ route('sales.data') }}' },
            columns: [
                { data: 'DT_RowIndex', searchable: false, sortable: false },
                { data: 'date' },
                { data: 'member_code', name: 'member.code' },
                { data: 'total_items' },
                { data: 'total_price' },
                { data: 'discount' },
                { data: 'total_pay' },
                { data: 'cashier', name: 'user.name' },
                { data: 'actions', searchable: false, sortable: false }
            ]
        });

        detailTable = $('.table-detail').DataTable({
            processing: true,
            bSort: false,
            dom: 'Brt',
            columns: [
                { data: 'DT_RowIndex', searchable: false, sortable: false },
                { data: 'product_code' },
                { data: 'product_name' },
                { data: 'selling_price' },
                { data: 'quantity' },
                { data: 'subtotal' }
            ]
        });
    });

    function showDetail(url) {
        $('#modal-detail').modal('show');
        detailTable.ajax.url(url).load();
    }

    function deleteData(url) {
        PosUI.confirm('Delete this sale? Sold product stock will be restored.', function () {
            $.post(url, {
                _token: $('[name=csrf-token]').attr('content'),
                _method: 'delete'
            })
                .done(function () {
                    table.ajax.reload(null, false);
                    PosUI.notify('Sale deleted and stock restored.');
                })
                .fail(function (xhr) {
                    PosUI.notify(PosUI.extractError(xhr, 'Unable to delete sale.'), 'danger');
                });
        }, 'Delete Sale');
    }
</script>
@endpush
