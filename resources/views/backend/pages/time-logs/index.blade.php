@extends('backend.layouts.master-layout')

@section('title', 'Staff Time Logs')

@section('content')
<div id="wrapper-content">
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap:10px;">
        <div>
            <h4 class="text-white mb-0"><i class="fas fa-clock text-warning mr-2"></i>Staff Time Logs</h4>
            <small class="text-muted">{{ $activeCount }} staff member(s) currently clocked in.</small>
        </div>
        <a href="{{ route('admin.time-logs.index', array_merge(request()->query(), ['export' => 'csv'])) }}" class="btn btn-sm btn-success font-weight-bold">
            <i class="fas fa-file-csv mr-1"></i> Export CSV
        </a>
    </div>

    <form method="GET" action="{{ route('admin.time-logs.index') }}" class="card bg-dark border-secondary mb-3 p-3">
        <div class="form-row align-items-center">
            <div class="col-md-5 mb-2 mb-md-0">
                <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="Search staff name or email...">
            </div>
            <div class="col-md-4 mb-2 mb-md-0">
                <select name="user_id" class="form-control form-control-sm bg-dark text-white border-secondary">
                    <option value="">All Staff Members</option>
                    @foreach($staff as $s)
                        <option value="{{ $s->id }}" {{ (string) $staffId === (string) $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex" style="gap:6px;">
                <button type="submit" class="btn btn-sm btn-warning font-weight-bold text-dark flex-fill">Filter</button>
                <a href="{{ route('admin.time-logs.index') }}" class="btn btn-sm btn-outline-secondary text-light">Reset</a>
            </div>
        </div>
    </form>

    <div class="card bg-dark border-secondary">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-dark table-hover table-bordered mb-0">
                    <thead style="background:#1e293b;">
                        <tr>
                            <th>Staff</th>
                            <th>Clocked In</th>
                            <th>Clocked Out</th>
                            <th>Duration</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                        <tr>
                            <td>
                                <strong class="text-white">{{ $log->user?->name ?? 'Unknown' }}</strong>
                                <div class="small text-muted">{{ $log->user?->email }}</div>
                            </td>
                            <td>{{ $log->clocked_in_at?->format('M d, Y h:i A') ?? '—' }}</td>
                            <td>{{ $log->clocked_out_at?->format('M d, Y h:i A') ?? '—' }}</td>
                            <td>
                                @if($log->total_minutes)
                                    {{ floor($log->total_minutes / 60) }}h {{ $log->total_minutes % 60 }}m
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                @if($log->clocked_out_at)
                                    <span class="badge badge-secondary">Completed</span>
                                @else
                                    <span class="badge badge-success">On Shift</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No time logs found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($logs->hasPages())
            <div class="card-footer bg-dark border-secondary">{{ $logs->withQueryString()->links() }}</div>
        @endif
    </div>
</div>
</div>
@endsection
