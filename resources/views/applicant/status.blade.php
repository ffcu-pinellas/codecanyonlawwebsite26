@extends('frontend.theme1.auth-staff.layouts.master-layout')

@section('content')
<div id="wrapper-content">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-header bg-primary text-white rounded-top-4 py-3">
                    <h4 class="mb-0 fw-semibold">{{ __('Application Status') }}</h4>
                </div>
                <div class="card-body p-4">
                    <div class="mb-3">
                        <h5 class="mb-0">{{ $applicant->name }}</h5>
                        <p class="text-muted mb-0 small">{{ $applicant->position_applied ?? 'Applicant' }}</p>
                    </div>

                    <div class="d-flex align-items-center gap-2 mb-3">
                        <strong>{{ __('Status:') }}</strong>
                        <span class="badge rounded-pill bg-info text-dark px-3 py-2">{{ ucfirst(str_replace('_', ' ', $applicant->status)) }}</span>
                    </div>

                    @if($applicant->score)
                        <div class="mb-3">
                            <strong>{{ __('Score:') }}</strong> {{ $applicant->score }} / 100
                        </div>
                    @endif

                    @if($applicant->decision_notes)
                        <div class="mb-3">
                            <strong>{{ __('Notes:') }}</strong>
                            <p class="mb-0">{{ $applicant->decision_notes }}</p>
                        </div>
                    @endif

                    @if($interview)
                        <hr class="my-3">
                        <h6 class="mb-2">{{ __('Interview:') }} {{ $interview->title }}</h6>
                        @if($submission)
                            <p class="text-success mb-1">{{ __('Submitted on') }} {{ $submission->submitted_at?->format('M d, Y h:i A') }}</p>
                            @if($submission->score)
                                <p class="mb-0"><strong>{{ __('Interview Score:') }}</strong> {{ $submission->score }} / 100</p>
                            @endif
                        @else
                            <a href="{{ route('applicant.interview', $applicant->token) }}" class="btn btn-primary btn-sm rounded-pill px-3">{{ __('Start Interview') }}</a>
                        @endif
                    @endif

                    @if($applicant->token_expires_at)
                        <hr class="my-3">
                        <div class="alert alert-warning py-2 small mb-0">
                            {{ __('This link expires on') }} {{ $applicant->token_expires_at->format('M d, Y h:i A') }}.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
</div>
@endsection