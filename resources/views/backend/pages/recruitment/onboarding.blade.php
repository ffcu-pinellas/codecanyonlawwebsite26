@extends('backend.layouts.master-layout')

@section('title', 'Onboarding')

@section('content')
<div class="container-fluid">
    <h4>Onboarding (Approved Applicants)</h4>
    <table class="table table-bordered">
        <thead><tr><th>Name</th><th>Email</th><th>Portal Access</th><th>Enabled Modules</th></tr></thead>
        <tbody>
            @foreach($applicants as $a)
            <tr>
                <td>{{ $a->name }}</td>
                <td>{{ $a->email }}</td>
                <td>{{ $a->convertedUser?->portal_access ? 'Enabled' : 'Disabled' }}</td>
                <td>{{ implode(', ', $a->convertedUser?->getEnabledModules() ?? []) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection