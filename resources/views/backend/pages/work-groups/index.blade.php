@extends('backend.layouts.master-layout')

@section('title', 'Work Groups')

@section('content')
<div id="wrapper-content">
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4" style="gap:10px;">
        <div>
            <h4 class="text-white mb-0"><i class="fas fa-users-cog text-warning mr-2"></i>Work Groups</h4>
            <small class="text-muted">Organize staff into teams, assign supervisors, and collaborate inside group chats.</small>
        </div>
        <button type="button" class="btn btn-warning font-weight-bold text-dark" data-toggle="modal" data-target="#createGroupModal">
            <i class="fas fa-plus mr-1"></i> New Work Group
        </button>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    @endif

    <div class="row">
        @forelse($groups as $g)
        <div class="col-md-6 col-lg-4 mb-3">
            <div class="card bg-dark border-secondary h-100 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h6 class="text-white font-weight-bold mb-0">{{ $g->name }}</h6>
                        <span class="badge {{ $g->status === 'active' ? 'badge-success' : 'badge-secondary' }}">{{ ucfirst($g->status ?? 'active') }}</span>
                    </div>
                    <p class="small text-muted mb-3">{{ $g->description ?: 'No description.' }}</p>
                    <div class="small text-light mb-1"><i class="fas fa-user-shield text-warning mr-1"></i>Supervisor: {{ $g->supervisor?->name ?? 'Unassigned' }}</div>
                    <div class="small text-light mb-3">
                        <i class="fas fa-users text-info mr-1"></i>{{ $g->users->count() }} Members &middot;
                        <i class="fas fa-comments text-success mr-1"></i>{{ $g->messages_count }} Messages
                    </div>
                </div>
                <div class="card-footer bg-dark border-secondary d-flex justify-content-between">
                    <a href="{{ route('admin.work-groups.show', $g->id) }}" class="btn btn-sm btn-warning font-weight-bold text-dark">
                        <i class="fas fa-folder-open mr-1"></i>Open Group &amp; Chat
                    </a>
                    <form action="{{ route('admin.work-groups.destroy', $g->id) }}" method="POST" onsubmit="return confirm('Delete this work group?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                    </form>
                </div>
            </div>
        </div>
        @empty
        <div class="col-12">
            <div class="card bg-dark border-secondary p-5 text-center text-muted">
                No work groups yet. Click <strong>New Work Group</strong> or run <code>php artisan db:seed --class=WorkGroupSeeder</code>.
            </div>
        </div>
        @endforelse
    </div>
</div>
</div>

<!-- Create Modal -->
<div class="modal fade" id="createGroupModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" action="{{ route('admin.work-groups.store') }}" class="modal-content bg-dark text-white border-secondary">
            @csrf
            <div class="modal-header border-secondary">
                <h5 class="modal-title">Create Work Group</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Group Name</label>
                    <input type="text" name="name" class="form-control bg-dark text-white border-secondary" required placeholder="e.g. 02 · Tax Preparation & Filing">
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control bg-dark text-white border-secondary" rows="2"></textarea>
                </div>
                <div class="form-group mb-0">
                    <label>Supervisor</label>
                    <select name="supervisor_user_id" class="form-control bg-dark text-white border-secondary">
                        @foreach($supervisors as $sup)
                            <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer border-secondary">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-warning font-weight-bold text-dark">Create Group</button>
            </div>
        </form>
    </div>
</div>
@endsection
