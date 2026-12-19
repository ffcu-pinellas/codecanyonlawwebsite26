<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1c222b">
    <title>{{ $title ?? __('Staff Login') }} | {{ config('app.name', 'Your CPA Expert') }}</title>

    @if(!empty($logoFavicon) && !empty($logoFavicon->favicon))
        <link rel="icon" href="{{ $logoFavicon->favicon }}" type="image/png">
    @endif

    <link rel="manifest" href="{{ asset('staff-manifest.json') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Staff Workspace">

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
@php
    $brandLogo = $logoFavicon->logo ?? null;
    $brandName = config('app.name', 'Your CPA Expert');
@endphp

<div class="staff-auth-shell">
    <header class="staff-auth-header">
        <a href="{{ route('staff.login') }}" class="staff-auth-brand" title="{{ $brandName }}">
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
                <h1 class="staff-auth-title">{{ __('Staff Portal Sign In') }}</h1>
                <p class="staff-auth-subtitle">{{ __('Access your time tracker, wages ledger, tasks, and internal communications.') }}</p>
            </div>

            @if(request()->has('expired'))
                <div class="alert alert-warning text-center" role="alert">
                    <i class="fas fa-clock mr-1"></i>{{ __('Your session expired due to inactivity. Please sign in again.') }}
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            <form class="staff-auth-form" action="{{ route('staff.login') }}" method="post">
                @csrf

                <div class="form-group">
                    <label for="inputPseudo">{{ __('Email Address') }}</label>
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                        </div>
                        <input class="form-control" type="email" name="email" required id="inputPseudo"
                               placeholder="name@company.com" value="{{ old('email') }}" autocomplete="username" autofocus>
                    </div>
                    @if ($errors->has('email'))
                        <small class="text-danger d-block mt-1">{{ $errors->first('email') }}</small>
                    @endif
                </div>

                <div class="form-group">
                    <label for="inputPassword">{{ __('Password') }}</label>
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        </div>
                        <input class="form-control" type="password" name="password" required id="inputPassword"
                               placeholder="••••••••" autocomplete="current-password">
                    </div>
                    @if ($errors->has('password'))
                        <small class="text-danger d-block mt-1">{{ $errors->first('password') }}</small>
                    @endif
                </div>

                <div class="form-group d-flex align-items-center justify-content-between">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" name="remember" class="custom-control-input" id="customCheck1">
                        <label class="custom-control-label" for="customCheck1">{{ __('Keep me signed in') }}</label>
                    </div>
                </div>

                <button class="btn btn-primary btn-block staff-auth-submit" type="submit">
                    <i class="fas fa-sign-in-alt mr-1"></i>{{ __('Sign In') }}
                </button>
            </form>

            <div class="staff-auth-footer-links">
                <span>{{ __('Authorized staff access only.') }}</span>
                <a href="{{ route('home') }}"><i class="fas fa-arrow-left mr-1"></i>{{ __('Main website') }}</a>
            </div>
        </div>

        <p class="staff-auth-note">{{ __('This sign-in requires two-factor verification before the staff workspace opens.') }}</p>
    </main>

    <footer class="staff-auth-page-footer">
        &copy; {{ date('Y') }} {{ $brandName }}
    </footer>
</div>

<script src="{{ asset('frontend/staff/js/staff-auth.js') }}"></script>
</body>
</html>
