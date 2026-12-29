@extends('backend.layouts.master-layout')

@section('title', 'Applicant Details')

@section('content')
<div class="container-fluid">
    <h4>{{ $applicant->name }}</h4>
    <p><strong>Email:</strong> {{ $applicant->email }}</p>
    <p><strong>Phone:</strong> {{ $applicant->phone }}</p>
    <p><strong>Position:</strong> {{ $applicant->position_applied }}</p>
    <p><strong>Work Arrangement:</strong> {{ $applicant->work_arrangement }}</p>
    <p><strong>Status:</strong> {{ $applicant->status }}</p>
    <p><strong>Score:</strong> {{ $applicant->score }}</p>
    <p><strong>Decision Notes:</strong> {{ $applicant->decision_notes }}</p>

    <form method="POST" action="{{ route('admin.recruitment.applicants.decide', $applicant->id) }}" class="mb-3">
        @csrf
        <select name="decision" class="form-control mb-2">
            <option value="approved">Approved</option>
            <option value="not_selected">Not Selected</option>
            <option value="on_hold">On Hold</option>
            <option value="re_interview_requested">Re-interview</option>
        </select>
        <input type="number" name="score" class="form-control mb-2" placeholder="Score">
        <textarea name="decision_notes" class="form-control mb-2" placeholder="Notes"></textarea>
        <button class="btn btn-primary">Save Decision</button>
    </form>

    <form method="POST" action="{{ route('admin.recruitment.applicants.convert', $applicant->id) }}" class="mb-3">
        @csrf
        <button class="btn btn-success">Convert to Staff</button>
    </form>
</div>
@endsection