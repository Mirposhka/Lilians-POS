@extends('layouts.master')

@section('title')
    Purchase Entry
@endsection

@push('css')
<style>
    .table-purchase-items tbody tr:last-child {
        display: none;
    }
</style>
@endpush

@section('breadcrumb')
    @parent
    <li><a href="{{ route('purchases.index') }}">Purchases</a></li>
    <li class="active">Purchase Entry</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <div class="row">
                    <div class="col-sm-4"><strong>Supplier:</strong> {{ $supplier->name }}</div>
                    <div class="col-sm-4"><strong>Phone:</strong> {{ $supplier->phone }}</div>
                    <div class="col-sm-4"><strong>Address:</strong> {{ $supplier->address ?: '-' }}</div>
                </div>
            </div>

            <div class="box-body">
                <form class="form-product">
                    @csrf
                    <input type="hidden" name="purchase_id" id="purchase_id" value="{{ $purchaseId }}">
                    <input type="hidden" name="product_id" id="product_id">
                    <div class="form-group row">
                        <label for="product_code" class="col-md-2 col-sm-3 control-label">Product Code</label>
                        <div class="col-md-5 col-sm-7">
                            <div class="input-group">
                                <input type="text" class="form-control" name="product_code" id="product_code" placeholder="Scan barcode or enter code (e.g. P000001)" autofocus>
                                <span class="input-group-btn">
                                    <button onclick="openProductModal()" class="btn btn-primary btn-flat" type="button" title="Browse products" aria-label="Browse products">
                                        <i class="fa fa-search-plus"></i> Browse
                                    </button>
                                </span>
                            </div>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped table-bordered table-purchase-items table-hover">
                        <thead>
                            <tr>
                                <th width="5%">#</th>
                                <th>Code</th>
                                <th>Name</th>
                                <th>Purchase Price</th>
                                <th width="14%">Quantity</th>
                                <th>Subtotal</th>
                                <th width="10%">Actions</th>
                            </tr>
                        </thead>
                    </table>
                    <p class="pos-empty-hint" id="purchase-empty-hint" style="display: none;">No items added yet. Enter a product code or click Browse.</p>
                </div>

                <div class="row" style="margin-top: 16px;">
                    <div class="col-md-7">
                        <div class="pos-total-display" id="display-total">₱ 0</div>
                        <div class="pos-words-display" id="display-words">Zero Pesos</div>
                    </div>
                    <div class="col-md-5 pos-summary-panel">
                        <form action="{{ route('purchases.store') }}" class="form-purchase form-horizontal" method="post">
                            @csrf
                            <input type="hidden" name="purchase_id" value="{{ $purchaseId }}">

                            <div class="form-group row">
                                <label for="total_formatted" class="col-sm-4 control-label">Subtotal</label>
                                <div class="col-sm-8">
                                    <input type="text" id="total_formatted" class="form-control" readonly>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="discount" class="col-sm-4 control-label">Discount (%)</label>
                                <div class="col-sm-8">
                                    <input type="number" min="0" max="100" name="discount" id="discount" class="form-control" value="{{ $discount }}">
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="paid_formatted" class="col-sm-4 control-label">Total Payable</label>
                                <div class="col-sm-8">
                                    <input type="text" id="paid_formatted" class="form-control" readonly>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="box-footer clearfix">
                <form action="{{ route('purchase_details.cancel') }}" method="post" id="form-cancel-purchase" style="display: inline;">
                    @csrf
                    @method('delete')
                    <button type="button" class="btn btn-default btn-flat text-danger btn-cancel-purchase">
                        <i class="fa fa-times"></i> Discard Draft
                    </button>
                </form>
                <div class="pull-right">
                    <a href="{{ route('purchases.index') }}" class="btn btn-default btn-flat">Back to Purchases</a>
                    <button type="button" class="btn btn-success btn-flat btn-save-purchase">
                        <i class="fa fa-check"></i> Complete Purchase
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@includeIf('purchase_details.product')
@endsection

@push('scripts')
<script>
    let table;

    $(function () {
        $('body').attr('data-force-collapse', 'true').addClass('sidebar-collapse');

        table = $('.table-purchase-items').DataTable({
            responsive: true,
            processing: true,
            serverSide: true,
            autoWidth: false,
            ajax: { url: '{{ route('purchase_details.data', $purchaseId) }}' },
            columns: [
                { data: 'DT_RowIndex', searchable: false, sortable: false },
                { data: 'product_code' },
                { data: 'product_name' },
                { data: 'purchase_price' },
                { data: 'quantity' },
                { data: 'subtotal' },
                { data: 'actions', searchable: false, sortable: false }
            ],
            dom: 'Brt',
            bSort: false,
            paginate: false
        }).on('draw.dt', function () {
            var itemCount = parseInt($('.total_items').text() || '0', 10);
            $('#purchase-empty-hint').toggle(itemCount === 0);
            loadForm($('#discount').val());
        });

        $('.table-product').DataTable();

        $('.form-product').on('submit', function (e) {
            e.preventDefault();
            if (! $.trim($('#product_code').val())) return;
            $('#product_id').val('');
            addProduct();
        });

        var updateQuantity = PosUI.debounce(function ($input) {
            var id = $input.data('id');
            var qty = parseInt($input.val(), 10);

            if (isNaN(qty) || qty < 1) {
                $input.val(1);
                qty = 1;
            } else if (qty > 10000) {
                $input.val(10000);
                qty = 10000;
            }

            $.post(`{{ url('/purchase-details') }}/${id}`, {
                _token: $('[name=csrf-token]').attr('content'),
                _method: 'put',
                quantity: qty
            })
                .done(function () {
                    table.ajax.reload(null, false);
                })
                .fail(function (xhr) {
                    PosUI.notify(PosUI.extractError(xhr, 'Unable to update quantity.'), 'danger');
                    table.ajax.reload(null, false);
                });
        }, 300);

        $(document).on('input change', '.quantity', function () {
            updateQuantity($(this));
        });

        $(document).on('click', '.qty-dec, .qty-inc', function () {
            var $input = $(this).closest('.pos-qty-stepper').find('.quantity');
            var current = parseInt($input.val() || '1', 10);
            var delta = $(this).hasClass('qty-inc') ? 1 : -1;
            $input.val(Math.max(1, current + delta)).trigger('change');
        });

        $('.btn-cancel-purchase').on('click', function () {
            PosUI.confirm('Discard this purchase draft and remove all staged items?', function () {
                document.getElementById('form-cancel-purchase').submit();
            }, 'Discard Draft');
        });

        $(document).on('input', '#discount', function () {
            var val = $(this).val();
            if (val === '' || parseFloat(val) < 0) $(this).val(0);
            if (parseFloat(val) > 100) $(this).val(100);
            loadForm($(this).val());
        });

        $('.btn-save-purchase').on('click', function () {
            var itemCount = parseInt($('.total_items').text() || '0', 10);
            if (itemCount < 1) {
                PosUI.notify('Please add at least one product before completing the purchase.', 'danger');
                return;
            }
            PosUI.setLoading($(this), true);
            $('.form-purchase').submit();
        });
    });

    function openProductModal() {
        $('#modal-product').modal('show');
    }

    function selectProduct(id, code) {
        $('#product_id').val(id);
        $('#product_code').val(code);
        $('#modal-product').modal('hide');
        addProduct();
    }

    function addProduct() {
        $.post('{{ route('purchase_details.store') }}', $('.form-product').serialize())
            .done(function () {
                $('#product_id').val('');
                $('#product_code').val('').focus();
                table.ajax.reload(null, false);
            })
            .fail(function (xhr) {
                PosUI.notify(PosUI.extractError(xhr, 'Unable to add product.'), 'danger');
                $('#product_code').select();
            });
    }

    function deleteData(url) {
        $.post(url, {
            _token: $('[name=csrf-token]').attr('content'),
            _method: 'delete'
        })
            .done(function () {
                table.ajax.reload(null, false);
            })
            .fail(function (xhr) {
                PosUI.notify(PosUI.extractError(xhr, 'Unable to remove item.'), 'danger');
            });
    }

    function loadForm(discount = 0) {
        var d = parseFloat(discount);
        var total = parseFloat($('.total').text());
        d = isNaN(d) ? 0 : Math.max(0, Math.min(100, d));
        total = isNaN(total) ? 0 : Math.max(0, total);

        $.get(`{{ url('/purchase-details/load-form') }}/${d}/${total}`)
            .done(function (res) {
                $('#total_formatted').val('₱ ' + res.total_formatted);
                $('#paid_formatted').val('₱ ' + res.paid_formatted);
                $('#display-total').text('₱ ' + res.paid_formatted);
                $('#display-words').text(res.amount_in_words);
            })
            .fail(function (xhr) {
                PosUI.notify(PosUI.extractError(xhr, 'Unable to calculate totals.'), 'danger');
            });
    }
</script>
@endpush
