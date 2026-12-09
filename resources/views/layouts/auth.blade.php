<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>{{ $setting->company_name }} &mdash; Sign in</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if (($setting->logo_path ?? '/img/logo.png') === '/img/logo.png')
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    @else
        <link rel="icon" href="{{ url($setting->logo_path) }}" type="image/png">
    @endif
    <link rel="apple-touch-icon" href="{{ url($setting->logo_path) }}">
    <link rel="stylesheet" href="{{ asset('css/pos-auth.css') }}">
</head>
<body>
    @yield('login')

    <script>
        (function () {
            var toggle = document.getElementById('toggle-password');
            var pw = document.getElementById('password');
            if (toggle && pw) {
                toggle.addEventListener('click', function () {
                    var show = pw.type === 'password';
                    pw.type = show ? 'text' : 'password';
                    toggle.textContent = show ? 'Hide' : 'Show';
                    toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
                });
            }

            var form = document.getElementById('login-form');
            var submitBtn = document.getElementById('login-submit');
            if (form && submitBtn) {
                form.addEventListener('submit', function () {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Signing in...';
                });
            }

            var clock = document.getElementById('terminal-clock');
            if (clock) {
                function updateClock() {
                    var now = new Date();
                    clock.textContent = now.toLocaleDateString(undefined, {
                        weekday: 'short',
                        month: 'short',
                        day: 'numeric'
                    }) + ' · ' + now.toLocaleTimeString(undefined, {
                        hour: '2-digit',
                        minute: '2-digit'
                    });
                }
                updateClock();
                setInterval(updateClock, 15000);
            }
        })();
    </script>
</body>
</html>
