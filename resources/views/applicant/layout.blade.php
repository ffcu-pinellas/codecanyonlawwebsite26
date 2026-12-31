<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name', 'Your CPA Expert') . ' | Candidate Portal')</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        :root {
            --cp-bg: #f3f5f9;
            --cp-card: #ffffff;
            --cp-text: #0f172a;
            --cp-muted: #64748b;
            --cp-border: #e2e8f0;
            --cp-primary: #4f46e5;
            --cp-primary-hover: #4338ca;
            --cp-accent: #eab308;
            --cp-danger: #dc2626;
            --cp-success: #16a34a;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: var(--cp-bg);
            color: var(--cp-text);
            line-height: 1.55;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .cp-main {
            flex: 1;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 36px 16px 48px;
        }
        .cp-card {
            width: 100%;
            max-width: 680px;
            background: var(--cp-card);
            border: 1px solid var(--cp-border);
            border-radius: 16px;
            padding: 36px 32px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.06);
        }
        .cp-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 24px;
            text-decoration: none;
            color: var(--cp-text);
        }
        .cp-brand-mark {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: var(--cp-primary);
            color: #fff;
            font-weight: 800;
            font-size: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .cp-brand-name {
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1.4px;
            text-transform: uppercase;
            color: #334155;
        }
        .cp-kicker {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            color: var(--cp-primary);
            margin-bottom: 8px;
        }
        .cp-title {
            margin: 0 0 8px;
            font-size: 28px;
            font-weight: 800;
            line-height: 1.2;
            letter-spacing: -0.02em;
            color: var(--cp-text);
        }
        .cp-subtitle {
            margin: 0 0 24px;
            font-size: 15px;
            color: var(--cp-muted);
        }
        .cp-panel {
            background: #f8fafc;
            border: 1px solid var(--cp-border);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 24px;
        }
        .cp-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            border: none;
            border-radius: 10px;
            padding: 14px 24px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.15s ease;
        }
        .cp-btn-primary {
            background: var(--cp-primary);
            color: #fff;
        }
        .cp-btn-primary:hover {
            background: var(--cp-primary-hover);
            color: #fff;
        }
        .cp-btn-outline {
            background: #fff;
            color: var(--cp-text);
            border: 1px solid var(--cp-border);
        }
        .cp-footer {
            text-align: center;
            padding: 18px 16px 28px;
            font-size: 12px;
            color: #94a3b8;
        }
        .cp-privacy {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 14px;
            font-size: 12.5px;
            color: var(--cp-muted);
        }
        @media (max-width: 600px) {
            .cp-main { padding: 18px 12px 32px; }
            .cp-card { padding: 24px 18px; border-radius: 14px; }
            .cp-title { font-size: 22px; }
        }
    </style>
    @yield('styles')
</head>
<body>
    <main class="cp-main">
        <section class="cp-card">
            <div class="cp-brand">
                <span class="cp-brand-mark">{{ strtoupper(substr(config('app.name', 'Y'), 0, 1)) }}</span>
                <span class="cp-brand-name">{{ config('app.name', 'Your CPA Expert') }}</span>
            </div>
            @yield('content')
        </section>
    </main>
    <footer class="cp-footer">
        {{ config('app.name', 'Your CPA Expert') }} &middot; {{ __('Secure Candidate Portal & Assessment') }}
    </footer>
    @yield('scripts')
</body>
</html>
