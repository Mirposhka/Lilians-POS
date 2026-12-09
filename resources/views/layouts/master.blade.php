<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>{{ $setting->company_name }} | @yield('title')</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    @if (($setting->logo_path ?? '/img/logo.png') === '/img/logo.png')
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    @else
        <link rel="icon" href="{{ url($setting->logo_path) }}" type="image/png">
    @endif
    <link rel="apple-touch-icon" href="{{ url($setting->logo_path) }}">

    <link rel="stylesheet" href="{{ asset('/AdminLTE-2/bower_components/bootstrap/dist/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('/AdminLTE-2/bower_components/font-awesome/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('/AdminLTE-2/dist/css/AdminLTE.min.css') }}">
    <link rel="stylesheet" href="{{ asset('/AdminLTE-2/dist/css/skins/_all-skins.min.css') }}">
    <link rel="stylesheet" href="{{ asset('/AdminLTE-2/bower_components/datatables.net-bs/css/dataTables.bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('/css/pos-theme.css') }}">

    @stack('css')
</head>
<body class="hold-transition skin-green sidebar-mini">
    <div class="wrapper">
        @includeIf('layouts.header')
        @includeIf('layouts.sidebar')

        <div class="content-wrapper">
            <section class="content-header">
                <h1>@yield('title')</h1>
                <ol class="breadcrumb">
                    @section('breadcrumb')
                        <li><a href="{{ route('dashboard') }}"><i class="fa fa-dashboard"></i> Home</a></li>
                    @show
                </ol>
            </section>

            <section class="content">
                <div id="pos-alert-container" class="pos-alert-container" aria-live="polite">
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible">
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                            <i class="fa fa-check-circle"></i> {{ session('success') }}
                        </div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible">
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                            <i class="fa fa-exclamation-circle"></i> {{ session('error') }}
                        </div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible">
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                            <i class="fa fa-exclamation-circle"></i> {{ $errors->first() }}
                        </div>
                    @endif
                </div>

                @yield('content')
            </section>
        </div>
    </div>

    <script src="{{ asset('AdminLTE-2/bower_components/jquery/dist/jquery.min.js') }}"></script>
    <script src="{{ asset('AdminLTE-2/bower_components/bootstrap/dist/js/bootstrap.min.js') }}"></script>
    <script src="{{ asset('AdminLTE-2/bower_components/moment/min/moment.min.js') }}"></script>
    <script src="{{ asset('AdminLTE-2/bower_components/datatables.net/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('AdminLTE-2/bower_components/datatables.net-bs/js/dataTables.bootstrap.min.js') }}"></script>
    <script src="{{ asset('AdminLTE-2/dist/js/adminlte.min.js') }}"></script>
    <script src="{{ asset('js/validator.min.js') }}"></script>
    <script src="{{ asset('js/pos-crud.js') }}"></script>

    <script>
        function previewImage(selector, file, width = 200) {
            if (! file) return;
            $(selector).empty().append($('<img>', {
                src: window.URL.createObjectURL(file),
                width: width,
                alt: 'Image preview'
            }));
        }

        $(function () {
            var isRegister = /^\/(pos|purchase-details)(\/|$)/.test(window.location.pathname);
            if (! isRegister && window.localStorage && localStorage.getItem('pos_sidebar_collapsed') === '1') {
                $('body').addClass('sidebar-collapse');
            }

            $(document).on('collapsed.pushMenu expanded.pushMenu', function () {
                if (! isRegister && window.localStorage) {
                    localStorage.setItem('pos_sidebar_collapsed', $('body').hasClass('sidebar-collapse') ? '1' : '0');
                }
                setTimeout(function () {
                    if ($.fn.dataTable) {
                        $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust().responsive.recalc();
                    }
                    window.dispatchEvent(new Event('resize'));
                }, 320);
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
