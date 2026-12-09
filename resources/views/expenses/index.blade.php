@extends('layouts.master')

@section('title')
    Expense List
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Expenses</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <button type="button" onclick="addForm('{{ route('expenses.store') }}')" class="btn btn-success btn-flat">
                    <i class="fa fa-plus-circle"></i> Add Expense
                </button>
            </div>
            <div class="box-body table-responsive">
                <table class="table table-striped table-bordered table-hover">
                    <thead>
                        <tr>
                            <th width="5%">#</th>
                            <th>Date</th>
                            <th>Description</th>
                            <th>Amount</th>
                            <th width="12%">Actions</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

@includeIf('expenses.form')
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
            ajax: { url: '{{ route('expenses.data') }}' },
            columns: [
                { data: 'DT_RowIndex', searchable: false, sortable: false },
                { data: 'created_at' },
                { data: 'description' },
                { data: 'amount' },
                { data: 'actions', searchable: false, sortable: false }
            ]
        });

        PosUI.initModalCrud(table, {
            addTitle: 'Add Expense',
            editTitle: 'Edit Expense',
            populate: function ($form, res) {
                $form.find('[name=description]').val(res.description);
                $form.find('[name=amount]').val(res.amount);
            }
        });
    });
</script>
@endpush
