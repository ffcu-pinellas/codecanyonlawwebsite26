@php
    $currentStaff = Auth::user();
    $staffName = $currentStaff->name ?? __('Staff Associate');
    $staffId = $currentStaff?->staffDetail?->staff_id ?: 'STF-' . sprintf('%04d', $currentStaff?->id ?? 0);
    $isClocked = $currentStaff && \App\Models\StaffTimeLog::where('user_id', $currentStaff->id)->whereNull('clocked_out_at')->exists();
    $pendingTasksCount = $currentStaff
        ? \App\Models\StaffTask::where('staff_user_id', $currentStaff->id)->whereIn('status', ['pending', 'in_progress'])->count()
        : 0;
    $pendingStaffDocs = $currentStaff
        ? \App\Models\DocumentLog::where('staff_id', $currentStaff->id)
            ->whereIn('action_required', ['approve', 'sign_upload'])
            ->whereNotIn('status', ['approved', 'signed', 'rejected'])
            ->count()
        : 0;
    $unreadTriChat = 0;
    if ($currentStaff) {
        $unreadTriChat = \App\Models\StaffMessage::where('staff_user_id', $currentStaff->id)
            ->where('sender_id', '!=', $currentStaff->id)
            ->where('read', false)
            ->count();
    }
    $unreadGroupChat = 0;
    if ($currentStaff) {
        $unreadGroupChat = \DB::table('work_group_members as m')
            ->join('work_group_messages as wm', 'wm.work_group_id', '=', 'm.work_group_id')
            ->where('m.user_id', $currentStaff->id)
            ->where('wm.user_id', '!=', $currentStaff->id)
            ->whereRaw("wm.created_at > COALESCE(m.last_read_at, '1970-01-01')")
            ->count();
    }
    $unreadStaffChat = $unreadTriChat + $unreadGroupChat;
    $unreadWorkGroups = $unreadGroupChat;
    $position = strtolower($currentStaff?->staffDetail?->position ?? '');
    $isCustRep = str_contains($position, 'customer') || str_contains($position, 'rep') || str_contains($position, 'support') || str_contains($position, 'receptionist');
@endphp

<div class="staff-sidebar" id="ifwStaffSidebar">

    <div class="staff-sidebar-mobile">
        <span>{{ __('Staff Navigation') }}</span>
        <button type="button" id="mobileCloseSidebar" aria-label="{{ __('Close navigation') }}">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <div class="staff-sidebar-user">
        @if($currentStaff?->profile_photo_path)
            @php
                $uPhoto = $currentStaff->profile_photo_path;
                $uSrc = str_starts_with($uPhoto, 'assets/') || str_starts_with($uPhoto, 'http') || str_starts_with($uPhoto, '/assets')
                    ? asset($uPhoto)
                    : Storage::url($uPhoto);
            @endphp
            <span class="staff-sidebar-user__avatar">
                <img src="{{ $uSrc }}" alt="{{ $staffName }}">
            </span>
        @else
            <span class="staff-sidebar-user__avatar">{{ strtoupper(substr($staffName, 0, 1)) }}</span>
        @endif

        <div class="staff-sidebar-user__meta">
            <span class="staff-sidebar-user__name" title="{{ $staffName }}">{{ $staffName }}</span>
            <span class="staff-sidebar-user__id">ID: {{ $staffId }}</span>
            @if($isClocked)
                <span class="staff-status staff-status--on">{{ __('On shift') }}</span>
            @else
                <span class="staff-status">{{ __('Off duty') }}</span>
            @endif
        </div>
    </div>

    <nav class="staff-sidebar-nav" aria-label="{{ __('Staff navigation') }}">
        <ul>
            <li class="{{ request()->is('staff/dashboard*') ? 'active' : '' }}">
                <a href="{{ route('staff.dashboard') }}">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>{{ __('Dashboard') }}</span>
                </a>
            </li>

            <li class="{{ request()->is('staff/tasks*') ? 'active' : '' }}">
                <a href="{{ route('staff.tasks.index') }}">
                    <i class="fas fa-tasks"></i>
                    <span>{{ __('Assigned Tasks') }}</span>
                    @if($pendingTasksCount > 0)
                        <span class="badge">{{ $pendingTasksCount }}</span>
                    @endif
                </a>
            </li>

            @if($currentStaff && $currentStaff->hasModule('financial_ledger'))
            <li class="{{ request()->is('staff/financial-ledger*') ? 'active' : '' }}">
                <a href="{{ route('staff.financial-ledger') }}">
                    <i class="fas fa-wallet"></i>
                    <span>{{ __('Financial Ledger') }}</span>
                </a>
            </li>
            @endif

            @if($currentStaff && $currentStaff->hasModule('payout_banking'))
            <li class="{{ request()->is('staff/payment-method*') ? 'active' : '' }}">
                <a href="{{ route('staff.payment-method') }}">
                    <i class="fas fa-university"></i>
                    <span>{{ __('Payout & Banking Profile') }}</span>
                </a>
            </li>
            @endif

            @if($currentStaff && $currentStaff->hasModule('it_equipment'))
            <li class="{{ request()->is('staff/it-equipment*') ? 'active' : '' }}">
                <a href="{{ route('staff.it-equipment') }}">
                    <i class="fas fa-laptop-code"></i>
                    <span>{{ __('IT & Equipment') }}</span>
                </a>
            </li>
            @endif

            @if((!$isCustRep || ($currentStaff && $currentStaff->hasRole('admin'))) && $currentStaff && $currentStaff->hasModule('invoices'))
                <li class="{{ request()->is('staff/invoices*') ? 'active' : '' }}">
                    <a href="{{ route('staff.invoices.index') }}">
                        <i class="fas fa-file-invoice-dollar"></i>
                        <span>{{ __('Invoices & Billing') }}</span>
                    </a>
                </li>
            @endif

            @if($currentStaff && $currentStaff->hasModule('work_groups'))
            <li class="{{ request()->is('staff/work-groups*') ? 'active' : '' }}">
                <a href="{{ route('staff.work-groups') }}">
                    <i class="fas fa-users"></i>
                    <span>{{ __('Work Groups') }}</span>
                    @if($unreadWorkGroups > 0)
                        <span class="badge">{{ $unreadWorkGroups }}</span>
                    @endif
                </a>
            </li>
            @endif

            @if($currentStaff && $currentStaff->hasModule('employment_letters'))
            <li class="{{ request()->is('staff/employment-letters*') ? 'active' : '' }}">
                <a href="{{ route('staff.employment-letters') }}">
                    <i class="fas fa-file-signature"></i>
                    <span>{{ __('Offer Letters') }}</span>
                </a>
            </li>
            @endif

            <li class="{{ request()->is('staff/document-center*') ? 'active' : '' }}">
                <a href="{{ route('staff.documents.index') }}">
                    <i class="fas fa-folder-open"></i>
                    <span>{{ __('Document Center') }}</span>
                    @if($pendingStaffDocs > 0)
                        <span class="badge">{{ $pendingStaffDocs }}</span>
                    @endif
                </a>
            </li>

            <li class="{{ request()->is('staff/messages*') ? 'active' : '' }}">
                <a href="{{ route('staff.messages') }}">
                    <i class="fas fa-comments"></i>
                    <span>{{ __('Team Chat') }}</span>
                    @if($unreadStaffChat > 0)
                        <span class="badge">{{ $unreadStaffChat }}</span>
                    @endif
                </a>
            </li>

            <li class="{{ request()->is('staff/profile*') ? 'active' : '' }}">
                <a href="{{ route('staff.profile') }}">
                    <i class="fas fa-user-cog"></i>
                    <span>{{ __('Profile & Settings') }}</span>
                </a>
            </li>
        </ul>
    </nav>

    <div class="staff-sidebar-footer">
        <a href="javascript:void(0);" onclick="document.getElementById('staffSideLogoutForm').submit();">
            <i class="fas fa-sign-out-alt"></i>
            <span>{{ __('Log Out') }}</span>
        </a>
        <form action="{{ route('logout') }}" method="POST" id="staffSideLogoutForm" class="d-none">
            @csrf
        </form>
    </div>
</div>
