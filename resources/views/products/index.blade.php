@extends('layouts.master')

@section('title')
    Product List
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Products</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <div class="btn-group">
                    <button type="button" onclick="addForm('{{ route('products.store') }}')" class="btn btn-success btn-flat">
                        <i class="fa fa-plus-circle"></i> Add Product
                    </button>
                    <button type="button" onclick="deleteSelected('{{ route('products.delete_selected') }}')" class="btn btn-danger btn-flat">
                        <i class="fa fa-trash"></i> Delete Selected
                    </button>
                    <button type="button" onclick="printBarcode('{{ route('products.print_barcode') }}')" class="btn btn-default btn-flat">
                        <i class="fa fa-barcode"></i> Print Barcode
                    </button>
                </div>
            </div>
            <div class="box-body table-responsive">
                <form action="" method="post" class="form-products">
                    @csrf
                    <table class="table table-striped table-bordered table-hover">
                        <thead>
                            <tr>
                                <th width="5%"><input type="checkbox" id="select_all" aria-label="Select all products"></th>
                                <th width="5%">#</th>
                                <th>Code</th>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Brand</th>
                                <th>Purchase Price</th>
                                <th>Selling Price</th>
                                <th>Discount</th>
                                <th>Stock</th>
                                <th width="12%">Actions</th>
                            </tr>
                        </thead>
                    </table>
                </form>
            </div>
        </div>
    </div>
</div>

@includeIf('products.form')
@endsection

@push('scripts')
<script>
    let table;

    $(function () {
        table = $('.table').DataTable({
            responsive: true,
            processing: true,
            serverSide: true,
            autoWidth: false,
            ajax: { url: '{{ route('products.data') }}' },
            columns: [
                { data: 'select_all', searchable: false, sortable: false },
                { data: 'DT_RowIndex', searchable: false, sortable: false },
                { data: 'code' },
                { data: 'name' },
                { data: 'category_name' },
                { data: 'brand' },
                { data: 'purchase_price' },
                { data: 'selling_price' },
                { data: 'discount' },
                { data: 'stock' },
                { data: 'actions', searchable: false, sortable: false }
            ]
        }).on('draw.dt', function () {
            $('#select_all').prop('checked', false);
        });

        PosUI.initModalCrud(table, {
            addTitle: 'Add Product',
            editTitle: 'Edit Product',
            populate: function ($form, res) {
                $form.find('[name=name]').val(res.name);
                $form.find('[name=category_id]').val(res.category_id);
                $form.find('[name=brand]').val(res.brand);
                $form.find('[name=purchase_price]').val(res.purchase_price);
                $form.find('[name=selling_price]').val(res.selling_price);
                $form.find('[name=discount]').val(res.discount);
                $form.find('[name=stock]').val(res.stock);
            }
        });

        $('#select_all').on('click', function () {
            $('.row-checkbox').prop('checked', this.checked);
        });
    });

    function deleteSelected(url) {
        if ($('.row-checkbox:checked').length < 1) {
            PosUI.notify('Select at least one product to delete.', 'danger');
            return;
        }
        PosUI.confirm('Delete all selected products? Products with sales or purchase history will be protected.', function () {
            $.post(url, $('.form-products').serialize())
                .done(function () {
                    $('#select_all').prop('checked', false);
                    table.ajax.reload(null, false);
                    PosUI.notify('Selected products deleted.');
                })
                .fail(function (xhr) {
                    PosUI.notify(PosUI.extractError(xhr, 'Unable to delete selected products.'), 'danger');
                });
        }, 'Delete Selected');
    }

    function printBarcode(url) {
        if ($('.row-checkbox:checked').length < 1) {
            PosUI.notify('Select at least one product to print barcodes.', 'danger');
            return;
        }
        var $form = $('.form-products');
        $form.attr('target', '_blank').attr('action', url).submit();
        $form.removeAttr('target').attr('action', '');
    }
</script>
@endpush
