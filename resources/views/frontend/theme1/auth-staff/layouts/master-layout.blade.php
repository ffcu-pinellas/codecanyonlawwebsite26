<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark-mode">

@include('frontend.theme1.auth-staff.layouts.head')

<body id="body" class="staff-portal dark-mode">

@include('components.impersonation-bar')
@include('components.session-timeout-modal')

<div id="google_translate_element" class="d-none"></div>

@php
    $staffBellUnreadChat = 0;
    $staffBellPendingTasks = 0;
    $staffBellPendingDocs = 0;
    try {
        $staffUser = Auth::user();
        if ($staffUser) {
            $staffOfficer = $staffUser->staffDetail?->officer ?: (\App\Models\User::role('admin')->first() ?: \App\Models\User::first());
            if ($staffOfficer) {
                $staffBellUnreadChat = \App\Models\StaffMessage::where('staff_user_id', $staffUser->id)
                    ->where('sender_id', $staffOfficer->id)
                    ->where('read', false)
                    ->count();
            }
            $staffBellPendingTasks = \App\Models\StaffTask::where('staff_user_id', $staffUser->id)
                ->whereIn('status', ['pending', 'in_progress'])
                ->count();
            $staffBellPendingDocs = \App\Models\DocumentLog::where('staff_id', $staffUser->id)
                ->whereIn('action_required', ['approve', 'sign_upload'])
                ->whereNotIn('status', ['approved', 'signed', 'rejected'])
                ->count();
        }
    } catch (\Throwable $e) {}
    $staffBellTotal = $staffBellUnreadChat + $staffBellPendingTasks + $staffBellPendingDocs;
@endphp

<!-- Staff workspace header -->
<header class="staff-topbar">
    <div class="staff-topbar__inner">
        <div class="staff-topbar__left">
            <button type="button" class="staff-icon-btn d-lg-none" id="staffMobileToggleBtn" aria-label="{{ __('Open navigation') }}">
                <i class="fas fa-bars"></i>
            </button>

            <a href="{{ route('staff.dashboard') }}" class="staff-brand" title="{{ config('app.name', 'Your CPA Expert') }}">
                @if(!empty($logoFavicon) && !empty($logoFavicon->logo))
                    <img src="{{ asset($logoFavicon->logo) }}" alt="{{ config('app.name', 'Your CPA Expert') }}">
                @else
                    <span class="staff-brand__mark"><i class="fas fa-balance-scale"></i></span>
                    <span class="staff-brand__name">{{ config('app.name', 'Your CPA Expert') }}</span>
                @endif
            </a>

            <span class="staff-topbar__context">{{ __('Staff Workspace') }}</span>
        </div>

        <div class="staff-topbar__actions">

            <!-- Notifications -->
            <div class="dropdown">
                <button class="staff-icon-btn staff-bell-btn" type="button" id="staffNotificationBellDropdown"
                        data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                        aria-label="{{ __('Pending actions and notifications') }}">
                    <i class="fas fa-bell"></i>
                    @if($staffBellTotal > 0)
                        <span class="staff-bell-count">{{ $staffBellTotal > 9 ? '9+' : $staffBellTotal }}</span>
                    @endif
                </button>

                <div class="dropdown-menu dropdown-menu-right staff-notification-menu" id="staffNotificationMenu"
                     aria-labelledby="staffNotificationBellDropdown">
                    <div class="staff-notification-menu__header">
                        <strong>{{ __('Notifications') }}</strong>
                        <span class="staff-notification-menu__count">{{ $staffBellTotal }} {{ __('pending') }}</span>
                    </div>

                    <div class="staff-notification-list">
                        @if($staffBellUnreadChat > 0)
                            <a href="{{ route('staff.messages') }}" class="dropdown-item staff-notification-item">
                                <i class="fas fa-comments text-danger"></i>
                                <span class="staff-notification-copy">
                                    <strong>{{ $staffBellUnreadChat }} {{ __('unread team chat') }}</strong>
                                    <small>{{ __('A message is waiting from your supervisor or counsel.') }}</small>
                                </span>
                            </a>
                        @endif

                        @if($staffBellPendingTasks > 0)
                            <a href="{{ route('staff.tasks.index') }}" class="dropdown-item staff-notification-item">
                                <i class="fas fa-tasks text-warning"></i>
                                <span class="staff-notification-copy">
                                    <strong>{{ $staffBellPendingTasks }} {{ __('assigned task(s) pending') }}</strong>
                                    <small>{{ __('Items need your progression or review.') }}</small>
                                </span>
                            </a>
                        @endif

                        @if($staffBellPendingDocs > 0)
                            <a href="{{ route('staff.documents.index') }}" class="dropdown-item staff-notification-item">
                                <i class="fas fa-file-contract text-info"></i>
                                <span class="staff-notification-copy">
                                    <strong>{{ $staffBellPendingDocs }} {{ __('document(s) need action') }}</strong>
                                    <small>{{ __('Review, approve, or sign the uploaded documents.') }}</small>
                                </span>
                            </a>
                        @endif

                        @if($staffBellTotal === 0)
                            <div class="staff-notification-empty">
                                {{ __('No pending tasks, documents, or messages.') }}
                            </div>
                        @endif
                    </div>

                    <div class="staff-notification-menu__footer">
                        <a href="{{ route('staff.tasks.index') }}">{{ __('View operations workflow') }} &rarr;</a>
                    </div>
                </div>
            </div>

            <!-- Theme -->
            <button type="button" id="themeModeToggle" class="staff-icon-btn staff-theme-toggle"
                    onclick="toggleThemeMode()" title="{{ __('Toggle dark / light mode') }}">
                <i class="fas fa-sun" id="themeModeIcon"></i>
                <span id="themeModeText" class="staff-theme-toggle-text">Light</span>
            </button>

            <!-- Language -->
            <div class="dropdown">
                <button class="staff-icon-btn staff-lang-toggle" type="button" id="languageDropdown"
                        data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                        aria-label="{{ __('Language') }}">
                    <span id="currentLangFlag" class="d-none">🇺🇸</span>
                    <span id="currentLangShort">EN</span>
                </button>
                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="languageDropdown">
                    <a class="dropdown-item" href="javascript:void(0);" onclick="setPortalLanguage('en', 'English', '🇺🇸')">English</a>
                    <a class="dropdown-item" href="javascript:void(0);" onclick="setPortalLanguage('es', 'Español', '🇪🇸')">Español</a>
                    <a class="dropdown-item" href="javascript:void(0);" onclick="setPortalLanguage('fr', 'Français', '🇫🇷')">Français</a>
                    <a class="dropdown-item" href="javascript:void(0);" onclick="setPortalLanguage('de', 'Deutsch', '🇩🇪')">Deutsch</a>
                </div>
            </div>

            <!-- Profile -->
            <div class="dropdown">
            @php $__staffUser = Auth::user(); @endphp
                <button class="staff-user-menu-toggle" type="button" id="staffUserMenuDropdown"
                        data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                        aria-label="{{ __('Account menu') }}">
                    @if ($__staffUser && Laravel\Jetstream\Jetstream::managesProfilePhotos() && $__staffUser?->profile_photo_path)
                        <span class="staff-user-avatar">
                            <img src="{{ Storage::url($__staffUser->profile_photo_path) }}" alt="{{ $__staffUser->name }}">
                        </span>
                    @elseif ($__staffUser)
                        <span class="staff-user-avatar">{{ strtoupper(substr($__staffUser->name, 0, 1)) }}</span>
                    @else
                        <span class="staff-user-avatar">{{ strtoupper(substr(config('app.name', 'Portal'), 0, 1)) }}</span>
                    @endif
                    <span class="staff-user-meta">
                        <strong>{{ $__staffUser ? $__staffUser->name : __('Guest') }}</strong>
                        <small>{{ $__staffUser ? ($__staffUser->staffDetail?->staff_id ?: __('Staff')) : __('Guest') }}</small>
                    </span>
                </button>

                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="staffUserMenuDropdown">
                    @if ($__staffUser)
                    <div class="staff-user-menu__identity">
                        <strong>{{ $__staffUser->name }}</strong>
                        <small>{{ $__staffUser->email }}</small>
                    </div>
                    @if ($__staffUser->hasModule('dashboard'))
                    <a class="dropdown-item" href="{{ route('staff.dashboard') }}"><i class="fas fa-tachometer-alt"></i>{{ __('Staff Dashboard') }}</a>
                    @endif
                    @if ($__staffUser->hasModule('tasks'))
                    <a class="dropdown-item" href="{{ route('staff.tasks.index') }}"><i class="fas fa-tasks"></i>{{ __('Assigned Tasks') }}</a>
                    @endif
                    @if ($__staffUser->hasModule('financial_ledger'))
                    <a class="dropdown-item" href="{{ route('staff.financial-ledger') }}"><i class="fas fa-wallet"></i>{{ __('Financial Ledger') }}</a>
                    @endif
                    @if ($__staffUser->hasModule('payout_banking'))
                    <a class="dropdown-item" href="{{ route('staff.payment-method') }}"><i class="fas fa-university"></i>{{ __('Direct Deposit Setup') }}</a>
                    @endif
                    @if ($__staffUser->hasModule('messages'))
                    <a class="dropdown-item" href="{{ route('staff.messages') }}"><i class="fas fa-comments"></i>{{ __('Team Messages') }}</a>
                    @endif
                    @if ($__staffUser->hasModule('profile'))
                    <a class="dropdown-item" href="{{ route('staff.profile') }}"><i class="fas fa-user-cog"></i>{{ __('Profile & Settings') }}</a>
                    @endif
                    <div class="dropdown-divider"></div>
                    <form action="{{ route('logout') }}" method="POST" id="staffTopNavLogoutForm">
                        @csrf
                        <a class="dropdown-item text-danger" href="javascript:void(0)"
                           onclick="document.getElementById('staffTopNavLogoutForm').submit();">
                            <i class="fas fa-sign-out-alt"></i>{{ __('Sign Out') }}
                        </a>
                    </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</header>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<div class="staff-workspace">
    <aside class="staff-sidebar-col" id="staffSidebarCol">
        @include('frontend.theme1.auth-staff.menus.left-bar')
    </aside>

    <main class="staff-main">
        <div class="staff-content">

            <!-- Install prompt: intentionally quiet, dismissible, and optional. -->
            <div id="pwaInstallBanner" class="staff-pwa-banner d-none">
                <div class="staff-pwa-banner__copy">
                    <i class="fas fa-mobile-alt"></i>
                    <span>{{ __('Install the Staff Workspace app for quicker access on mobile and desktop.') }}</span>
                </div>
                <div class="staff-pwa-banner__actions">
                    <button type="button" id="pwaInstallBtn" class="btn btn-sm btn-primary">{{ __('Install') }}</button>
                    <button type="button" id="pwaDismissBtn" class="staff-pwa-banner__close" onclick="dismissPwaBanner(event)" aria-label="{{ __('Dismiss') }}">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>

            <!-- Staff PWA install instructions -->
            <div class="modal fade" id="staffPwaGuideModal" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 440px;">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">{{ __('Install Staff Workspace') }}</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div id="staffPwaIosGuide" class="d-none">
                                <p class="mb-2"><strong>{{ __('iPhone & iPad') }}</strong></p>
                                <ol class="pl-3 mb-0">
                                    <li class="mb-2">{{ __('Tap Share in the Safari toolbar.') }}</li>
                                    <li class="mb-2">{{ __('Scroll down and choose Add to Home Screen.') }}</li>
                                    <li>{{ __('Tap Add in the top-right corner.') }}</li>
                                </ol>
                            </div>
                            <div id="staffPwaGenericGuide">
                                <p class="mb-3">{{ __('Install the Staff Workspace app directly from this browser for standalone access on Android, Windows, or macOS.') }}</p>
                                <button type="button" class="btn btn-primary btn-block" onclick="triggerDirectStaffInstall()">
                                    <i class="fas fa-download mr-1"></i>{{ __('Install Application') }}
                                </button>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('Close') }}</button>
                            <button type="button" class="btn btn-primary" onclick="markStaffPwaAsInstalled()">
                                {{ __('I added it to my home screen') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                    <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="{{ __('Close') }}">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                    <i class="fas fa-exclamation-triangle mr-2"></i>{{ session('error') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="{{ __('Close') }}">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            @yield('content')
        </div>

        <footer class="staff-footer">
            <div class="staff-footer__inner">
                <span>&copy; {{ date('Y') }} <strong>{{ config('app.name', 'Your CPA Expert') }}</strong>. {{ __('Staff & Practitioner Portal.') }}</span>
                <span class="staff-footer__secure"><i class="fas fa-lock"></i>{{ __('Secure session') }}</span>
            </div>
        </footer>
    </main>
</div>

@yield('modal')

@include('frontend.theme1.auth-client.layouts.script')
@include('backend.layouts.toster-script')
@include('frontend.theme1.auth-staff.layouts.scripts')
@include('components.webrtc-call-modal')

@stack('scripts')
</body>
</html>
