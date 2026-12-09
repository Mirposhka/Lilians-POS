@extends('layouts.master')

@section('title')
    POS Register
@endsection

@section('breadcrumb')
    @parent
    <li class="active">POS Register</li>
@endsection

@section('content')
<div class="pos-register">
    {{-- Left: Live Product Catalog --}}
    <section class="pos-catalog-pane" aria-label="Product catalog">
        <div class="pos-catalog-toolbar">
            <form class="form-product pos-search-form" autocomplete="off">
                @csrf
                <input type="hidden" name="sale_id" id="sale_id" value="{{ $saleId }}">
                <input type="hidden" name="product_id" id="product_id">
                <div class="pos-search-box">
                    <i class="fa fa-search pos-search-icon" aria-hidden="true"></i>
                    <input type="text" class="form-control pos-search-input" name="product_code" id="product_code"
                           placeholder="Scan barcode or search products by name, code, brand... (F2)" autofocus>
                    <button type="button" class="pos-search-clear" id="btn-clear-search" aria-label="Clear search" style="display: none;">
                        <i class="fa fa-times" aria-hidden="true"></i>
                    </button>
                </div>
            </form>

            <div class="pos-shortcut-bar" style="margin-top: 8px;">
                <span><kbd>F2</kbd> Search / Scan</span>
                <span><kbd>F4</kbd> Member</span>
                <span><kbd>F8</kbd> Cash Received</span>
                <span><kbd>F9</kbd> Complete Sale</span>
            </div>
        </div>

        <div class="pos-category-pills" role="tablist" aria-label="Filter by category">
            <button type="button" class="pos-pill active" data-category="all">
                All <span class="pos-pill-count">{{ $products->count() }}</span>
            </button>
            @foreach ($categories as $category)
                @php
                    $catCount = $products->where('category_id', $category->id)->count();
                @endphp
                @if ($catCount > 0)
                    <button type="button" class="pos-pill" data-category="{{ $category->id }}">
                        {{ $category->name }} <span class="pos-pill-count">{{ $catCount }}</span>
                    </button>
                @endif
            @endforeach
        </div>

        <div class="pos-product-grid" id="pos-product-grid">
            @forelse ($products as $item)
                @php
                    $isOut = $item->stock < 1;
                    $isLow = ! $isOut && $item->stock <= 5;
                    $netPrice = $item->discount > 0
                        ? (int) round($item->selling_price - ($item->discount / 100 * $item->selling_price))
                        : $item->selling_price;
                @endphp
                <button type="button"
                        class="pos-product-tile {{ $isOut ? 'is-out' : '' }}"
                        data-id="{{ $item->id }}"
                        data-code="{{ strtolower($item->code) }}"
                        data-raw-code="{{ $item->code }}"
                        data-name="{{ strtolower($item->name) }}"
                        data-brand="{{ strtolower((string) $item->brand) }}"
                        data-category="{{ $item->category_id }}"
                        data-stock="{{ $item->stock }}"
                        {{ $isOut ? 'disabled' : '' }}>
                    <span class="pos-tile-cart-badge" style="display: none;">0</span>

                    <div class="pos-tile-top">
                        <span class="pos-tile-code">{{ $item->code }}</span>
                        @if ($isOut)
                            <span class="label label-danger">Out</span>
                        @elseif ($isLow)
                            <span class="label label-warning">{{ $item->stock }} left</span>
                        @else
                            <span class="label label-success">{{ $item->stock }} in stock</span>
                        @endif
                    </div>

                    <div class="pos-tile-name">{{ $item->name }}</div>
                    <div class="pos-tile-meta">
                        {{ $item->category?->name ?? 'Uncategorized' }}@if($item->brand) &middot; {{ $item->brand }}@endif
                    </div>

                    <div class="pos-tile-bottom">
                        <div class="pos-tile-price">
                            ₱ {{ format_currency($netPrice) }}
                            @if ($item->discount > 0)
                                <span class="pos-tile-orig">₱ {{ format_currency($item->selling_price) }}</span>
                            @endif
                        </div>
                        @if ($item->discount > 0)
                            <span class="pos-tile-disc">-{{ $item->discount }}%</span>
                        @endif
                    </div>
                </button>
            @empty
                <div class="pos-catalog-empty">
                    <i class="fa fa-cubes" aria-hidden="true"></i>
                    <p>No products in catalog yet.</p>
                    @if ((int) auth()->user()->role === 1)
                        <a href="{{ route('products.index') }}" class="btn btn-sm btn-success btn-flat">Add Products</a>
                    @endif
                </div>
            @endforelse
        </div>

        <div class="pos-catalog-empty" id="pos-no-matches" style="display: none;">
            <i class="fa fa-search" aria-hidden="true"></i>
            <p>No products match your search or category filter.</p>
        </div>
    </section>

    {{-- Right: Sticky Register Cart & Checkout --}}
    <aside class="pos-cart-pane" aria-label="Current order">
        <div class="pos-cart-header">
            <div>
                <div class="pos-cart-title">
                    Current Sale <span class="pos-cart-id">#{{ pad_zero($saleId, 6) }}</span>
                </div>
                <div class="pos-cart-sub" id="cart-item-summary">0 items</div>
            </div>
            <div class="pos-cart-header-actions">
                <button type="button" class="btn btn-xs btn-default btn-flat" onclick="openMemberModal()" title="Attach member (F4)">
                    <i class="fa fa-id-card-o"></i>
                    <span id="member-chip-label">{{ $selectedMember->code ? $selectedMember->code : 'Member' }}</span>
                </button>
                <button type="button" class="btn btn-xs btn-default btn-flat" id="btn-clear-member"
                        onclick="clearMember()" title="Remove member" aria-label="Remove member"
                        style="{{ $selectedMember->id ? '' : 'display: none;' }}">
                    <i class="fa fa-times"></i>
                </button>
                <form action="{{ route('pos.cancel') }}" method="post" id="form-cancel-sale" style="display: inline;">
                    @csrf
                    @method('delete')
                    <button type="button" class="btn btn-xs btn-default btn-flat text-danger btn-cancel-sale" title="Discard draft" aria-label="Discard draft">
                        <i class="fa fa-trash-o"></i>
                    </button>
                </form>
            </div>
        </div>

        <div class="pos-cart-items" id="pos-cart-items">
            <div class="pos-cart-empty" id="pos-cart-empty">
                <i class="fa fa-shopping-basket" aria-hidden="true"></i>
                <p>Cart is empty</p>
                <span>Tap a product on the left or scan a barcode to start checkout.</span>
            </div>
        </div>

        <div class="pos-cart-checkout">
            <form action="{{ route('pos.save') }}" class="form-sale" method="post">
                @csrf
                <input type="hidden" name="sale_id" value="{{ $saleId }}">
                <input type="hidden" name="total_pay" id="total_pay" value="0">
                <input type="hidden" name="member_id" id="member_id" value="{{ $selectedMember->id }}">
                <input type="hidden" name="discount" id="discount" value="{{ ! empty($selectedMember->id) ? $discount : 0 }}">

                <div class="pos-totals-lines">
                    <div class="pos-total-line">
                        <span>Subtotal</span>
                        <strong id="summary-subtotal">₱ 0</strong>
                    </div>
                    <div class="pos-total-line" id="row-member-discount" style="{{ ! empty($selectedMember->id) ? '' : 'display: none;' }}">
                        <span>Member Discount (<span id="summary-discount-pct">{{ ! empty($selectedMember->id) ? $discount : 0 }}</span>%)</span>
                        <strong class="text-success" id="summary-discount-amt">-₱ 0</strong>
                    </div>
                    <div class="pos-total-line pos-total-due">
                        <span>Total Due</span>
                        <strong id="summary-total-pay">₱ 0</strong>
                    </div>
                </div>

                <div class="pos-tender-section">
                    <div class="pos-quick-tender">
                        <button type="button" class="btn btn-default btn-xs btn-flat" onclick="setExactCash()">Exact</button>
                        <button type="button" class="btn btn-default btn-xs btn-flat" onclick="addCash(10)">+₱10</button>
                        <button type="button" class="btn btn-default btn-xs btn-flat" onclick="addCash(20)">+₱20</button>
                        <button type="button" class="btn btn-default btn-xs btn-flat" onclick="addCash(50)">+₱50</button>
                        <button type="button" class="btn btn-default btn-xs btn-flat" onclick="addCash(100)">+₱100</button>
                        <button type="button" class="btn btn-default btn-xs btn-flat" onclick="clearCash()">Clear</button>
                    </div>

                    <div class="pos-tender-row">
                        <label for="received_amount">Cash Received (₱)</label>
                        <input type="number" min="0" id="received_amount" class="form-control pos-tender-input"
                               name="received_amount" value="{{ $sale->received_amount ?? 0 }}">
                    </div>

                    <div class="pos-change-banner" id="pos-change-banner">
                        <span id="change-label">Amount Due</span>
                        <strong id="change-amount">₱ 0</strong>
                    </div>
                    <div class="pos-change-words" id="display-words">Zero Pesos</div>
                </div>

                <button type="button" class="btn btn-success btn-lg btn-block btn-flat btn-save-sale">
                    <i class="fa fa-check-circle"></i> Complete Sale &middot; <span id="btn-pay-amount">₱ 0</span>
                </button>
            </form>
        </div>
    </aside>
</div>

@includeIf('sale_details.member')
@endsection

@push('scripts')
<script>
    let cartTotal = 0;
    let cartItemsCount = 0;
    let activeCategory = 'all';

    $(function () {
        $('body').attr('data-force-collapse', 'true').addClass('sidebar-collapse');
        $('.table-member').DataTable();
        refreshCart();

        // Category pill filtering
        $('.pos-pill').on('click', function () {
            $('.pos-pill').removeClass('active');
            $(this).addClass('active');
            activeCategory = String($(this).data('category'));
            filterCatalog();
        });

        // Live catalog search + clear
        $('#product_code').on('input', function () {
            $('#btn-clear-search').toggle($.trim($(this).val()).length > 0);
            filterCatalog();
        });

        $('#btn-clear-search').on('click', function () {
            $('#product_code').val('').trigger('input').focus();
        });

        // Enter key: exact barcode/code match OR single visible search result
        $('.form-product').on('submit', function (e) {
            e.preventDefault();
            var query = $.trim($('#product_code').val());
            if (! query) return;

            var $visibleTiles = $('.pos-product-tile:visible:not(:disabled)');
            var exactTile = $visibleTiles.filter(function () {
                return String($(this).data('code')) === query.toLowerCase();
            }).first();

            if (exactTile.length) {
                addProductById(exactTile.data('id'));
                return;
            }
            if ($visibleTiles.length === 1) {
                addProductById($visibleTiles.first().data('id'));
                return;
            }

            // Fallback to server barcode lookup
            $('#product_id').val('');
            submitAddProduct();
        });

        // Tap / click product tile
        $(document).on('click', '.pos-product-tile:not(:disabled)', function () {
            addProductById($(this).data('id'));
        });

        // Cart quantity stepper & input
        var pushQuantity = PosUI.debounce(function ($input) {
            var id = $input.data('id');
            var max = parseInt($input.attr('max') || '10000', 10);
            var qty = parseInt($input.val(), 10);

            if (isNaN(qty) || qty < 1) {
                $input.val(1);
                qty = 1;
            } else if (qty > max) {
                $input.val(max);
                qty = max;
                PosUI.notify('Quantity capped at available stock (' + max + ').', 'danger');
            }

            $.post(`{{ url('/pos') }}/${id}`, {
                _token: $('[name=csrf-token]').attr('content'),
                _method: 'put',
                quantity: qty
            })
                .done(function () {
                    refreshCart();
                })
                .fail(function (xhr) {
                    PosUI.notify(PosUI.extractError(xhr, 'Unable to update quantity.'), 'danger');
                    refreshCart();
                });
        }, 200);

        $(document).on('input change', '.pos-cart-qty', function () {
            pushQuantity($(this));
        });

        $(document).on('click', '.qty-dec, .qty-inc', function () {
            var $input = $(this).closest('.pos-qty-stepper').find('.pos-cart-qty');
            var current = parseInt($input.val() || '1', 10);
            var delta = $(this).hasClass('qty-inc') ? 1 : -1;
            $input.val(Math.max(1, current + delta)).trigger('change');
        });

        $(document).on('click', '.btn-remove-item', function () {
            var url = $(this).data('url');
            $.post(url, {
                _token: $('[name=csrf-token]').attr('content'),
                _method: 'delete'
            })
                .done(function () {
                    refreshCart();
                })
                .fail(function (xhr) {
                    PosUI.notify(PosUI.extractError(xhr, 'Unable to remove item.'), 'danger');
                });
        });

        var reloadPayment = PosUI.debounce(function () {
            loadForm($('#discount').val(), $('#received_amount').val());
        }, 100);

        $('#received_amount').on('input', function () {
            if ($(this).val() === '') $(this).val(0).select();
            reloadPayment();
        }).on('focus', function () {
            $(this).select();
        });

        $('.btn-save-sale').on('click', function () {
            var totalPay = parseFloat($('#total_pay').val() || '0');
            var received = parseFloat($('#received_amount').val() || '0');

            if (cartItemsCount < 1) {
                PosUI.notify('Add at least one product before completing the sale.', 'danger');
                return;
            }
            if (isNaN(received) || received < totalPay) {
                PosUI.notify('Cash received is less than the total due.', 'danger');
                $('#received_amount').focus().select();
                return;
            }

            PosUI.setLoading($(this), true);
            $('.form-sale').submit();
        });

        $('.btn-cancel-sale').on('click', function () {
            PosUI.confirm('Discard this active sale draft and clear all items?', function () {
                document.getElementById('form-cancel-sale').submit();
            }, 'Discard Sale');
        });

        // Keyboard shortcuts
        $(document).on('keydown', function (e) {
            if (e.key === 'F2') {
                e.preventDefault();
                $('#product_code').focus().select();
            } else if (e.key === 'F4') {
                e.preventDefault();
                openMemberModal();
            } else if (e.key === 'F8') {
                e.preventDefault();
                $('#received_amount').focus().select();
            } else if (e.key === 'F9') {
                e.preventDefault();
                $('.btn-save-sale').trigger('click');
            }
        });
    });

    function filterCatalog() {
        var term = $.trim($('#product_code').val()).toLowerCase();
        var visibleCount = 0;

        $('.pos-product-tile').each(function () {
            var $tile = $(this);
            var catMatch = activeCategory === 'all' || String($tile.data('category')) === activeCategory;
            var textMatch = ! term
                || String($tile.data('name')).indexOf(term) !== -1
                || String($tile.data('code')).indexOf(term) !== -1
                || String($tile.data('brand')).indexOf(term) !== -1;

            var show = catMatch && textMatch;
            $tile.toggle(show);
            if (show) visibleCount++;
        });

        $('#pos-no-matches').toggle(visibleCount === 0 && $('.pos-product-tile').length > 0);
    }

    function addProductById(id) {
        $('#product_id').val(id);
        submitAddProduct();
    }

    function submitAddProduct() {
        $.post('{{ route('pos.store') }}', $('.form-product').serialize())
            .done(function () {
                $('#product_id').val('');
                $('#product_code').val('').trigger('input').focus();
                refreshCart();
            })
            .fail(function (xhr) {
                PosUI.notify(PosUI.extractError(xhr, 'Unable to add product.'), 'danger');
                $('#product_code').select();
            });
    }

    function refreshCart() {
        $.get('{{ route('pos.data', $saleId) }}')
            .done(function (res) {
                var items = res.data || [];
                cartTotal = parseFloat(res.total || 0);
                cartItemsCount = parseInt(res.total_items || 0, 10);

                renderCartItems(items);
                syncProductTileBadges(items);
                $('#cart-item-summary').text(cartItemsCount + (cartItemsCount === 1 ? ' item' : ' items'));
                loadForm($('#discount').val(), $('#received_amount').val());
            })
            .fail(function (xhr) {
                PosUI.notify(PosUI.extractError(xhr, 'Unable to load cart items.'), 'danger');
            });
    }

    function renderCartItems(items) {
        var $list = $('#pos-cart-items');
        $list.find('.pos-cart-row').remove();

        if (! items.length) {
            $('#pos-cart-empty').show();
            return;
        }

        $('#pos-cart-empty').hide();

        items.forEach(function (item) {
            var meta = '₱ ' + formatNum(item.raw_price) + (item.raw_discount > 0 ? ' (-' + item.raw_discount + '%)' : '');
            var $row = $('<div class="pos-cart-row"></div>');
            var $info = $('<div class="pos-cart-row-info"></div>');
            $info.append($('<div class="pos-cart-row-name"></div>').text(item.name));
            $info.append($('<div class="pos-cart-row-meta"></div>').text(meta));

            var $controls = $('<div class="pos-cart-row-controls"></div>');
            var $stepper = $(
                '<div class="input-group input-group-xs pos-qty-stepper">' +
                    '<span class="input-group-btn"><button type="button" class="btn btn-default qty-dec" aria-label="Decrease quantity">&minus;</button></span>' +
                    '<input type="number" min="1" max="' + item.raw_max_stock + '" class="form-control text-center pos-cart-qty" data-id="' + item.id + '" value="' + item.raw_quantity + '" aria-label="Quantity">' +
                    '<span class="input-group-btn"><button type="button" class="btn btn-default qty-inc" aria-label="Increase quantity">+</button></span>' +
                '</div>'
            );
            var $sub = $('<div class="pos-cart-row-subtotal"></div>').text('₱ ' + formatNum(item.raw_subtotal));
            var $remove = $('<button type="button" class="btn-remove-item" title="Remove item" aria-label="Remove item">&times;</button>')
                .attr('data-url', item.delete_url);

            $controls.append($stepper, $sub, $remove);
            $row.append($info, $controls);
            $list.append($row);
        });
    }

    function syncProductTileBadges(items) {
        var qtyByProduct = {};
        items.forEach(function (item) {
            qtyByProduct[item.product_id] = (qtyByProduct[item.product_id] || 0) + item.raw_quantity;
        });

        $('.pos-product-tile').each(function () {
            var $tile = $(this);
            var qty = qtyByProduct[$tile.data('id')] || 0;
            $tile.toggleClass('in-cart', qty > 0);
            $tile.find('.pos-tile-cart-badge').text(qty).toggle(qty > 0);
        });
    }

    function formatNum(n) {
        return Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 0 });
    }

    function setExactCash() {
        var due = parseFloat($('#total_pay').val() || '0');
        $('#received_amount').val(due).trigger('input');
    }

    function addCash(amount) {
        var current = parseFloat($('#received_amount').val() || '0');
        $('#received_amount').val((isNaN(current) ? 0 : current) + amount).trigger('input');
    }

    function clearCash() {
        $('#received_amount').val(0).trigger('input');
    }

    function openMemberModal() {
        $('#modal-member').modal('show');
    }

    function selectMember(id, code) {
        $('#member_id').val(id);
        $('#member-chip-label').text(code);
        $('#btn-clear-member').show();
        $('#discount').val('{{ $discount }}');
        $('#summary-discount-pct').text('{{ $discount }}');
        $('#row-member-discount').show();
        $('#modal-member').modal('hide');
        loadForm($('#discount').val(), $('#received_amount').val());
        $('#received_amount').focus().select();
    }

    function clearMember() {
        $('#member_id').val('');
        $('#member-chip-label').text('Member');
        $('#btn-clear-member').hide();
        $('#discount').val(0);
        $('#summary-discount-pct').text(0);
        $('#row-member-discount').hide();
        loadForm(0, $('#received_amount').val());
    }

    function loadForm(discount = 0, received = 0) {
        var d = parseFloat(discount);
        var total = parseFloat(cartTotal);
        var r = parseFloat(received);

        d = isNaN(d) ? 0 : Math.max(0, Math.min(100, d));
        total = isNaN(total) ? 0 : Math.max(0, total);
        r = isNaN(r) ? 0 : Math.max(0, r);

        $.get(`{{ url('/pos/load-form') }}/${d}/${total}/${r}`)
            .done(function (res) {
                var discountAmt = Math.max(0, Math.round(total - res.total_pay));
                $('#summary-subtotal').text('₱ ' + res.total_formatted);
                $('#summary-discount-amt').text('-₱ ' + formatNum(discountAmt));
                $('#summary-total-pay').text('₱ ' + res.total_pay_formatted);
                $('#btn-pay-amount').text('₱ ' + res.total_pay_formatted);
                $('#total_pay').val(res.total_pay);

                var $banner = $('#pos-change-banner');
                $banner.removeClass('is-short is-ready');

                if (r > 0) {
                    if (res.change < 0) {
                        $banner.addClass('is-short');
                        $('#change-label').text('Shortfall');
                    } else {
                        $banner.addClass('is-ready');
                        $('#change-label').text('Change Due');
                    }
                    $('#change-amount').text('₱ ' + res.change_formatted);
                    $('#display-words').text(res.change_in_words);
                } else {
                    $('#change-label').text('Amount Due');
                    $('#change-amount').text('₱ ' + res.total_pay_formatted);
                    $('#display-words').text(res.amount_in_words);
                }
            })
            .fail(function (xhr) {
                PosUI.notify(PosUI.extractError(xhr, 'Unable to calculate totals.'), 'danger');
            });
    }
</script>
@endpush
