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
<form method="POST" action="{{ route('admin.recruitment.interviews.review.store', $submission->id) }}">
    @csrf
    <h5>Rubric</h5>
    @foreach(($submission->answers ?? []) as $i => $ans)
        <div class="mb-3">
            <label>Q{{ $i+1 }} Score (1-5)</label>
            <input type="number" name="scores[{{ $i }}]" min="1" max="5" class="form-control" required>
        </div>
    @endforeach
    <div class="mb-3">
        <label>Reviewer Comments</label>
        <textarea name="reviewer_comments" class="form-control" rows="4"></textarea>
    </div>
    <div class="mb-3">
        <label>Overall Score</label>
        <input type="number" name="overall_score" min="1" max="5" class="form-control" required>
    </div>
    <div class="mb-3">
        <label>Pass/Fail</label>
        <select name="pass_fail" class="form-control" required>
            <option value="pass">Pass</option>
            <option value="fail">Fail</option>
        </select>
    </div>
    <button type="submit" class="btn btn-primary">Submit Review</button>
</form>
</div>
@endsection