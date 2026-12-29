@extends('frontend.theme1.auth-staff.layouts.master-layout')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 text-center">
            <div class="card shadow-sm">
                <div class="card-body py-5">
                    <i class="fas fa-link fa-3x text-muted mb-3"></i>
                    <h4>{{ __('Link Not Valid') }}</h4>
                    <p class="text-muted">{{ $reason }}</p>
                    <a href="{{ url('/') }}" class="btn btn-primary">{{ __('Go to Homepage') }}</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection