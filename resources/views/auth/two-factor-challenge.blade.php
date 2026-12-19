@php
    $brandLogo = $logoFavicon->logo ?? null;
    $brandName = config('app.name', 'Your CPA Expert');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1c222b">
    <title>{{ __('Two-Factor Verification') }} | {{ $brandName }}</title>

    @if(!empty($logoFavicon) && !empty($logoFavicon->favicon))
        <link rel="icon" href="{{ $logoFavicon->favicon }}" type="image/png">
    @endif

    <script>
        (function () {
            try {
                if (localStorage.getItem('portal_theme') === 'light') {
                    document.documentElement.classList.add('light-mode');
                }
            } catch (e) {}
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('backend/assets/dist/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/assets/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/staff/css/staff-auth.css') }}">
</head>
<body class="staff-auth">

<div class="staff-auth-shell">
    <header class="staff-auth-header">
        <a href="{{ route('login') }}" class="staff-auth-brand" title="{{ $brandName }}">
            @if($brandLogo)
                <img src="{{ asset($brandLogo) }}" alt="{{ $brandName }}">
            @else
                <span class="staff-auth-brand__mark"><i class="fas fa-balance-scale"></i></span>
                <span class="staff-auth-brand__name">{{ $brandName }}</span>
            @endif
        </a>

        <button type="button" class="staff-auth-theme" id="authThemeToggle" onclick="toggleStaffAuthTheme()">
            <i class="fas fa-sun" id="authThemeIcon"></i>
            <span id="authThemeText">Light</span>
        </button>
    </header>

    <main class="staff-auth-main">
        <div class="staff-auth-card">
            <div class="staff-auth-heading">
                <h1 class="staff-auth-title">{{ __('Two-Factor Verification') }}</h1>
                <p class="staff-auth-subtitle">{{ __('Confirm your identity with the authentication code from your authenticator application.') }}</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle mr-1"></i>{{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('two-factor.login') }}">
                @csrf

                <div class="form-group" id="authCodeGroup">
                    <label for="code">{{ __('Authentication Code') }}</label>
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="fas fa-key"></i></span>
                        </div>
                        <input id="code" type="text" name="code" class="form-control" inputmode="numeric"
                               autocomplete="one-time-code" autofocus>
                    </div>
                </div>

                <div class="form-group" id="recoveryCodeGroup" style="display: none;">
                    <label for="recovery_code">{{ __('Recovery Code') }}</label>
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="fas fa-life-ring"></i></span>
                        </div>
                        <input id="recovery_code" type="text" name="recovery_code" class="form-control"
                               autocomplete="one-time-code">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block staff-auth-submit">
                    {{ __('Verify') }}
                </button>
            </form>

            <div class="staff-auth-footer-links">
                <button type="button" class="staff-auth-link-button" id="toggleRecovery" data-view="code">
                    {{ __('Use a recovery code') }}
                </button>
                <a href="{{ route('login') }}">{{ __('Return to sign in') }}</a>
            </div>
        </div>

        <p class="staff-auth-note">{{ __('If you no longer have access to your authenticator or recovery codes, contact your administrator.') }}</p>
    </main>

    <footer class="staff-auth-page-footer">
        &copy; {{ date('Y') }} {{ $brandName }}
    </footer>
</div>

<script src="{{ asset('frontend/staff/js/staff-auth.js') }}"></script>
<script>
    (function () {
        var codeGroup = document.getElementById('authCodeGroup');
        var recoveryGroup = document.getElementById('recoveryCodeGroup');
        var toggle = document.getElementById('toggleRecovery');
        if (!codeGroup || !recoveryGroup || !toggle) return;

        toggle.addEventListener('click', function () {
            var usingRecovery = toggle.getAttribute('data-view') === 'recovery';
            codeGroup.style.display = usingRecovery ? 'block' : 'none';
            recoveryGroup.style.display = usingRecovery ? 'none' : 'block';
            toggle.setAttribute('data-view', usingRecovery ? 'code' : 'recovery');
            toggle.textContent = usingRecovery ? '{{ __('Use a recovery code') }}' : '{{ __('Use an authentication code') }}';

            var focusField = usingRecovery ? document.getElementById('code') : document.getElementById('recovery_code');
            if (focusField) focusField.focus();
        });
    })();
</script>
</body>
</html>
