<div class="modal fade" id="modal-product" tabindex="-1" role="dialog" aria-labelledby="modal-product-title">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="modal-product-title">Select Product</h4>
            </div>
            <div class="modal-body table-responsive">
                <table class="table table-striped table-bordered table-product table-hover">
                    <thead>
                        <tr>
                            <th width="5%">#</th>
                            <th>Code</th>
                            <th>Name</th>
                            <th>Purchase Price</th>
                            <th>Stock</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $key => $item)
                            <tr>
                                <td>{{ $key + 1 }}</td>
                                <td><span class="label label-success">{{ $item->code }}</span></td>
                                <td>{{ $item->name }}</td>
                                <td>₱ {{ format_currency($item->purchase_price) }}</td>
                                <td>{{ format_currency($item->stock) }}</td>
                                <td>
                                    <button type="button" class="btn btn-primary btn-xs btn-flat"
                                            onclick="selectProduct('{{ $item->id }}', '{{ $item->code }}')">
                                        <i class="fa fa-check-circle"></i> Select
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
