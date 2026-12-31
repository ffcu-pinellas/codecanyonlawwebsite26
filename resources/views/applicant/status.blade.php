@extends('applicant.layout')

@section('title', 'Application Status | ' . config('app.name', 'Your CPA Expert'))

@section('styles')
<style>
    .cp-meta-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 20px;
    }
    .cp-meta-item {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 14px;
    }
    .cp-meta-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        color: #64748b;
        margin-bottom: 4px;
    }
    .cp-meta-value {
        font-size: 14.5px;
        font-weight: 600;
        color: #0f172a;
    }
    .cp-status-pill {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        text-transform: capitalize;
        background: #e0e7ff;
        color: #3730a3;
    }
    .cp-status-approved { background: #dcfce7; color: #166534; }
    .cp-status-rejected, .cp-status-not_selected { background: #fee2e2; color: #991b1b; }
    .cp-status-on_hold { background: #fef3c7; color: #92400e; }
    .cp-alert-expiry {
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #92400e;
        padding: 12px 14px;
        border-radius: 10px;
        font-size: 13px;
    }
    @media (max-width: 520px) {
        .cp-meta-grid { grid-template-columns: 1fr; }
    }
</style>
@endsection

@section('content')
    <span class="cp-kicker">{{ __('Candidate Access') }}</span>
    <h1 class="cp-title">{{ __('Application Status') }}</h1>
    <p class="cp-subtitle">{{ __('Welcome,') }} <strong>{{ strtoupper($applicant->name) }}</strong>. {{ __('Track your application progress and assessment details below.') }}</p>

    <div class="cp-meta-grid">
        <div class="cp-meta-item">
            <div class="cp-meta-label">{{ __('Applicant') }}</div>
            <div class="cp-meta-value">{{ $applicant->name }}</div>
        </div>
        <div class="cp-meta-item">
            <div class="cp-meta-label">{{ __('Position Applied') }}</div>
            <div class="cp-meta-value">{{ $applicant->position_applied ?? __('General Applicant') }}</div>
        </div>
        <div class="cp-meta-item">
            <div class="cp-meta-label">{{ __('Current Status') }}</div>
            <div class="cp-meta-value">
                <span class="cp-status-pill cp-status-{{ $applicant->status }}">
                    {{ ucfirst(str_replace('_', ' ', $applicant->status)) }}
                </span>
            </div>
        </div>
        <div class="cp-meta-item">
            <div class="cp-meta-label">{{ __('Application ID') }}</div>
            <div class="cp-meta-value">#{{ str_pad($applicant->id, 4, '0', STR_PAD_LEFT) }}</div>
        </div>
    </div>

    @if(!is_null($applicant->score))
        <div class="cp-panel">
            <div class="cp-meta-label">{{ __('Overall Score') }}</div>
            <div style="font-size:22px;font-weight:800;color:#0f172a;">{{ $applicant->score }} / 100</div>
        </div>
    @endif

    @if($applicant->decision_notes)
        <div class="cp-panel">
            <div class="cp-meta-label">{{ __('Recruitment Team Notes') }}</div>
            <div style="font-size:14px;color:#334155;">{{ $applicant->decision_notes }}</div>
        </div>
    @endif

    @if($interview)
        @php
            $qList = $interview->questions ?? [];
            $totalMins = 0;
            foreach ($qList as $qi) {
                $totalMins += isset($qi['timeLimitSeconds']) ? (int) ceil($qi['timeLimitSeconds'] / 60) : (int) ($qi['minutes'] ?? 5);
            }
        @endphp
        <div class="cp-panel">
            <div class="cp-meta-label" style="color:#4f46e5;">{{ __('Assigned Assessment') }}</div>
            <h3 style="margin:4px 0 6px;font-size:18px;font-weight:700;">{{ $interview->title }}</h3>
            <p style="margin:0 0 14px;font-size:13.5px;color:#64748b;">
                <i class="far fa-clock"></i>
                {{ count($qList) }} {{ __('questions') }} &middot; {{ $totalMins }} {{ __('minutes total') }}
            </p>
            @if($submission)
                <div style="color:#16a34a;font-weight:600;font-size:14px;">
                    <i class="fas fa-check-circle"></i>
                    {{ __('Submitted on') }} {{ $submission->submitted_at?->format('M d, Y h:i A') }}
                </div>
                @if(!is_null($submission->score))
                    <div style="margin-top:6px;font-size:14px;">
                        <strong>{{ __('Assessment Score:') }}</strong> {{ $submission->score }} / 100
                    </div>
                @endif
            @else
                <a href="{{ route('applicant.interview', $applicant->token) }}" class="cp-btn cp-btn-primary">
                    {{ __('Start assessment') }} <i class="fas fa-arrow-right"></i>
                </a>
            @endif
        </div>
    @endif

    @if($applicant->token_expires_at)
        <div class="cp-alert-expiry">
            <i class="far fa-calendar-alt"></i>
            {{ __('This private link expires on') }} <strong>{{ $applicant->token_expires_at->format('M d, Y h:i A') }}</strong>.
        </div>
    @endif

    <div class="cp-privacy">
        <i class="fas fa-shield-alt"></i>
        <span>{{ __('Access is private and limited to the recipient of this invitation link.') }}</span>
    </div>
@endsection
