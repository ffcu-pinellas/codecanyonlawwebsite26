@extends('backend.layouts.master-layout')

@section('title', 'Interviews')

@section('content')
<div class="container-fluid">
    <h4>Interview Templates</h4>
    <ul>
        @foreach($templates as $t)
            <li>{{ $t->title }} ({{ $t->role_target }}) - {{ $t->stage }}</li>
        @endforeach
    </ul>
    <h4 class="mt-4">Interviews</h4>
    <table class="table table-bordered">
        <thead><tr><th>Title</th><th>Template</th><th>Submissions</th></tr></thead>
        <tbody>
            @foreach($interviews as $iv)
            <tr>
                <td>{{ $iv->title }}</td>
                <td>{{ $iv->template?->title }}</td>
                <td>{{ $iv->submissions->count() }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection