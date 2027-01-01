@extends('frontend.theme1.auth-staff.layouts.master-layout')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="text-white mb-0"><i class="fas fa-users text-warning mr-2"></i>{{ $group->name }}</h4>
        <small class="text-muted">{{ $group->description }}</small>
    </div>
    <a href="{{ route('staff.work-groups') }}" class="btn btn-sm btn-outline-light"><i class="fas fa-arrow-left mr-1"></i>{{ __('Back') }}</a>
</div>

<div class="card bg-dark border-secondary">
    <div class="card-body" style="min-height:360px;max-height:520px;overflow-y:auto;display:flex;flex-direction:column;gap:10px;">
        @forelse($group->messages as $m)
        @php($mine = $m->user_id === Auth::id())
        <div style="align-self:{{ $mine ? 'flex-end' : 'flex-start' }};max-width:78%;background:{{ $mine ? '#1e3a8a' : '#1e293b' }};color:#fff;padding:10px 14px;border-radius:10px;border:1px solid {{ $mine ? '#2563eb' : '#334155' }};">
            <div class="small font-weight-bold text-warning mb-1">{{ $m->user?->name ?? 'Team Member' }}</div>
            @if($m->message)<div style="white-space:pre-line;font-size:13.5px;">{{ $m->message }}</div>@endif
            @if($m->file)
                <div class="mt-1"><a href="{{ asset($m->file) }}" target="_blank" class="text-warning small"><i class="fas fa-paperclip mr-1"></i>{{ $m->file_name ?: 'Attachment' }}</a></div>
            @endif
            <div class="small text-muted mt-1" style="font-size:10.5px;">{{ $m->created_at?->format('M d, h:i A') }}</div>
        </div>
        @empty
        <div class="text-center text-muted py-5">{{ __('No messages yet. Say hello to your team!') }}</div>
        @endforelse
    </div>
    <div class="card-footer bg-dark border-secondary">
        <form method="POST" action="{{ route('staff.work-groups.messages', $group->id) }}" enctype="multipart/form-data" class="d-flex align-items-center" style="gap:8px;">
            @csrf
            <input type="text" name="message" class="form-control form-control-sm bg-dark text-white border-secondary flex-fill" placeholder="{{ __('Type a message...') }}">
            <label class="btn btn-sm btn-outline-secondary mb-0 text-light" style="cursor:pointer;">
                <i class="fas fa-paperclip"></i>
                <input type="file" name="file" class="d-none">
            </label>
            <button type="submit" class="btn btn-sm btn-warning font-weight-bold text-dark px-3">{{ __('Send') }}</button>
        </form>
    </div>
</div>
@endsection
