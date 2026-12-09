@extends('layouts.master')

@section('title')
    Supplier List
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Suppliers</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <button type="button" onclick="addForm('{{ route('suppliers.store') }}')" class="btn btn-success btn-flat">
                    <i class="fa fa-plus-circle"></i> Add Supplier
                </button>
            </div>
            <div class="box-body table-responsive">
                <table class="table table-striped table-bordered table-hover">
                    <thead>
                        <tr>
                            <th width="5%">#</th>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Address</th>
                            <th width="12%">Actions</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

@includeIf('suppliers.form')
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
            ajax: { url: '{{ route('suppliers.data') }}' },
            columns: [
                { data: 'DT_RowIndex', searchable: false, sortable: false },
                { data: 'name' },
                { data: 'phone' },
                { data: 'address' },
                { data: 'actions', searchable: false, sortable: false }
            ]
        });

        PosUI.initModalCrud(table, {
            addTitle: 'Add Supplier',
            editTitle: 'Edit Supplier',
            populate: function ($form, res) {
                $form.find('[name=name]').val(res.name);
                $form.find('[name=phone]').val(res.phone);
                $form.find('[name=address]').val(res.address);
            }
        });
    });
</script>
@endpush
