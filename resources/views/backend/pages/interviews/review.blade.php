@extends('backend.layouts.master-layout')

@section('title', 'Review Interview')

@section('content')
<div class="container-fluid">
    <h4>Review: {{ $submission->applicant?->name }}</h4>
    <p><strong>Interview:</strong> {{ $submission->interview?->title }}</p>
    <p><strong>Status:</strong> {{ $submission->status }}</p>
    <p><strong>Score:</strong> {{ $submission->score }}</p>
    <p><strong>Pass/Fail:</strong> {{ $submission->pass_fail }}</p>
    <p><strong>IP:</strong> {{ $submission->ip_address }}</p>
    <p><strong>Tab Switches:</strong> {{ $submission->tab_switches }}</p>
    <hr>
    @foreach(($submission->answers ?? []) as $i => $ans)
        <div class="mb-3">
            <strong>Q{{ $i+1 }}:</strong> {{ $ans['question'] ?? '' }}<br>
            <strong>Answer:</strong> {{ $ans['answer'] ?? '' }}
        </div>
    @endforeach
    <hr>
    <p><strong>Reviewer Notes:</strong> {{ $submission->reviewer_notes }}</p>
</div>
@endsection