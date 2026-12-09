@extends('layouts.master')

@section('title')
    Member List
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Members</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <div class="btn-group">
                    <button type="button" onclick="addForm('{{ route('members.store') }}')" class="btn btn-success btn-flat">
                        <i class="fa fa-plus-circle"></i> Add Member
                    </button>
                    <button type="button" onclick="printCards('{{ route('members.print_cards') }}')" class="btn btn-default btn-flat">
                        <i class="fa fa-id-card"></i> Print Member Cards
                    </button>
                </div>
            </div>
            <div class="box-body table-responsive">
                <form action="" method="post" class="form-members">
                    @csrf
                    <table class="table table-striped table-bordered table-hover">
                        <thead>
                            <tr>
                                <th width="5%"><input type="checkbox" id="select_all" aria-label="Select all members"></th>
                                <th width="5%">#</th>
                                <th>Code</th>
                                <th>Name</th>
                                <th>Phone</th>
                                <th>Address</th>
                                <th width="12%">Actions</th>
                            </tr>
                        </thead>
                    </table>
                </form>
            </div>
        </div>
    </div>
</div>

@includeIf('members.form')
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
            ajax: { url: '{{ route('members.data') }}' },
            columns: [
                { data: 'select_all', searchable: false, sortable: false },
                { data: 'DT_RowIndex', searchable: false, sortable: false },
                { data: 'code' },
                { data: 'name' },
                { data: 'phone' },
                { data: 'address' },
                { data: 'actions', searchable: false, sortable: false }
            ]
        }).on('draw.dt', function () {
            $('#select_all').prop('checked', false);
        });

        PosUI.initModalCrud(table, {
            addTitle: 'Add Member',
            editTitle: 'Edit Member',
            populate: function ($form, res) {
                $form.find('[name=name]').val(res.name);
                $form.find('[name=phone]').val(res.phone);
                $form.find('[name=address]').val(res.address);
            }
        });

        $('#select_all').on('click', function () {
            $('.row-checkbox').prop('checked', this.checked);
        });
    });

    function printCards(url) {
        if ($('.row-checkbox:checked').length < 1) {
            PosUI.notify('Select at least one member to print cards.', 'danger');
            return;
        }
        var $form = $('.form-members');
        $form.attr('target', '_blank').attr('action', url).submit();
        $form.removeAttr('target').attr('action', '');
    }
</script>
@endpush
