@extends('backend.layouts.master-layout')

@section('title', 'Onboarding & Module Settings')

@section('content')
<div id="wrapper-content">
<div class="container-fluid">
    <h4 class="text-white mb-4"><i class="fas fa-sliders-h text-warning mr-2"></i>Onboarding &amp; Module Settings</h4>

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

    <!-- Global Module Toggles + Staff Assignment -->
    <div class="card bg-dark border-secondary mb-4 shadow-sm">
        <div class="card-header bg-dark text-white border-secondary d-flex justify-content-between align-items-center">
            <h6 class="mb-0"><i class="fas fa-toggle-on text-warning mr-2"></i>Global Module Toggles &amp; Staff Access</h6>
            <small class="text-muted">Control which modules are visible across the Staff Portal.</small>
        </div>
        <form action="{{ route('admin.recruitment.onboarding.save-global') }}" method="POST">
            @csrf
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-dark table-bordered mb-0">
                        <thead style="background:#1e293b;">
                            <tr>
                                <th style="width:28%;">Module</th>
                                <th style="width:14%;" class="text-center">Enabled</th>
                                <th>Assigned Staff (hold Ctrl/Cmd for multiple)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($moduleSettings as $mod)
                            <tr>
                                <td class="align-middle">
                                    <strong class="text-white">{{ $mod->label }}</strong>
                                    <div class="small text-muted"><code>{{ $mod->key }}</code></div>
                                </td>
                                <td class="align-middle text-center">
                                    <div class="custom-control custom-switch d-inline-block">
                                        <input type="checkbox" class="custom-control-input"
                                               name="global_modules[]" value="{{ $mod->key }}"
                                               id="gmod-{{ $mod->key }}"
                                               {{ $mod->enabled ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="gmod-{{ $mod->key }}"></label>
                                    </div>
                                </td>
                                <td>
                                    <select name="module_staff[{{ $mod->key }}][]" multiple class="form-control form-control-sm bg-dark text-white border-secondary" style="min-height:68px;">
                                        @foreach($staff as $member)
                                            @php
                                                $memberMods = $member->getEnabledModules();
                                            @endphp
                                            <option value="{{ $member->id }}" {{ in_array($mod->key, $memberMods, true) ? 'selected' : '' }}>
                                                {{ $member->name }} ({{ $member->email }})
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">No modules configured.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-dark border-secondary text-right">
                <button type="submit" class="btn btn-warning font-weight-bold text-dark px-4">
                    <i class="fas fa-save mr-1"></i> Save Modules
                </button>
            </div>
        </form>
    </div>

    <!-- Approved Applicants Onboarding Checklist -->
    <div class="card bg-dark border-secondary shadow-sm">
        <div class="card-header bg-dark text-white border-secondary">
            <h6 class="mb-0"><i class="fas fa-clipboard-check mr-2 text-warning"></i>Approved Applicants — Onboarding Checklist &amp; Per-User Modules</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-dark table-bordered mb-0">
                    <thead style="background:#1e293b;">
                        <tr>
                            <th style="width:18%;">Name</th>
                            <th style="width:18%;">Email</th>
                            <th style="width:10%;" class="text-center">Portal</th>
                            <th style="width:26%;">Checklist</th>
                            <th style="width:28%;">User Modules</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($applicants as $a)
                        @php
                            $user = $a->convertedUser;
                            $portal = $user?->portal_access ?? false;
                            $enabled = $user?->getEnabledModules() ?? [];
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
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="chk-{{ $a->id }}-{{ \Illuminate\Support\Str::slug($item) }}">
                                        <label class="custom-control-label" for="chk-{{ $a->id }}-{{ \Illuminate\Support\Str::slug($item) }}">{{ $item }}</label>
                                    </div>
                                    @endforeach
                                </div>
                            </td>
                            <td>
                                @if($user)
                                <form action="{{ route('admin.recruitment.onboarding.modules', $a->id) }}" method="POST">
                                    @csrf
                                    <div class="d-flex flex-wrap mb-2" style="gap:8px;font-size:12px;">
                                        @foreach($allModules as $mKey => $mMeta)
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" name="modules[]" value="{{ $mKey }}"
                                                   {{ in_array($mKey, $enabled, true) ? 'checked' : '' }}
                                                   id="mod-{{ $a->id }}-{{ $mKey }}">
                                            <label class="custom-control-label" for="mod-{{ $a->id }}-{{ $mKey }}">{{ $mMeta['label'] }}</label>
                                        </div>
                                        @endforeach
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-warning font-weight-bold text-dark">Save</button>
                                </form>
                                @else
                                    <span class="text-muted small">Convert applicant to staff first.</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">No approved applicants yet.</td>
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
