@extends('backend.layouts.master-layout')

@section('title', 'Interview Analytics')

@section('content')
<div class="container-fluid">
    <h4>Interview Analytics</h4>
    <p>Total submissions: {{ $total }}</p>
    <p>Passed: {{ $passed }}</p>
    <p>Failed: {{ $failed }}</p>
    <p>Avg score: {{ number_format($avg, 2) }}</p>
</div>
@endsection