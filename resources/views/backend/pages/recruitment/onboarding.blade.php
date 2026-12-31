@extends('backend.layouts.master-layout')

@section('title', 'Onboarding & Module Settings')

@section('page-css')
<style>
    .mod-checkbox {
        width: 20px;
        height: 20px;
        cursor: pointer;
        accent-color: #eab308;
        vertical-align: middle;
    }
    .mod-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #1e293b;
        border: 1px solid #334155;
        border-radius: 8px;
        padding: 6px 10px;
        font-size: 12.5px;
        color: #e2e8f0;
        cursor: pointer;
        user-select: none;
    }
    .mod-pill:hover { border-color: #eab308; }
</style>
@endsection

@section('content')
<div id="wrapper-content">
<div class="container-fluid">
    <h4 class="text-white mb-1"><i class="fas fa-sliders-h text-warning mr-2"></i>Onboarding &amp; Module Settings</h4>
    <p class="text-muted small mb-4">Enable modules globally or customize exact module visibility per individual staff member.</p>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    @endif

    <!-- 1. Global Module Switches -->
    <div class="card bg-dark border-secondary mb-4 shadow-sm">
        <div class="card-header bg-dark text-white border-secondary d-flex flex-wrap justify-content-between align-items-center">
            <h6 class="mb-0"><i class="fas fa-globe text-warning mr-2"></i>1. Global Module Switches</h6>
            <small class="text-muted">If disabled here, the module is hidden for all staff.</small>
        </div>
        <form action="{{ route('admin.recruitment.onboarding.save-global') }}" method="POST">
            @csrf
            <div class="card-body">
                <div class="d-flex flex-wrap" style="gap:10px;">
                    @forelse($moduleSettings as $mod)
                    <label class="mod-pill mb-0">
                        <input type="checkbox" class="mod-checkbox" name="global_modules[]" value="{{ $mod->key }}" {{ $mod->enabled ? 'checked' : '' }}>
                        <span>{{ $mod->label }}</span>
                    </label>
                    @empty
                    <div class="text-muted">No modules configured.</div>
                    @endforelse
                </div>
            </div>
            <div class="card-footer bg-dark border-secondary text-right">
                <button type="submit" class="btn btn-warning font-weight-bold text-dark px-4">
                    <i class="fas fa-save mr-1"></i> Save Global Modules
                </button>
            </div>
        </form>
    </div>

    <!-- 2. Per-Staff Module Access -->
    <div class="card bg-dark border-secondary mb-4 shadow-sm">
        <div class="card-header bg-dark text-white border-secondary d-flex flex-wrap justify-content-between align-items-center">
            <h6 class="mb-0"><i class="fas fa-user-shield text-warning mr-2"></i>2. Per-Staff Module Access</h6>
            <small class="text-muted">Customize modules individually for each staff member.</small>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-dark table-bordered mb-0">
                    <thead style="background:#1e293b;">
                        <tr>
                            <th style="width:22%;">Staff Member</th>
                            <th>Enabled Modules for This Staff Member</th>
                            <th style="width:110px;" class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($staff as $member)
                        @php
                            $memberMods = $member->getEnabledModules();
                        @endphp
                        <tr>
                            <td class="align-middle">
                                <strong class="text-white">{{ $member->name }}</strong>
                                <div class="small text-muted">{{ $member->email }}</div>
                            </td>
                            <td class="align-middle">
                                <form action="{{ route('admin.recruitment.onboarding.staff-modules', $member->id) }}" method="POST" id="staff-mod-form-{{ $member->id }}">
                                    @csrf
                                    <div class="d-flex flex-wrap" style="gap:8px;">
                                        @foreach($allModules as $mKey => $mMeta)
                                        <label class="mod-pill mb-0" style="padding:4px 8px;font-size:12px;">
                                            <input type="checkbox" class="mod-checkbox" style="width:16px;height:16px;"
                                                   name="modules[]" value="{{ $mKey }}"
                                                   {{ in_array($mKey, $memberMods, true) ? 'checked' : '' }}>
                                            <span>{{ $mMeta['label'] }}</span>
                                        </label>
                                        @endforeach
                                    </div>
                                </form>
                            </td>
                            <td class="align-middle text-center">
                                <button type="submit" form="staff-mod-form-{{ $member->id }}" class="btn btn-sm btn-warning font-weight-bold text-dark">
                                    <i class="fas fa-save mr-1"></i>Save
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" class="text-center text-muted py-4">No staff members found yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 3. Approved Applicants Onboarding Checklist -->
    <div class="card bg-dark border-secondary shadow-sm">
        <div class="card-header bg-dark text-white border-secondary">
            <h6 class="mb-0"><i class="fas fa-clipboard-check mr-2 text-warning"></i>3. Approved Applicants — Onboarding Checklist</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-dark table-bordered mb-0">
                    <thead style="background:#1e293b;">
                        <tr>
                            <th style="width:22%;">Name</th>
                            <th style="width:24%;">Email</th>
                            <th style="width:12%;" class="text-center">Portal</th>
                            <th>Checklist</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($applicants as $a)
                        @php
                            $user = $a->convertedUser;
                            $portal = $user?->portal_access ?? false;
                        @endphp
                        <tr>
                            <td>{{ $a->name }}</td>
                            <td>{{ $a->email }}</td>
                            <td class="text-center">
                                <span class="badge {{ $portal ? 'badge-success' : 'badge-secondary' }} px-2 py-1">{{ $portal ? 'Enabled' : 'Disabled' }}</span>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap" style="gap:8px;font-size:12px;">
                                    @foreach(['Identity Verified','Contract Signed','Bank Details','Tax Form','Equipment Assigned','Access Granted'] as $item)
                                    <label class="mod-pill mb-0" style="padding:4px 8px;">
                                        <input type="checkbox" class="mod-checkbox" style="width:15px;height:15px;">
                                        <span>{{ $item }}</span>
                                    </label>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">No approved applicants yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</div>
@endsection
