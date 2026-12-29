@extends('backend.layouts.master-layout')

@section('title', 'Decisions')

@section('content')
<div class="container-fluid">
    <h4>Decisions</h4>
    <table class="table table-bordered">
        <thead><tr><th>Name</th><th>Position</th><th>Status</th><th>Score</th><th>Decided At</th></tr></thead>
        <tbody>
            @foreach($applicants as $a)
            <tr>
                <td>{{ $a->name }}</td>
                <td>{{ $a->position_applied }}</td>
                <td>{{ $a->status }}</td>
                <td>{{ $a->score }}</td>
                <td>{{ $a->decided_at }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection