@extends('layouts.master')

@section('title')
    Edit Profile
@endsection

@section('breadcrumb')
    @parent
    <li class="active">My Profile</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <form action="{{ route('users.update_profile') }}" method="post" class="form-profile form-horizontal" data-toggle="validator" enctype="multipart/form-data">
                @csrf
                <div class="box-body">
                    <div class="form-group row">
                        <label for="name" class="col-sm-3 col-md-2 control-label">Name</label>
                        <div class="col-sm-9 col-md-6">
                            <input type="text" name="name" class="form-control" id="name" required autofocus value="{{ $profile->name }}">
                            <span class="help-block with-errors"></span>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="photo" class="col-sm-3 col-md-2 control-label">Profile Photo</label>
                        <div class="col-sm-7 col-md-4">
                            <input type="file" name="photo" class="form-control" id="photo" accept="image/*"
                                   onchange="previewImage('.preview-photo', this.files[0])">
                            <span class="help-block with-errors"></span>
                            <br>
                            <div class="preview-photo">
                                <img src="{{ url($profile->photo ?: '/img/user.png') }}" width="160" alt="Current profile photo">
                            </div>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="old_password" class="col-sm-3 col-md-2 control-label">Current Password</label>
                        <div class="col-sm-9 col-md-6">
                            <input type="password" name="old_password" id="old_password" class="form-control" minlength="6">
                            <span class="help-block with-errors"></span>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="password" class="col-sm-3 col-md-2 control-label">New Password</label>
                        <div class="col-sm-9 col-md-6">
                            <input type="password" name="password" id="password" class="form-control" minlength="6">
                            <span class="help-block with-errors"></span>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="password_confirmation" class="col-sm-3 col-md-2 control-label">Confirm Password</label>
                        <div class="col-sm-9 col-md-6">
                            <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" data-match="#password">
                            <span class="help-block with-errors"></span>
                        </div>
                    </div>
                </div>
                <div class="box-footer text-right">
                    <button type="submit" class="btn btn-sm btn-flat btn-success btn-save-profile">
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
        $('#old_password').on('keyup change', function () {
            var required = $(this).val() !== '';
            $('#password, #password_confirmation').attr('required', required);
        });

        $('.form-profile').validator().on('submit', function (e) {
            if (! e.isDefaultPrevented()) {
                e.preventDefault();
                var $btn = $('.btn-save-profile');
                PosUI.setLoading($btn, true);

                $.ajax({
                    url: $('.form-profile').attr('action'),
                    type: $('.form-profile').attr('method'),
                    data: new FormData($('.form-profile')[0]),
                    processData: false,
                    contentType: false
                })
                    .done(function (response) {
                        $('[name=name]').val(response.name);
                        var photoUrl = '{{ rtrim(url('/'), '/') }}' + response.photo;
                        $('.preview-photo').html($('<img>', { src: photoUrl, width: 160, alt: 'Profile photo' }));
                        $('.img-profile').attr('src', photoUrl);
                        $('#old_password, #password, #password_confirmation').val('');
                        PosUI.notify('Profile updated successfully.');
                    })
                    .fail(function (xhr) {
                        PosUI.notify(PosUI.extractError(xhr, 'Unable to update profile.'), 'danger');
                    })
                    .always(function () {
                        PosUI.setLoading($btn, false);
                    });
            }
        });
    });
</script>
@endpush
