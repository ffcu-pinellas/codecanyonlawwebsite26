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
        background: #11151e;
        border: 1px solid #28303f;
        border-radius: 10px;
        padding: 12px 14px;
    }
    .cp-meta-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        color: #94a3b8;
        margin-bottom: 4px;
    }
    .cp-meta-value {
        font-size: 14.5px;
        font-weight: 600;
        color: #ffffff;
    }
    .cp-status-pill {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        text-transform: capitalize;
        background: rgba(254, 204, 86, 0.16);
        color: #fecc56;
        border: 1px solid rgba(254, 204, 86, 0.35);
    }
    .cp-status-approved { background: rgba(34, 197, 94, 0.16); color: #4ade80; border-color: rgba(34, 197, 94, 0.35); }
    .cp-status-interview_submitted { background: rgba(56, 189, 248, 0.16); color: #7dd3fc; border-color: rgba(56, 189, 248, 0.35); }
    .cp-status-rejected, .cp-status-not_selected { background: rgba(239, 68, 68, 0.16); color: #fca5a5; border-color: rgba(239, 68, 68, 0.35); }
    .cp-alert-expiry {
        background: rgba(254, 204, 86, 0.08);
        border: 1px solid rgba(254, 204, 86, 0.25);
        color: #fde68a;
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
    <span class="cp-kicker">{{ __('Application Tracker') }}</span>
    <h1 class="cp-title">{{ __('Application Status') }}</h1>
    <p class="cp-subtitle">{{ __('Welcome,') }} <strong style="color:#ffffff;">{{ strtoupper($applicant->name) }}</strong>. {{ __('Track your application progress and assessment details below.') }}</p>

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
            <div class="cp-meta-label">{{ __('Overall Assessment Score') }}</div>
            <div style="font-size:24px;font-weight:800;color:#fecc56;">{{ number_format((float) $applicant->score, 0) }}% <span style="font-size:13px;color:#94a3b8;font-weight:500;">({{ number_format((float) $applicant->score, 2) }} / 100)</span></div>
        </div>
    @endif

    @if($applicant->decision_notes)
        <div class="cp-panel">
            <div class="cp-meta-label">{{ __('Recruitment Team Feedback') }}</div>
            <div style="font-size:14px;color:#e2e8f0;white-space:pre-line;">{{ $applicant->decision_notes }}</div>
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
            <div class="cp-meta-label" style="color:#fecc56;">{{ __('Assigned Assessment') }}</div>
            <h3 style="margin:4px 0 6px;font-size:18px;font-weight:700;color:#ffffff;">{{ $interview->title }}</h3>
            <p style="margin:0 0 14px;font-size:13.5px;color:#94a3b8;">
                <i class="far fa-clock"></i>
                {{ count($qList) }} {{ __('questions') }} &middot; {{ $totalMins }} {{ __('minutes total') }}
            </p>
            @if($submission)
                <div style="color:#4ade80;font-weight:600;font-size:14px;">
                    <i class="fas fa-check-circle"></i>
                    {{ __('Submitted on') }} {{ $submission->submitted_at?->format('M d, Y h:i A') }}
                </div>
                @if(!is_null($submission->score))
                    <div style="margin-top:8px;font-size:14px;color:#e2e8f0;">
                        <strong>{{ __('Assessment Score:') }}</strong>
                        <span style="color:#fecc56;font-weight:700;">{{ number_format((float) $submission->score, 0) }}%</span>
                        @if($submission->pass_fail)
                            &middot; <span style="text-transform:uppercase;font-size:12px;font-weight:700;color:{{ $submission->pass_fail === 'pass' ? '#4ade80' : '#fca5a5' }};">{{ $submission->pass_fail }}</span>
                        @endif
                    </div>
                @else
                    <div style="margin-top:6px;font-size:13px;color:#94a3b8;">{{ __('Your responses are currently under review by our recruitment team.') }}</div>
                @endif
            @else
                <a href="{{ route('applicant.interview', $applicant->token) }}" class="cp-btn cp-btn-primary">
                    {{ __('Start assessment') }} <i class="fas fa-arrow-right"></i>
                </a>
            @endif
        </div>
    @endif

    @if(isset($letters) && $letters->isNotEmpty())
        <div class="cp-panel">
            <div class="cp-meta-label" style="color:#fecc56;">{{ __('Offer & Employment Letters') }}</div>
            @foreach($letters as $letter)
                <div style="border-top:1px solid #28303f;padding-top:12px;margin-top:12px;">
                    <h4 style="margin:0 0 6px;font-size:16px;color:#ffffff;">{{ $letter->title }}</h4>
                    <div style="font-size:13.5px;color:#cbd5e1;white-space:pre-line;margin-bottom:12px;">{{ $letter->body }}</div>
                    @if($letter->status === 'signed')
                        <div style="color:#4ade80;font-weight:600;font-size:13.5px;">
                            <i class="fas fa-check-circle"></i> {{ __('Signed by') }} {{ $letter->signed_name }} {{ __('on') }} {{ $letter->signed_at?->format('M d, Y h:i A') }}
                        </div>
                    @else
                        <form method="POST" action="{{ route('applicant.letters.sign', ['token' => $applicant->token, 'letterId' => $letter->id]) }}">
                            @csrf
                            <label class="cp-label">{{ __('Type your full legal name to e-sign and accept') }}</label>
                            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                <input type="text" name="signed_name" class="cp-input" style="flex:1;min-width:180px;" required placeholder="{{ $applicant->name }}">
                                <button type="submit" class="cp-btn cp-btn-primary" style="width:auto;padding:11px 20px;">
                                    <i class="fas fa-signature"></i> {{ __('Sign & Accept') }}
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            @endforeach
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
