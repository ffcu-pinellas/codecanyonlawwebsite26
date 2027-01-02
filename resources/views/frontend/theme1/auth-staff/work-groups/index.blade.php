@extends('frontend.theme1.auth-staff.layouts.master-layout')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="text-white mb-0"><i class="fas fa-users text-warning mr-2"></i>{{ __('Work Groups') }}</h4>
        <small class="text-muted">{{ __('Collaborate with your assigned practice teams.') }}</small>
    </div>
</div>

<div class="row">
    @forelse($groups as $g)
    <div class="col-md-6 mb-3">
        <div class="card bg-dark border-secondary h-100">
            <div class="card-body">
                <h6 class="text-white font-weight-bold mb-1">{{ $g->name }}</h6>
                <p class="small text-muted mb-2">{{ $g->description }}</p>
                <div class="small text-light">
                    <i class="fas fa-user-shield text-warning mr-1"></i>{{ $g->supervisor?->name ?? 'Supervisor' }}
                    &middot; <i class="fas fa-users text-info ml-2 mr-1"></i>{{ $g->users->count() }} members
                    &middot; <i class="fas fa-comments text-success ml-2 mr-1"></i>{{ $g->messages_count }} messages
                    @if(($g->unread_count ?? 0) > 0)
                        &middot; <span class="badge badge-warning text-dark font-weight-bold">{{ $g->unread_count }} new</span>
                    @endif
                </div>
            </div>
            <div class="card-footer bg-dark border-secondary">
                <a href="{{ route('staff.work-groups.show', $g->id) }}" class="btn btn-sm btn-warning font-weight-bold text-dark">
                    <i class="fas fa-comments mr-1"></i>{{ __('Open Group Chat') }}
                </a>
            </div>
        </div>
    </div>
    @empty
    <div class="col-12">
        <div class="card bg-dark border-secondary p-4 text-center text-muted">
            {{ __('You have not been assigned to any work groups yet.') }}
        </div>
    </div>
    @endforelse
</div>
@endsection
