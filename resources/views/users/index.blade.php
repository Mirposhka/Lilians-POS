@extends('layouts.master')

@section('title')
    User List
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Users</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <button type="button" onclick="addForm('{{ route('users.store') }}')" class="btn btn-success btn-flat">
                    <i class="fa fa-plus-circle"></i> Add Cashier User
                </button>
            </div>
            <div class="box-body table-responsive">
                <table class="table table-striped table-bordered table-hover">
                    <thead>
                        <tr>
                            <th width="5%">#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th width="12%">Actions</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

@includeIf('users.form')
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
            ajax: { url: '{{ route('users.data') }}' },
            columns: [
                { data: 'DT_RowIndex', searchable: false, sortable: false },
                { data: 'name' },
                { data: 'email' },
                { data: 'actions', searchable: false, sortable: false }
            ]
        });

        PosUI.initModalCrud(table, {
            addTitle: 'Add User',
            editTitle: 'Edit User',
            onAdd: function () {
                $('#password, #password_confirmation').attr('required', true);
            },
            onEdit: function () {
                $('#password, #password_confirmation').attr('required', false);
            },
            populate: function ($form, res) {
                $form.find('[name=name]').val(res.name);
                $form.find('[name=email]').val(res.email);
            }
        });
    });
</script>
@endpush
