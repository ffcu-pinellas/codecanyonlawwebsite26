@extends('backend.layouts.master-layout')

@section('title', 'Applicants')

@section('content')
<div id="wrapper-content">
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Applicants</h4>
        <a href="{{ route('admin.recruitment.applicants.create') }}" class="btn btn-primary"><i class="fas fa-plus mr-1"></i>Add Applicant</a>
    </div>

    <div class="row mb-3">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Total</div>
                    <div class="h4 mb-0">{{ \App\Models\Applicant::count() }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Pending</div>
                    <div class="h4 mb-0">{{ \App\Models\Applicant::where('status', 'under_review')->count() }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Approved</div>
                    <div class="h4 mb-0">{{ \App\Models\Applicant::where('status', 'approved')->count() }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.recruitment.index') }}" class="form-row align-items-end">
                <div class="col-md-6 mb-2">
                    <input type="text" name="q" class="form-control" placeholder="Search name, email..." value="{{ request('q') }}">
                </div>
                <div class="col-md-3 mb-2">
                    <select name="status" class="form-control">
                        <option value="">All statuses</option>
                        @foreach(['under_review','interview_pending','approved','not_selected','on_hold','re_interview_requested'] as $s)
                            <option value="{{ $s }}" {{ request('status')===$s?'selected':'' }}>{{ ucfirst(str_replace('_',' ',$s)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 mb-2">
                    <button class="btn btn-secondary btn-block">Filter</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Name</th><th>Email</th><th>Position</th><th>Work Arrangement</th><th>Status</th><th>Token</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($applicants as $a)
                        <tr>
                            <td>{{ $a->name }}</td>
                            <td>{{ $a->email }}</td>
                            <td>{{ $a->position_applied }}</td>
                            <td>{{ ucfirst($a->work_arrangement) }}</td>
                            <td><span class="badge badge-secondary">{{ ucfirst(str_replace('_',' ',$a->status)) }}</span></td>
                            <td>
                                @if($a->token && !$a->token_revoked)
                                    <span class="badge badge-success">Active</span>
                                @else
                                    <span class="badge badge-secondary">None/Revoked</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('admin.recruitment.applicants.show', $a->id) }}" class="btn btn-sm btn-info">View</a>
                                <form method="POST" action="{{ route('admin.recruitment.applicants.send-link', $a->id) }}" style="display:inline">@csrf<button class="btn btn-sm btn-warning">Send Link</button></form>
                                <form method="POST" action="{{ route('admin.recruitment.applicants.revoke-link', $a->id) }}" style="display:inline">@csrf<button class="btn btn-sm btn-danger">Revoke</button></form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No applicants found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-3">
        {{ $applicants->links() }}
    </div>
</div>
</div>
@endsection