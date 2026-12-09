<div class="modal fade" id="modal-member" tabindex="-1" role="dialog" aria-labelledby="modal-member-title">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="modal-member-title">Select Member</h4>
            </div>
            <div class="modal-body table-responsive">
                <table class="table table-striped table-bordered table-member table-hover">
                    <thead>
                        <tr>
                            <th width="5%">#</th>
                            <th>Code</th>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Address</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($members as $key => $item)
                            <tr>
                                <td>{{ $key + 1 }}</td>
                                <td><span class="label label-success">{{ $item->code }}</span></td>
                                <td>{{ $item->name }}</td>
                                <td>{{ $item->phone }}</td>
                                <td>{{ $item->address }}</td>
                                <td>
                                    <button type="button" class="btn btn-primary btn-xs btn-flat"
                                            onclick="selectMember('{{ $item->id }}', '{{ $item->code }}')">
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
