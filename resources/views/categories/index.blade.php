@extends('layouts.master')

@section('title')
    Category List
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Categories</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <button type="button" onclick="addForm('{{ route('categories.store') }}')" class="btn btn-success btn-flat">
                    <i class="fa fa-plus-circle"></i> Add Category
                </button>
            </div>
            <div class="box-body table-responsive">
                <table class="table table-striped table-bordered table-hover">
                    <thead>
                        <tr>
                            <th width="5%">#</th>
                            <th>Category</th>
                            <th width="15%">Actions</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

@includeIf('categories.form')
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
            ajax: { url: '{{ route('categories.data') }}' },
            columns: [
                { data: 'DT_RowIndex', searchable: false, sortable: false },
                { data: 'name' },
                { data: 'actions', searchable: false, sortable: false }
            ]
        });

        PosUI.initModalCrud(table, {
            addTitle: 'Add Category',
            editTitle: 'Edit Category',
            populate: function ($form, res) {
                $form.find('[name=name]').val(res.name);
            }
        });
    });
</script>
@endpush
