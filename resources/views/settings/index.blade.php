@extends('layouts.master')

@section('title')
    Settings
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Settings</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <form action="{{ route('settings.update') }}" method="post" class="form-setting form-horizontal" data-toggle="validator" enctype="multipart/form-data">
                @csrf
                <div class="box-body">
                    <div class="form-group row">
                        <label for="company_name" class="col-sm-3 col-md-2 control-label">Company Name</label>
                        <div class="col-sm-9 col-md-6">
                            <input type="text" name="company_name" class="form-control" id="company_name" required autofocus>
                            <span class="help-block with-errors"></span>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="phone" class="col-sm-3 col-md-2 control-label">Phone</label>
                        <div class="col-sm-9 col-md-6">
                            <input type="text" name="phone" class="form-control" id="phone" required>
                            <span class="help-block with-errors"></span>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="address" class="col-sm-3 col-md-2 control-label">Address</label>
                        <div class="col-sm-9 col-md-6">
                            <textarea name="address" class="form-control" id="address" rows="3" required></textarea>
                            <span class="help-block with-errors"></span>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="logo_path" class="col-sm-3 col-md-2 control-label">Logo</label>
                        <div class="col-sm-7 col-md-4">
                            <input type="file" name="logo_path" class="form-control" id="logo_path" accept="image/*"
                                   onchange="previewImage('.preview-logo', this.files[0])">
                            <span class="help-block with-errors"></span>
                            <br>
                            <div class="preview-logo"></div>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="member_card_path" class="col-sm-3 col-md-2 control-label">Membership Card</label>
                        <div class="col-sm-7 col-md-4">
                            <input type="file" name="member_card_path" class="form-control" id="member_card_path" accept="image/*"
                                   onchange="previewImage('.preview-card', this.files[0], 260)">
                            <span class="help-block with-errors"></span>
                            <br>
                            <div class="preview-card"></div>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="discount" class="col-sm-3 col-md-2 control-label">Member Discount (%)</label>
                        <div class="col-sm-4 col-md-2">
                            <input type="number" min="0" max="100" name="discount" class="form-control" id="discount" required>
                            <span class="help-block with-errors"></span>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="receipt_type" class="col-sm-3 col-md-2 control-label">Receipt Format</label>
                        <div class="col-sm-5 col-md-3">
                            <select name="receipt_type" class="form-control" id="receipt_type" required>
                                <option value="1">Thermal Receipt</option>
                                <option value="2">PDF Invoice</option>
                            </select>
                            <span class="help-block with-errors"></span>
                        </div>
                    </div>
                </div>
                <div class="box-footer text-right">
                    <button type="submit" class="btn btn-sm btn-flat btn-success btn-save-settings">
                        <i class="fa fa-save"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(function () {
        loadSettings();

        $('.form-setting').validator().on('submit', function (e) {
            if (! e.isDefaultPrevented()) {
                e.preventDefault();
                var $btn = $('.btn-save-settings');
                PosUI.setLoading($btn, true);

                $.ajax({
                    url: $('.form-setting').attr('action'),
                    type: $('.form-setting').attr('method'),
                    data: new FormData($('.form-setting')[0]),
                    processData: false,
                    contentType: false
                })
                    .done(function () {
                        loadSettings();
                        PosUI.notify('Settings saved successfully.');
                    })
                    .fail(function (xhr) {
                        PosUI.notify(PosUI.extractError(xhr, 'Unable to save settings.'), 'danger');
                    })
                    .always(function () {
                        PosUI.setLoading($btn, false);
                    });
            }
        });
    });

    function loadSettings() {
        $.get('{{ route('settings.show') }}')
            .done(function (response) {
                $('[name=company_name]').val(response.company_name);
                $('[name=phone]').val(response.phone);
                $('[name=address]').val(response.address);
                $('[name=discount]').val(response.discount);
                $('[name=receipt_type]').val(response.receipt_type);
                $('title').text(response.company_name + ' | Settings');

                var baseUrl = '{{ rtrim(url('/'), '/') }}';
                var logoSrc = baseUrl + response.logo_path;
                $('.logo-mini img').attr('src', logoSrc).attr('alt', response.company_name);
                $('.logo-lg img').attr('src', logoSrc);
                $('.logo-lg b').text(response.company_name);

                $('.preview-logo').html($('<img>', { src: logoSrc, width: 120, alt: 'Company logo' }));
                $('.preview-card').html($('<img>', { src: baseUrl + response.member_card_path, width: 260, alt: 'Member card template' }));
                if (response.logo_path !== '/img/logo.png') {
                    $('[rel=icon]').attr('href', logoSrc);
                }
            })
            .fail(function (xhr) {
                PosUI.notify(PosUI.extractError(xhr, 'Unable to load settings.'), 'danger');
            });
    }
</script>
@endpush
