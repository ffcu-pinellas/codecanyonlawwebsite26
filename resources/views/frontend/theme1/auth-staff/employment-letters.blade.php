@extends('frontend.theme1.auth-staff.layouts.master-layout')

@section('content')
<div class="mb-4">
    <h4 class="text-white mb-0"><i class="fas fa-file-signature text-warning mr-2"></i>{{ __('Offer & Employment Letters') }}</h4>
    <small class="text-muted">{{ __('Review your official employment documentation and signed offers.') }}</small>
</div>

@forelse($letters as $letter)
<div class="card bg-dark border-secondary mb-3">
    <div class="card-header bg-dark text-white border-secondary d-flex justify-content-between align-items-center">
        <strong>{{ $letter->title }}</strong>
        <span class="badge {{ $letter->status === 'signed' ? 'badge-success' : 'badge-info' }} text-uppercase">{{ $letter->status }}</span>
    </div>
    <div class="card-body">
        <div class="text-light" style="white-space:pre-line;font-size:14px;">{{ $letter->body }}</div>
        @if($letter->signed_at)
            <div class="mt-3 small text-success">
                <i class="fas fa-check-circle mr-1"></i>{{ __('Signed by') }} {{ $letter->signed_name }} {{ __('on') }} {{ $letter->signed_at->format('M d, Y h:i A') }}
            </div>
        @endif
    </div>
</div>
@empty
<div class="card bg-dark border-secondary p-4 text-center text-muted">
    {{ __('No employment letters on file yet.') }}
</div>
@endforelse
@endsection
