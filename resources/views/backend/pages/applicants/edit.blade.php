@extends('backend.layouts.master-layout')

@section('title', 'Edit Applicant')

@section('content')
<div id="wrapper-content">
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Edit Applicant</h4>
        <a href="{{ route('admin.recruitment.applicants.show', $applicant->id) }}" class="btn btn-secondary"><i class="fas fa-arrow-left mr-1"></i>Back</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.recruitment.applicants.update', $applicant->id) }}">
                @csrf
                @method('PUT')
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Name</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $applicant->name) }}" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email', $applicant->email) }}" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Phone</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone', $applicant->phone) }}">
                    </div>
                    <div class="form-group col-md-6">
                        <label>Position Applied</label>
                        <select name="position_applied" class="form-control">
                            @foreach(\App\Models\Applicant::JOB_ROLES as $role)
                                <option value="{{ $role }}" {{ old('position_applied', $applicant->position_applied) === $role ? 'selected' : '' }}>{{ $role }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Work Arrangement</label>
                        <select name="work_arrangement" class="form-control">
                            @foreach(\App\Models\Applicant::WORK_ARRANGEMENTS as $wa)
                                <option value="{{ $wa }}" {{ old('work_arrangement', $applicant->work_arrangement) === $wa ? 'selected' : '' }}>{{ ucfirst($wa) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <label>Source</label>
                        <input type="text" name="source" class="form-control" value="{{ old('source', $applicant->source) }}">
                    </div>
                </div>
                <div class="form-group">
                    <label>Interview</label>
                    <select name="interview_id" class="form-control">
                        <option value="">None</option>
                        @foreach($interviews as $iv)
                            <option value="{{ $iv->id }}" {{ old('interview_id', $applicant->interview_id) == $iv->id ? 'selected' : '' }}>{{ $iv->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes" class="form-control" rows="3">{{ old('notes', $applicant->notes) }}</textarea>
                </div>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </form>
        </div>
    </div>
</div>
</div>
@endsection
