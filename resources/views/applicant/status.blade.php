@extends('frontend.theme1.auth-staff.layouts.master-layout')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">{{ __('Application Status') }}</h4>
                </div>
                <div class="card-body">
                    <h5>{{ $applicant->name }}</h5>
                    <p class="text-muted">{{ $applicant->position_applied ?? 'Applicant' }}</p>

                    <div class="mb-3">
                        <strong>{{ __('Status:') }}</strong>
                        <span class="badge badge-info">{{ ucfirst(str_replace('_', ' ', $applicant->status)) }}</span>
                    </div>

                    @if($applicant->score)
                        <div class="mb-3">
                            <strong>{{ __('Score:') }}</strong> {{ $applicant->score }} / 100
                        </div>
                    @endif

                    @if($applicant->decision_notes)
                        <div class="mb-3">
                            <strong>{{ __('Notes:') }}</strong>
                            <p>{{ $applicant->decision_notes }}</p>
                        </div>
                    @endif

                    @if($interview)
                        <hr>
                        <h6>{{ __('Interview:') }} {{ $interview->title }}</h6>
                        @if($submission)
                            <p class="text-success">{{ __('Submitted on') }} {{ $submission->submitted_at?->format('M d, Y h:i A') }}</p>
                            @if($submission->score)
                                <p><strong>{{ __('Interview Score:') }}</strong> {{ $submission->score }} / 100</p>
                            @endif
                        @else
                            <a href="{{ route('applicant.interview', $applicant->token) }}" class="btn btn-primary btn-sm">{{ __('Start Interview') }}</a>
                        @endif
                    @endif

                    @if($applicant->token_expires_at)
                        <hr>
                        <small class="text-muted">
                            {{ __('This link expires on') }} {{ $applicant->token_expires_at->format('M d, Y h:i A') }}.
                        </small>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection