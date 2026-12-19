<head>
    <title>@yield('title')</title>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="author" content="{{ config('app.name') }}">
    <meta name="theme-color" content="#1c222b">

    <link href="{{ $logoFavicon?$logoFavicon->favicon:'' }}" rel="shortcut icon" type="image/png">
    <link rel="manifest" href="{{ asset('staff-manifest.json') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Staff Workspace">

    <!-- Theme is read before the page paints so the saved preference does not flash. -->
    <script>
        (function () {
            try {
                if (localStorage.getItem('portal_theme') === 'light') {
                    document.documentElement.classList.add('light-mode');
                }
            } catch (e) {}
        })();
    </script>

    <!-- PWA install prompt and service worker (existing staff behaviour) -->
    <script>
        window.__appInstallPrompt = null;
        window.addEventListener('beforeinstallprompt', function (e) {
            e.preventDefault();
            window.__appInstallPrompt = e;
            window.dispatchEvent(new CustomEvent('appinstallready', { detail: e }));
        });
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {});
        }
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap">

    <link rel="stylesheet" href="{{ asset('frontend/theme1/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('/backend/assets/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/theme1/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/theme1/css/responsive.css') }}">
    <link rel="stylesheet" href="{{ asset('notification_assets/css/toastr.min.css') }}">

    @yield('page-css')

    <!-- Staff theme loads last so it can replace the old inline dark/light rules. -->
    <link rel="stylesheet" href="{{ asset('frontend/staff/css/staff-portal.css') }}">

    {!! $insertHeaderFooter?$insertHeaderFooter->header:'' !!}
</head>
