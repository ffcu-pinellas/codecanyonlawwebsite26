@extends('backend.layouts.master-layout')

@section('title', 'Onboarding')

@section('content')
<div id="wrapper-content">
<div class="container-fluid">
    <h4 class="text-white mb-4">Onboarding (Approved Applicants)</h4>
    <div class="card bg-dark border-secondary">
        <div class="card-header bg-dark text-white border-secondary">
            <h6 class="mb-0"><i class="fas fa-clipboard-check mr-2 text-warning"></i> Onboarding Checklist &amp; Module Toggles</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0 text-white">
                    <thead style="background:#1e293b;">
                        <tr>
                            <th style="width:20%;">Name</th>
                            <th style="width:20%;">Email</th>
                            <th style="width:12%;" class="text-center">Portal Access</th>
                            <th style="width:34%;">Onboarding Checklist</th>
                            <th style="width:14%;">Module Toggles</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($applicants as $a)
                        @php
                            $user = $a->convertedUser;
                            $portal = $user?->portal_access ?? false;
                            $enabled = $user?->getEnabledModules() ?? [];
                        @endphp
                        <tr>
                            <td>{{ $a->name }}</td>
                            <td>{{ $a->email }}</td>
                            <td class="text-center">
                                <span class="badge {{ $portal ? 'badge-success' : 'badge-secondary' }} px-3 py-2">{{ $portal ? 'Enabled' : 'Disabled' }}</span>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-2" style="font-size:12.5px;">
                                    @foreach(['Identity Verified','Contract Signed','Bank Details','Tax Form','Equipment Assigned','Access Granted'] as $item)
                                    <div class="custom-control custom-checkbox" style="cursor:pointer;width:auto;">
                                        <input type="checkbox" class="custom-control-input" name="checklist[{{ $a->id }}][]" value="{{ $item }}" id="chk-{{ $a->id }}-{{ str_replace(' ','_',$item) }}">
                                        <label class="custom-control-label" for="chk-{{ $a->id }}-{{ str_replace(' ','_',$item) }}">{{ $item }}</label>
                                    </div>
                                    @endforeach
                                </div>
                            </td>
                            <td>
                                <form action="{{ route('admin.recruitment.onboarding.modules', $a->id) }}" method="POST" class="d-flex flex-wrap gap-2 align-items-center" style="font-size:12.5px;">
                                    @csrf
                                    @foreach(['HR','IT','Payroll'] as $mod)
                                    <div class="custom-control custom-switch" style="cursor:pointer;width:auto;">
                                        <input type="checkbox" class="custom-control-input" name="modules[]" value="{{ $mod }}" {{ in_array($mod, $enabled) ? 'checked' : '' }} id="mod-{{ $a->id }}-{{ strtolower($mod) }}">
                                        <label class="custom-control-label" for="mod-{{ $a->id }}-{{ strtolower($mod) }}">{{ $mod }}</label>
                                    </div>
                                    @endforeach
                                    <button type="submit" class="btn btn-sm btn-warning ml-2">Save</button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</div>
@endsection
