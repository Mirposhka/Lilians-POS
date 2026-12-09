<div class="modal fade" id="modal-form" tabindex="-1" role="dialog" aria-labelledby="modal-form-title">
    <div class="modal-dialog modal-lg" role="document">
        <form action="{{ route('reports.index') }}" method="get" data-toggle="validator" class="form-horizontal">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="modal-form-title">Reporting Period</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group row">
                        <label for="start_date" class="col-lg-3 control-label">Start Date</label>
                        <div class="col-lg-7">
                            <input type="text" name="start_date" id="start_date" class="form-control datepicker" required autofocus
                                   value="{{ request('start_date', $startDate) }}">
                            <span class="help-block with-errors"></span>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="end_date" class="col-lg-3 control-label">End Date</label>
                        <div class="col-lg-7">
                            <input type="text" name="end_date" id="end_date" class="form-control datepicker" required
                                   value="{{ request('end_date', $endDate) }}">
                            <span class="help-block with-errors"></span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-sm btn-flat btn-success"><i class="fa fa-check"></i> Apply</button>
                    <button type="button" class="btn btn-sm btn-flat btn-default" data-dismiss="modal">Cancel</button>
                </div>
            </div>
        </form>
    </div>
</div>
