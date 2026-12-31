@extends('backend.layouts.master-layout')

@section('title', 'Interviews')

@section('page-css')
<style>
    .interview-shell .card {
        border-radius: .75rem;
        overflow: hidden;
    }
    .interview-shell .card-header {
        background-color: #fff;
        border-bottom: 1px solid #e9ecef;
        font-weight: 700;
    }
    .interview-shell .table thead th {
        padding: .75rem 1rem;
        font-size: .72rem;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #64748b;
        background-color: #f8f9fa;
        border-bottom: 1px solid #e9ecef;
        white-space: nowrap;
    }
    .interview-shell .table td {
        padding: .9rem 1rem;
        vertical-align: middle;
    }
    .interview-shell .table-hover tbody tr:hover {
        background-color: #f8fafc;
    }
    .interview-shell .metric-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }
    .interview-shell .metric-icon.primary { background: #e8f0fe; color: #1d4ed8; }
    .interview-shell .metric-icon.info { background: #e0f2fe; color: #0369a1; }
    .interview-shell .metric-icon.success { background: #dcfce7; color: #15803d; }
    .interview-shell .metric-icon.warning { background: #fef3c7; color: #b45309; }
    .interview-shell .stat-value {
        font-size: 1.65rem;
        font-weight: 700;
        line-height: 1.1;
    }
    .interview-shell .stat-label {
        font-size: .72rem;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #64748b;
    }
    .interview-shell .empty-state {
        padding: 2rem 1rem;
        text-align: center;
        color: #64748b;
    }
</style>
@endsection

@section('content')
<div id="wrapper-content">
<div class="container-fluid interview-shell">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-1">Interviews</h4>
            <p class="text-muted mb-0 small">Manage interview templates, submissions, and reviews.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center" style="gap:8px;">
            <a href="{{ route('admin.recruitment.interviews.create') }}" class="btn btn-warning font-weight-bold text-dark">
                <i class="fas fa-plus mr-1"></i>New Interview
            </a>
            <a href="{{ route('admin.recruitment.interviews.templates') }}" class="btn btn-outline-primary">
                <i class="fas fa-layer-group mr-1"></i>Templates
            </a>
            <a href="{{ route('admin.recruitment.interviews.analytics') }}" class="btn btn-outline-secondary">
                <i class="fas fa-chart-bar mr-1"></i> Analytics
            </a>
        </div>
    </div>

    @php
        $totalSubmissions = $interviews->sum(function ($interview) {
            return $interview->submissions->count();
        });
        $activeInterviews = $interviews->where('status', 'active')->count();
    @endphp

    <div class="row mb-3">
        <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center">
                    <div class="metric-icon primary"><i class="fas fa-clipboard-list"></i></div>
                    <div class="ml-3">
                        <div class="stat-label">Total Interviews</div>
                        <div class="stat-value">{{ $interviews->count() }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center">
                    <div class="metric-icon info"><i class="fas fa-file-alt"></i></div>
                    <div class="ml-3">
                        <div class="stat-label">Templates</div>
                        <div class="stat-value">{{ $templates->count() }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center">
                    <div class="metric-icon success"><i class="fas fa-paper-plane"></i></div>
                    <div class="ml-3">
                        <div class="stat-label">Submissions</div>
                        <div class="stat-value">{{ $totalSubmissions }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center">
                    <div class="metric-icon warning"><i class="fas fa-bolt"></i></div>
                    <div class="ml-3">
                        <div class="stat-label">Active Interviews</div>
                        <div class="stat-value">{{ $activeInterviews }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Interview Templates</span>
            <span class="badge badge-primary badge-pill">{{ $templates->count() }}</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Template</th>
                            <th>Role Target</th>
                            <th>Stage</th>
                            <th class="text-center">Questions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($templates as $template)
                        <tr>
                            <td>
                                <div class="font-weight-bold">{{ $template->title }}</div>
                                <div class="small text-muted">
                                    {{ $template->instructions ? Str::limit($template->instructions, 100) : 'No instructions provided.' }}
                                </div>
                            </td>
                            <td>{{ $template->role_target ?: '—' }}</td>
                            <td><span class="badge badge-secondary">{{ $template->stage ?: '—' }}</span></td>
                            <td class="text-center">
                                <span class="badge badge-light border">{{ count($template->questions ?? []) }}</span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="empty-state">No interview templates found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex justify-content-between align-items-center bg-dark text-white">
            <span><i class="fas fa-user-check text-warning mr-2"></i>Applicant Submissions to Review</span>
            <span class="badge badge-warning text-dark badge-pill">{{ isset($submissions) ? $submissions->count() : 0 }}</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Applicant</th>
                            <th>Position</th>
                            <th>Interview</th>
                            <th>Submitted At</th>
                            <th>Score</th>
                            <th>Status</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($submissions ?? collect() as $sub)
                        <tr>
                            <td>
                                <strong>{{ $sub->applicant?->name ?? 'Unknown' }}</strong>
                                <div class="small text-muted">{{ $sub->applicant?->email }}</div>
                            </td>
                            <td>{{ $sub->applicant?->position_applied ?? '—' }}</td>
                            <td>{{ $sub->interview?->title ?? '—' }}</td>
                            <td>{{ $sub->submitted_at?->format('M d, Y h:i A') ?? '—' }}</td>
                            <td>
                                @if($sub->score !== null)
                                    <span class="badge badge-info">{{ number_format((float) $sub->score, 0) }}%</span>
                                @else
                                    <span class="text-muted small">Pending</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge badge-{{ $sub->status === 'reviewed' ? 'success' : 'warning' }}">{{ ucfirst($sub->status) }}</span>
                            </td>
                            <td class="text-right">
                                <a href="{{ route('admin.recruitment.interviews.review', $sub->id) }}" class="btn btn-sm btn-primary">
                                    <i class="fas fa-clipboard-check mr-1"></i>{{ $sub->status === 'reviewed' ? 'View / Edit Review' : 'Review' }}
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="empty-state">No applicant submissions yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Interviews</span>
            <span class="badge badge-primary badge-pill">{{ $interviews->count() }}</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Template</th>
                            <th>Stage</th>
                            <th>Status</th>
                            <th class="text-center">Submissions</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($interviews as $interview)
                        <tr>
                            <td>
                                <div class="font-weight-bold">{{ $interview->title }}</div>
                                <div class="small text-muted">
                                    {{ $interview->instructions ? Str::limit($interview->instructions, 90) : 'No instructions provided.' }}
                                </div>
                            </td>
                            <td>{{ $interview->template?->title ?? 'Unassigned' }}</td>
                            <td><span class="badge badge-light border">{{ $interview->stage ?: '—' }}</span></td>
                            <td>
                                @if(($interview->status ?? '') === 'active')
                                    <span class="badge badge-success">Active</span>
                                @else
                                    <span class="badge badge-secondary">{{ $interview->status ?: 'Draft' }}</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge badge-primary badge-pill">{{ $interview->submissions->count() }}</span>
                            </td>
                            <td class="text-right" style="white-space:nowrap;">
                                <a href="{{ route('admin.recruitment.interviews.edit', $interview->id) }}" class="btn btn-sm btn-outline-info mr-1" title="Edit Questions & Instructions">
                                    <i class="fas fa-edit mr-1"></i>Edit
                                </a>
                                @php($latestSubmission = $interview->submissions->sortByDesc('submitted_at')->first())
                                @if($latestSubmission)
                                    <a href="{{ route('admin.recruitment.interviews.review', $latestSubmission->id) }}" class="btn btn-sm btn-outline-primary mr-1">
                                        <i class="fas fa-eye mr-1"></i>Review
                                    </a>
                                @endif
                                <form action="{{ route('admin.recruitment.interviews.destroy', $interview->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this interview?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="empty-state">No interviews found.</td>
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
