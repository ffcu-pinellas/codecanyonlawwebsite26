@extends('backend.layouts.master-layout')

@section('title', 'Add Applicant')

@section('content')
<div id="wrapper-content">
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Add Applicant</h4>
        <a href="{{ route('admin.recruitment.index') }}" class="btn btn-secondary"><i class="fas fa-arrow-left mr-1"></i>Back</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.recruitment.applicants.store') }}">
                @csrf
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Phone</label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                    <div class="form-group col-md-6">
                        <label>Position Applied</label>
                        <select name="position_applied" class="form-control">
                            @foreach(\App\Models\Applicant::JOB_ROLES as $role)
                                <option value="{{ $role }}">{{ $role }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Work Arrangement</label>
                        <select name="work_arrangement" class="form-control">
                            @foreach(\App\Models\Applicant::WORK_ARRANGEMENTS as $wa)
                                <option value="{{ $wa }}">{{ ucfirst($wa) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <label>Source</label>
                        <input type="text" name="source" class="form-control" value="Manual">
                    </div>
                </div>
                <div class="form-group">
                    <label>Interview</label>
                    <select name="interview_id" class="form-control">
                        <option value="">None</option>
                        @foreach($interviews as $iv)
                            <option value="{{ $iv->id }}">{{ $iv->title ?? $iv->id }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes" class="form-control" rows="3"></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Save</button>
            </form>
        </div>
    </div>
</div>
</div>
@endsection