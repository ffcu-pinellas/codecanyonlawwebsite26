@php
    $__siteLogo = null;
    $__siteName = config('app.name', 'Your CPA Expert');
    try {
        $__logoRow = \App\Models\LogoSettings::first();
        if ($__logoRow && !empty($__logoRow->logo)) {
            $__siteLogo = str_starts_with($__logoRow->logo, 'http') ? $__logoRow->logo : asset($__logoRow->logo);
        }
        $__gen = \App\Models\GeneralSettings::first();
        if ($__gen && !empty($__gen->site_name)) {
            $__siteName = $__gen->site_name;
        }
    } catch (\Throwable $e) {}
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $__siteName . ' | Candidate Portal')</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        :root {
            --cp-bg: #0b0e14;
            --cp-surface: #11151e;
            --cp-card: #161a23;
            --cp-text: #f1f5f9;
            --cp-muted: #94a3b8;
            --cp-border: #28303f;
            --cp-gold: #fecc56;
            --cp-gold-dark: #f0a500;
            --cp-danger: #ef4444;
            --cp-success: #22c55e;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: radial-gradient(circle at top, #171e2e 0%, var(--cp-bg) 55%);
            color: var(--cp-text);
            line-height: 1.55;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .cp-topbar {
            background: var(--cp-surface);
            border-bottom: 1px solid var(--cp-border);
            padding: 14px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .cp-brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--cp-text);
        }
        .cp-brand img {
            max-height: 36px;
            width: auto;
            display: block;
        }
        .cp-brand-mark {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            background: linear-gradient(135deg, var(--cp-gold), var(--cp-gold-dark));
            color: #0b0e14;
            font-weight: 900;
            font-size: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .cp-brand-name {
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: var(--cp-text);
        }
        .cp-secure-badge {
            font-size: 11.5px;
            color: #4ade80;
            background: rgba(34, 197, 94, 0.12);
            border: 1px solid rgba(34, 197, 94, 0.3);
            padding: 5px 12px;
            border-radius: 999px;
            font-weight: 600;
        }
        .cp-main {
            flex: 1;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 40px 16px 56px;
        }
        .cp-card {
            width: 100%;
            max-width: 680px;
            background: var(--cp-card);
            border: 1px solid var(--cp-border);
            border-top: 3px solid var(--cp-gold);
            border-radius: 14px;
            padding: 36px 32px;
            box-shadow: 0 18px 50px rgba(0, 0, 0, 0.45);
        }
        .cp-kicker {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.4px;
            text-transform: uppercase;
            color: var(--cp-gold);
            margin-bottom: 8px;
        }
        .cp-title {
            margin: 0 0 8px;
            font-size: 26px;
            font-weight: 800;
            line-height: 1.25;
            color: #ffffff;
        }
        .cp-subtitle {
            margin: 0 0 24px;
            font-size: 14.5px;
            color: var(--cp-muted);
        }
        .cp-panel {
            background: var(--cp-surface);
            border: 1px solid var(--cp-border);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .cp-label {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            color: #cbd5e1;
            margin-bottom: 6px;
        }
        .cp-input {
            width: 100%;
            background: var(--cp-bg);
            border: 1px solid var(--cp-border);
            border-radius: 8px;
            color: #ffffff;
            padding: 12px 14px;
            font-size: 14px;
        }
        .cp-input:focus {
            outline: none;
            border-color: var(--cp-gold);
            box-shadow: 0 0 0 3px rgba(254, 204, 86, 0.18);
        }
        .cp-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            border: none;
            border-radius: 8px;
            padding: 13px 22px;
            font-size: 14.5px;
            font-weight: 800;
            cursor: pointer;
            text-decoration: none;
            transition: opacity 0.15s ease;
        }
        .cp-btn-primary {
            background: linear-gradient(135deg, var(--cp-gold), var(--cp-gold-dark));
            color: #0b0e14;
        }
        .cp-btn-primary:hover {
            opacity: 0.92;
            color: #0b0e14;
        }
        .cp-alert-error {
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #fca5a5;
            padding: 11px 14px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 16px;
        }
        .cp-footer {
            text-align: center;
            padding: 18px 16px 26px;
            font-size: 12px;
            color: #64748b;
            border-top: 1px solid var(--cp-border);
            background: var(--cp-surface);
        }
        .cp-privacy {
            display: flex;
            align-items: center;
            gap: 7px;
            margin-top: 16px;
            font-size: 12px;
            color: var(--cp-muted);
        }
        @media (max-width: 600px) {
            .cp-topbar { padding: 12px 14px; }
            .cp-main { padding: 20px 12px 36px; }
            .cp-card { padding: 24px 18px; }
            .cp-title { font-size: 22px; }
        }
    </style>
    @yield('styles')
</head>
<body>
    <header class="cp-topbar">
        <div class="cp-brand">
            @if($__siteLogo)
                <img src="{{ $__siteLogo }}" alt="{{ $__siteName }}">
            @else
                <span class="cp-brand-mark">{{ strtoupper(substr($__siteName, 0, 1)) }}</span>
                <span class="cp-brand-name">{{ $__siteName }}</span>
            @endif
        </div>
        <span class="cp-secure-badge"><i class="fas fa-lock mr-1"></i> {{ __('Candidate Portal') }}</span>
    </header>

    <main class="cp-main">
        <section class="cp-card">
            @yield('content')
        </section>
    </main>

    <footer class="cp-footer">
        &copy; {{ date('Y') }} {{ $__siteName }} &middot; {{ __('Private Candidate Portal & Assessment') }}
    </footer>
    @yield('scripts')
</body>
</html>
