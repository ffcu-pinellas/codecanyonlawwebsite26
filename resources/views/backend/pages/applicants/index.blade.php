@extends('backend.layouts.master-layout')

@section('title', 'Applicants')

@section('content')
<div class="container-fluid">
    <h4>Applicants</h4>
    <a href="{{ route('admin.recruitment.applicants.create') }}" class="btn btn-primary mb-3">+ Add Applicant</a>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Name</th><th>Email</th><th>Position</th><th>Work Arrangement</th><th>Status</th><th>Token</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($applicants as $a)
            <tr>
                <td>{{ $a->name }}</td>
                <td>{{ $a->email }}</td>
                <td>{{ $a->position_applied }}</td>
                <td>{{ $a->work_arrangement }}</td>
                <td>{{ $a->status }}</td>
                <td>
                    @if($a->token && !$a->token_revoked)
                        <span class="badge bg-success">Active</span>
                    @else
                        <span class="badge bg-secondary">None/Revoked</span>
                    @endif
                </td>
                <td>
                    <a href="{{ route('admin.recruitment.applicants.show', $a->id) }}" class="btn btn-sm btn-info">View</a>
                    <form method="POST" action="{{ route('admin.recruitment.applicants.send-link', $a->id) }}" style="display:inline">@csrf<button class="btn btn-sm btn-warning">Send Link</button></form>
                    <form method="POST" action="{{ route('admin.recruitment.applicants.revoke-link', $a->id) }}" style="display:inline">@csrf<button class="btn btn-sm btn-danger">Revoke</button></form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection