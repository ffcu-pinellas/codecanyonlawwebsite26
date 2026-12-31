@extends('applicant.layout')

@section('title', 'Candidate Sign In | ' . config('app.name', 'Your CPA Expert'))

@section('content')
    <span class="cp-kicker">{{ __('Candidate Access') }}</span>
    <h1 class="cp-title">{{ __('Sign in to your candidate portal') }}</h1>
    <p class="cp-subtitle">
        {{ __('Enter the first name, last name, and invited email address HR used for your invitation. No password or verification code is required.') }}
    </p>

    @if(session('error'))
        <div class="cp-alert-error">
            <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="cp-alert-error">
            @foreach($errors->all() as $err)
                <div>{{ $err }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('applicant.verify', $token) }}">
        @csrf
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:16px;">
            <div>
                <label class="cp-label" for="first_name">{{ __('First name') }}</label>
                <input class="cp-input" type="text" id="first_name" name="first_name" value="{{ old('first_name') }}" autocomplete="given-name" required placeholder="Jane">
            </div>
            <div>
                <label class="cp-label" for="last_name">{{ __('Last name') }}</label>
                <input class="cp-input" type="text" id="last_name" name="last_name" value="{{ old('last_name') }}" autocomplete="family-name" required placeholder="Doe">
            </div>
        </div>

        <div style="margin-bottom:22px;">
            <label class="cp-label" for="email">{{ __('Invited email address') }}</label>
            <input class="cp-input" type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" required placeholder="name@example.com">
        </div>

        <button type="submit" class="cp-btn cp-btn-primary">
            <i class="fas fa-sign-in-alt"></i> {{ __('Sign in') }}
        </button>
    </form>

    <div class="cp-privacy">
        <i class="fas fa-shield-alt"></i>
        <span>{{ __('Access is limited to the recipient of this private invitation link.') }}</span>
    </div>
@endsection
