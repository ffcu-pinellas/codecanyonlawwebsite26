@extends('backend.layouts.master-layout')

@section('title', $group->name)

@section('content')
<div id="wrapper-content">
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap:10px;">
        <div>
            <h4 class="text-white mb-0"><i class="fas fa-users-cog text-warning mr-2"></i>{{ $group->name }}</h4>
            <small class="text-muted">{{ $group->description }}</small>
        </div>
        <a href="{{ route('admin.work-groups.index') }}" class="btn btn-sm btn-outline-light"><i class="fas fa-arrow-left mr-1"></i>Back to Work Groups</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    @endif

    <div class="row">
        <!-- Left: Members & Settings -->
        <div class="col-lg-4 mb-3">
            <div class="card bg-dark border-secondary mb-3">
                <div class="card-header bg-dark text-white border-secondary">
                    <h6 class="mb-0"><i class="fas fa-users text-warning mr-2"></i>Group Members ({{ $group->users->count() }})</h6>
                </div>
                <form method="POST" action="{{ route('admin.work-groups.members', $group->id) }}">
                    @csrf
                    <div class="card-body" style="max-height:280px;overflow-y:auto;">
                        @php($memberIds = $group->users->pluck('id')->all())
                        @forelse($staff as $member)
                        <label class="d-flex align-items-center mb-2 text-white" style="gap:8px;cursor:pointer;font-size:13px;">
                            <input type="checkbox" name="member_ids[]" value="{{ $member->id }}" style="width:16px;height:16px;accent-color:#eab308;" {{ in_array($member->id, $memberIds) ? 'checked' : '' }}>
                            <span>{{ $member->name }} <small class="text-muted">({{ $member->email }})</small></span>
                        </label>
                        @empty
                        <div class="text-muted small">No staff members yet.</div>
                        @endforelse
                    </div>
                    <div class="card-footer bg-dark border-secondary">
                        <button type="submit" class="btn btn-sm btn-warning font-weight-bold text-dark btn-block">Save Members</button>
                    </div>
                </form>
            </div>

            <div class="card bg-dark border-secondary">
                <div class="card-header bg-dark text-white border-secondary">
                    <h6 class="mb-0"><i class="fas fa-cog text-warning mr-2"></i>Group Settings</h6>
                </div>
                <form method="POST" action="{{ route('admin.work-groups.update', $group->id) }}" class="card-body">
                    @csrf @method('PUT')
                    <div class="form-group">
                        <label class="small text-light">Name</label>
                        <input type="text" name="name" class="form-control form-control-sm bg-dark text-white border-secondary" value="{{ $group->name }}" required>
                    </div>
                    <div class="form-group">
                        <label class="small text-light">Description</label>
                        <textarea name="description" class="form-control form-control-sm bg-dark text-white border-secondary" rows="2">{{ $group->description }}</textarea>
                    </div>
                    <div class="form-group">
                        <label class="small text-light">Supervisor</label>
                        <select name="supervisor_user_id" class="form-control form-control-sm bg-dark text-white border-secondary">
                            @foreach($supervisors as $sup)
                                <option value="{{ $sup->id }}" {{ $group->supervisor_user_id == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-sm btn-outline-warning btn-block">Update Settings</button>
                </form>
            </div>
        </div>

        <!-- Right: Group Chat -->
        <div class="col-lg-8 mb-3">
            <div class="card bg-dark border-secondary h-100">
                <div class="card-header bg-dark text-white border-secondary">
                    <h6 class="mb-0"><i class="fas fa-comments text-warning mr-2"></i>Group Chat</h6>
                </div>
                <div class="card-body" style="min-height:360px;max-height:520px;overflow-y:auto;display:flex;flex-direction:column;gap:10px;">
                    @forelse($group->messages as $m)
                    @php($mine = $m->user_id === Auth::id())
                    <div style="align-self:{{ $mine ? 'flex-end' : 'flex-start' }};max-width:78%;background:{{ $mine ? '#1e3a8a' : '#1e293b' }};color:#fff;padding:10px 14px;border-radius:10px;border:1px solid {{ $mine ? '#2563eb' : '#334155' }};">
                        <div class="small font-weight-bold text-warning mb-1">{{ $m->user?->name ?? 'User' }}</div>
                        @if($m->message)<div style="white-space:pre-line;font-size:13.5px;">{{ $m->message }}</div>@endif
                        @if($m->file)
                            <div class="mt-1"><a href="{{ asset($m->file) }}" target="_blank" class="text-warning small"><i class="fas fa-paperclip mr-1"></i>{{ $m->file_name ?: 'Attachment' }}</a></div>
                        @endif
                        <div class="small text-muted mt-1" style="font-size:10.5px;">{{ $m->created_at?->format('M d, h:i A') }}</div>
                    </div>
                    @empty
                    <div class="text-center text-muted py-5">No messages yet. Start the conversation below.</div>
                    @endforelse
                </div>
                <div class="card-footer bg-dark border-secondary">
                    <form method="POST" action="{{ route('admin.work-groups.messages', $group->id) }}" enctype="multipart/form-data" class="d-flex flex-wrap align-items-center" style="gap:8px;">
                        @csrf
                        <input type="text" name="message" class="form-control form-control-sm bg-dark text-white border-secondary flex-fill" placeholder="Post a message to {{ $group->name }}...">
                        <label class="btn btn-sm btn-outline-secondary mb-0 text-light" style="cursor:pointer;" title="Attach File">
                            <i class="fas fa-paperclip"></i>
                            <input type="file" name="file" class="d-none">
                        </label>
                        <button type="submit" class="btn btn-sm btn-warning font-weight-bold text-dark px-3">Send</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
@endsection
