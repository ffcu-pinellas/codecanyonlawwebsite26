@php
    $portalType = $portalType ?? (Auth::user()?->hasRole('staff') && !Auth::user()?->hasRole('client')
        ? 'staff'
        : (Auth::user()?->hasRole('admin') || Auth::user()?->id === 1 ? 'admin' : 'client'));

    $isStaffPortal = $portalType === 'staff';
    $isAdminPortal = $portalType === 'admin';
    $portalLabel = $isStaffPortal ? __('Staff Workspace') : ($isAdminPortal ? __('Administrator Access') : __('Client Portal'));
    $portalTitle = $isStaffPortal ? __('Staff Workspace Verification') : ($isAdminPortal ? __('Administrator Verification') : __('Client Verification'));

    $returnRoute = $isStaffPortal ? route('staff.login') : ($isAdminPortal ? route('admin.login') : route('login'));
    $returnText = $isStaffPortal ? __('Return to Staff Login') : ($isAdminPortal ? __('Return to Admin Login') : __('Return to Client Login'));

    $portalManifest = $isStaffPortal ? 'staff-manifest.json' : ($isAdminPortal ? 'admin-manifest.json' : 'client-manifest.json');
    $portalAppTitle = $isStaffPortal ? 'Staff Workspace' : ($isAdminPortal ? 'Admin Portal' : 'Client Portal');

    $initMethod = $defaultMethod ?? 'email';
    $brandLogo = $logoFavicon?->logo ?? null;
    $brandName = config('app.name', 'Your CPA Expert');
    $hasPasskeys = !empty($user->passkey_credentials) && (is_array($user->passkey_credentials) ? count($user->passkey_credentials) > 0 : !empty(json_decode($user->passkey_credentials, true)));
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1c222b">
    <title>{{ $title ?? $portalTitle }} | {{ $brandName }}</title>

    @if(!empty($logoFavicon) && !empty($logoFavicon->favicon))
        <link rel="icon" href="{{ $logoFavicon->favicon }}" type="image/png">
    @else
        <link rel="icon" href="{{ asset('assets/images/favicon.ico') }}" type="image/x-icon">
    @endif

    <link rel="manifest" href="{{ asset($portalManifest) }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ $portalAppTitle }}">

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
        <a href="{{ $returnRoute }}" class="staff-auth-brand" title="{{ $brandName }}">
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
        <div class="staff-auth-card staff-auth-card--wide">
            <div class="staff-auth-heading staff-auth-heading--center">
                <h1 class="staff-auth-title">{{ $portalTitle }}</h1>
                <p class="staff-auth-subtitle">
                    {{ __('Welcome back,') }} <strong>{{ Auth::user()->name }}</strong>
                    @if($isStaffPortal)
                        <span> &middot; {{ __('Staff Associate') }}</span>
                    @elseif($isAdminPortal)
                        <span> &middot; {{ __('System Administrator') }}</span>
                    @endif
                </p>
            </div>

            @if(session('error'))
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle mr-1"></i>{{ session('error') }}
                </div>
            @endif
            @if(session('success'))
                <div class="alert alert-success" role="alert">
                    <i class="fas fa-check-circle mr-1"></i>{{ session('success') }}
                </div>
            @endif

            <div class="staff-auth-tabs" role="tablist">
                <button type="button" class="tab-switch-btn {{ $initMethod === 'email' ? 'active' : '' }}" id="tabEmailBtn" onclick="switchTab('email')">
                    <i class="fas fa-envelope"></i> {{ __('Email Code') }}
                </button>
                <button type="button" class="tab-switch-btn {{ $initMethod === 'pin' ? 'active' : '' }}" id="tabPinBtn" onclick="switchTab('pin')">
                    <i class="fas fa-key"></i> {{ __('Security PIN') }}
                </button>
            </div>

            <div id="biometricPasskeyContainer">
                <button type="button" class="btn btn-outline-secondary staff-auth-passkey" id="btnBiometricAuth" onclick="triggerBiometricPasskey()">
                    <i class="fas fa-fingerprint"></i>
                    <span>{{ __('Sign in with Touch ID / Face ID') }}</span>
                </button>

                <div id="gateBiometricSetupRow" @if($hasPasskeys) style="display: none;" @endif>
                    <p class="staff-auth-hint mb-0">
                        <a href="javascript:void(0)" onclick="setupBiometricsDirectlyFromGate()">
                            {{ __('Register biometrics on this device') }}
                        </a>
                    </p>
                </div>
                <p class="staff-auth-hint">{{ __('Or enter your Security PIN or Email Code below.') }}</p>
            </div>

            <form id="verifyOtpForm" action="{{ route('client.security.verify-otp.check') }}" method="POST">
                @csrf
                <input type="hidden" name="auth_method" id="authMethodInput" value="{{ $initMethod === 'pin' ? 'pin' : 'email_code' }}">
                <input type="hidden" name="otp" id="rawOtpValue" value="">
                <input type="hidden" name="pin" id="rawPinValue" value="">

                <div class="staff-auth-digit-label-row">
                    <span id="inputSectionLabel">{{ $initMethod === 'pin' ? __('Enter 4-Digit Security PIN') : __('Enter 6-Digit Email Code') }}</span>
                    <button type="button" id="toggleShowDigitsBtn" onclick="toggleDigitVisibility()">
                        <i class="fas fa-eye" id="toggleIcon"></i>
                        <span id="toggleText">{{ __('Show digits') }}</span>
                    </button>
                </div>

                <div class="digits-container" id="digitsBoxesContainer"></div>

                <div class="numpad-grid">
                    <button type="button" class="num-key" onclick="pressKey('1')">1</button>
                    <button type="button" class="num-key" onclick="pressKey('2')">2</button>
                    <button type="button" class="num-key" onclick="pressKey('3')">3</button>
                    <button type="button" class="num-key" onclick="pressKey('4')">4</button>
                    <button type="button" class="num-key" onclick="pressKey('5')">5</button>
                    <button type="button" class="num-key" onclick="pressKey('6')">6</button>
                    <button type="button" class="num-key" onclick="pressKey('7')">7</button>
                    <button type="button" class="num-key" onclick="pressKey('8')">8</button>
                    <button type="button" class="num-key" onclick="pressKey('9')">9</button>
                    <button type="button" class="num-key utility" onclick="clearAllDigits()" title="{{ __('Clear digits') }}" aria-label="{{ __('Clear digits') }}">
                        <i class="fas fa-undo"></i>
                    </button>
                    <button type="button" class="num-key" onclick="pressKey('0')">0</button>
                    <button type="button" class="num-key utility" onclick="backspaceDigit()" title="{{ __('Backspace') }}" aria-label="{{ __('Backspace') }}">
                        <i class="fas fa-backspace"></i>
                    </button>
                </div>

                <button type="submit" class="btn-verify-submit" id="submitBtn">
                    {{ $initMethod === 'pin' ? __('Verify PIN & Proceed') : __('Verify Code & Proceed') }}
                </button>
            </form>

            <div class="resend-link-row" id="resendRow" @if($initMethod === 'pin') style="display: none;" @endif>
                <button type="button" class="resend-btn" id="resendCodeBtn" onclick="resendVerificationCode(false)">
                    <i class="fas fa-redo-alt" id="resendSpinIcon"></i>
                    <span>{{ __('Resend verification code') }}</span>
                </button>
            </div>

            <div class="staff-auth-return">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <input type="hidden" name="redirect_to" value="{{ $returnRoute }}">
                    <button type="submit" class="return-login-link">
                        <i class="fas fa-arrow-left"></i>{{ $returnText }}
                    </button>
                </form>
            </div>
        </div>

        <p class="staff-auth-note">{{ __('Verification helps protect confidential staff, client, and firm records.') }}</p>
    </main>

    <footer class="staff-auth-page-footer">
        &copy; {{ date('Y') }} {{ $brandName }}
    </footer>
</div>

<div id="toastNotification" class="staff-auth-toast" role="status" aria-live="polite">
    <i class="fas fa-check-circle"></i>
    <span id="toastMessage">{{ __('Verification code sent.') }}</span>
</div>

<input type="text" id="hiddenKeyboardCatcher" class="staff-auth-keyboard-catcher" autocomplete="off" aria-hidden="true">

@include('frontend.theme1.client.partials.2fa-gate-script')
<script src="{{ asset('frontend/staff/js/staff-auth.js') }}"></script>
</body>
</html>
