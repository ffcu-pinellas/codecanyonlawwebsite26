@extends('backend.layouts.master-layout')

@section('title', 'Interview Templates')

@section('page-css')
<style>
    .template-card { border: 1px solid #dee2e6; border-radius: .75rem; overflow: hidden; transition: transform .15s, box-shadow .15s; }
    .template-card:hover { transform: translateY(-2px); box-shadow: 0 .5rem 1rem rgba(0,0,0,.15); }
    .template-card .card-header { background: #f8f9fa; border-bottom: 1px solid #dee2e6; font-weight: 700; }
    .template-card .card-body { padding: 1.25rem; }
    .questions-list { list-style: none; padding: 0; margin: 0; }
    .questions-list li { padding: .5rem 0; border-bottom: 1px solid #e9ecef; font-size: .875rem; color: #495057; }
    .questions-list li:last-child { border-bottom: none; }
    .badge-instructions { font-size: .75rem; }
    .empty-state { padding: 3rem 1rem; text-align: center; color: #6c757d; }
</style>
@endsection

@section('content')
<div id="wrapper-content">
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-clipboard-list text-warning mr-2"></i>Interview Templates</h4>
            <p class="text-muted mb-0 small">Create, edit, and manage interview question templates for applicant assessments.</p>
        </div>
        <a href="{{ route('admin.recruitment.interviews.templates.create') }}" class="btn btn-primary">
            <i class="fas fa-plus mr-1"></i> Create Template
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert"><span>×</span></button>
        </div>
    @endif

    <div class="row">
        @forelse($templates as $template)
        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card template-card shadow-sm h-100">
                <div class="card-header bg-dark text-white border-secondary">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">{{ $template->title }}</h6>
                        <span class="badge badge-{{ $template->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($template->status ?? 'active') }}</span>
                    </div>
                </div>
                <div class="card-body">
                    @if($template->instructions)
                    <div class="mb-3">
                        <small class="text-muted d-block mb-1"><i class="fas fa-info-circle mr-1"></i> Instructions</small>
                        <div class="badge badge-light text-dark p-2">{{ \Illuminate\Support\Str::limit($template->instructions, 120) }}</div>
                    </div>
                    @endif
                    <div class="mb-3">
                        <small class="text-muted d-block mb-1">Role Target</small>
                        <div class="font-weight-bold">{{ $template->role_target ?: 'Not specified' }}</div>
                    </div>
                    <div class="mb-3">
                        <small class="text-muted d-block mb-1">Stage</small>
                        <div class="font-weight-bold">{{ $template->stage ?: 'Not specified' }}</div>
                    </div>
                    <div class="mb-3">
                        <small class="text-muted d-block mb-1">Questions ({{ count($template->questions ?? []) }})</small>
                        <ul class="questions-list">
                            @forelse($template->questions ?? [] as $q)
                            <li>{{ \Illuminate\Support\Str::limit($q['q'] ?? $q['question'] ?? '', 80) }} <span class="text-muted small">({{ $q['minutes'] ?? 5 }} min)</span></li>
                            @empty
                            <li class="text-muted small">No questions defined.</li>
                            @endforelse
                        </ul>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted d-block mb-1">Pass Threshold</small>
                        <span class="badge badge-info">{{ $template->pass_threshold ?? 70 }}%</span>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted d-block mb-1">Max Attempts</small>
                        <span class="badge badge-secondary">{{ $template->max_attempts ?? 1 }}</span>
                    </div>
                </div>
                <div class="card-footer bg-transparent border-top">
                    <div class="d-flex w-100">
                        <a href="{{ route('admin.recruitment.interviews.templates.edit', $template->id) }}" class="btn btn-sm btn-outline-primary flex-fill mr-2">
                            <i class="fas fa-edit mr-1"></i>Edit
                        </a>
                        <form method="POST" action="{{ route('admin.recruitment.interviews.templates.destroy', $template->id) }}" style="display:inline;" onsubmit="return confirm('Delete this interview template? This cannot be undone.')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger flex-fill">
                                <i class="fas fa-trash mr-1"></i>Delete
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="col-12">
            <div class="empty-state">
                <i class="fas fa-clipboard-list fa-3x mb-3 text-muted"></i>
                <h5 class="text-muted">No interview templates found.</h5>
                <p class="text-muted">Create your first template to start assessing applicants.</p>
                <a href="{{ route('admin.recruitment.interviews.templates.create') }}" class="btn btn-primary mt-3">
                    <i class="fas fa-plus mr-1"></i> Create Template
                </a>
            </div>
        </div>
        @endforelse
    </div>
</div>
</div>
@endsection