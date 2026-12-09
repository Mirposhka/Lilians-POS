@extends('layouts.auth')

@section('login')
<div class="auth-page">
    <header class="auth-topbar">
        <a href="{{ url('/') }}" class="auth-store-mark">
            <img src="{{ url($setting->logo_path) }}" alt="">
            <span>{{ $setting->company_name }}</span>
        </a>
        <div class="auth-clock" id="terminal-clock" aria-label="Current date and time"></div>
    </header>

    <main class="auth-main">
        <div class="auth-card">
            <h1 class="auth-heading">Sign in</h1>
            <p class="auth-subtext">Use your staff account to open the register.</p>

            @if ($errors->any())
                <div class="auth-alert" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login') }}" method="post" id="login-form">
                @csrf

                <div class="auth-field">
                    <div class="auth-label-row">
                        <label for="email" class="auth-label">Email</label>
                    </div>
                    <input id="email"
                           type="email"
                           name="email"
                           class="auth-input @error('email') is-invalid @enderror"
                           value="{{ old('email') }}"
                           autocomplete="username"
                           required
                           autofocus>
                    @error('email')
                        <span class="auth-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="auth-field">
                    <div class="auth-label-row">
                        <label for="password" class="auth-label">Password</label>
                        <button type="button" id="toggle-password" class="auth-toggle-pw" aria-pressed="false">Show</button>
                    </div>
                    <input id="password"
                           type="password"
                           name="password"
                           class="auth-input @error('password') is-invalid @enderror"
                           autocomplete="current-password"
                           required>
                    @error('password')
                        <span class="auth-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <label class="auth-remember">
                    <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                    <span>Keep me signed in</span>
                </label>

                <button type="submit" id="login-submit" class="auth-submit">Sign in</button>
            </form>
        </div>
    </main>

    <footer class="auth-footer">
        <span>
            {{ $setting->company_name }}@if (! empty($setting->address)) &middot; {{ $setting->address }}@endif
        </span>
        @if (! empty($setting->phone))
            <span>{{ $setting->phone }}</span>
        @endif
    </footer>
</div>
@endsection
