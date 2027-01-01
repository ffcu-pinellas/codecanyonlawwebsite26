@extends('backend.layouts.master-layout')

@section('title', 'People Directory')

@section('content')
<div id="wrapper-content">
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap:10px;">
        <div>
            <h4 class="text-white mb-0"><i class="fas fa-address-book text-warning mr-2"></i>People Directory</h4>
            <small class="text-muted">Unified directory of all applicants, interns, and staff members.</small>
        </div>
        <div class="d-flex flex-wrap" style="gap:6px;">
            <a href="{{ route('admin.recruitment.applicants.create') }}" class="btn btn-sm btn-warning font-weight-bold text-dark"><i class="fas fa-plus mr-1"></i>Add Applicant</a>
            <a href="{{ route('admin.staff.create') }}" class="btn btn-sm btn-success"><i class="fas fa-user-plus mr-1"></i>Add Staff</a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.people.index') }}" class="card bg-dark border-secondary mb-3 p-3">
        <div class="form-row align-items-center">
            <div class="col-md-6 mb-2 mb-md-0">
                <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="Search by name, email, or role...">
            </div>
            <div class="col-md-3 mb-2 mb-md-0">
                <select name="type" class="form-control form-control-sm bg-dark text-white border-secondary">
                    <option value="all" {{ $type === 'all' ? 'selected' : '' }}>All People</option>
                    <option value="applicant" {{ $type === 'applicant' ? 'selected' : '' }}>Applicants Only</option>
                    <option value="staff" {{ $type === 'staff' ? 'selected' : '' }}>Staff Only</option>
                </select>
            </div>
            <div class="col-md-3 d-flex" style="gap:6px;">
                <button type="submit" class="btn btn-sm btn-warning font-weight-bold text-dark flex-fill">Filter</button>
                <a href="{{ route('admin.people.index') }}" class="btn btn-sm btn-outline-secondary text-light">Reset</a>
            </div>
        </div>
    </form>

    <div class="card bg-dark border-secondary">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-dark table-hover table-bordered mb-0">
                    <thead style="background:#1e293b;">
                        <tr>
                            <th>Name</th>
                            <th>Type</th>
                            <th>Role / Position</th>
                            <th>Status</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($staff as $s)
                        <tr>
                            <td>
                                <strong class="text-white">{{ $s->name }}</strong>
                                <div class="small text-muted">{{ $s->email }}</div>
                            </td>
                            <td><span class="badge badge-info">Staff</span></td>
                            <td>{{ $s->staffDetail?->position ?? 'Staff Associate' }}</td>
                            <td><span class="badge {{ $s->portal_access ? 'badge-success' : 'badge-danger' }}">{{ $s->portal_access ? 'Active' : 'Suspended' }}</span></td>
                            <td class="text-right">
                                <a href="{{ route('admin.staff.ledger.index', $s->id) }}" class="btn btn-xs btn-outline-warning mr-1">Ledger</a>
                                <a href="{{ route('admin.staff.time-logs', $s->id) }}" class="btn btn-xs btn-outline-info">Time Logs</a>
                            </td>
                        </tr>
                        @endforeach
                        @foreach($applicants as $a)
                        <tr>
                            <td>
                                <strong class="text-white">{{ $a->name }}</strong>
                                <div class="small text-muted">{{ $a->email }}</div>
                            </td>
                            <td><span class="badge badge-warning text-dark">Applicant</span></td>
                            <td>{{ $a->position_applied ?? '—' }}</td>
                            <td><span class="badge badge-secondary">{{ ucfirst(str_replace('_', ' ', $a->status)) }}</span></td>
                            <td class="text-right">
                                <a href="{{ route('admin.recruitment.applicants.show', $a->id) }}" class="btn btn-xs btn-outline-light mr-1">Open</a>
                                <a href="{{ route('admin.staff.create', ['applicant_id' => $a->id]) }}" class="btn btn-xs btn-success">Create Staff</a>
                            </td>
                        </tr>
                        @endforeach
                        @if($staff->isEmpty() && $applicants->isEmpty())
                        <tr><td colspan="5" class="text-center text-muted py-4">No matching people found.</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</div>
@endsection
