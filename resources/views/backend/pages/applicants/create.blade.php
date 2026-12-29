@extends('backend.layouts.master-layout')

@section('title', 'Add Applicant')

@section('content')
<div class="container-fluid">
    <h4>Add Applicant</h4>
    <form method="POST" action="{{ route('admin.recruitment.applicants.store') }}">
        @csrf
        <div class="mb-3">
            <label>Name</label>
            <input type="text" name="name" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Email</label>
            <input type="email" name="email" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Phone</label>
            <input type="text" name="phone" class="form-control">
        </div>
        <div class="mb-3">
            <label>Position Applied</label>
            <select name="position_applied" class="form-control">
                @foreach(\App\Models\Applicant::JOB_ROLES as $role)
                    <option value="{{ $role }}">{{ $role }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-3">
            <label>Work Arrangement</label>
            <select name="work_arrangement" class="form-control">
                @foreach(\App\Models\Applicant::WORK_ARRANGEMENTS as $wa)
                    <option value="{{ $wa }}">{{ ucfirst($wa) }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-3">
            <label>Source</label>
            <input type="text" name="source" class="form-control" value="Manual">
        </div>
        <div class="mb-3">
            <label>Notes</label>
            <textarea name="notes" class="form-control"></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Save</button>
    </form>
</div>
@endsection