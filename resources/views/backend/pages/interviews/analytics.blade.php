@extends('backend.layouts.master-layout')

@section('title', 'Interview Analytics')

@section('content')
<div class="container-fluid">
    <h4>Interview Analytics</h4>
    <p>Total submissions: {{ $total }}</p>
    <p>Passed: {{ $passed }}</p>
    <p>Failed: {{ $failed }}</p>
    <p>Avg score: {{ number_format($avg, 2) }}</p>

    <div style="margin-top: 20px;">
        @php
            $passed = (int) ($passed ?? 0);
            $failed = (int) ($failed ?? 0);
            $total  = (int) ($total ?? 0);
            $barMax = $total > 0 ? $total : 1;
        @endphp

        <div style="font-size: 13px; margin-bottom: 4px;">Passed: {{ $passed }} / {{ $total }}</div>
        <div style="background:#e2e8f0;border-radius:4px;height:20px;width:100%;overflow:hidden;">
            <div style="background:#22c55e;height:100%;width:{{ $passed > 0 ? round(($passed / $barMax) * 100) : 0 }}%;"></div>
        </div>

        <div style="font-size: 13px; margin-top: 10px; margin-bottom: 4px;">Failed: {{ $failed }} / {{ $total }}</div>
        <div style="background:#e2e8f0;border-radius:4px;height:20px;width:100%;overflow:hidden;">
            <div style="background:#ef4444;height:100%;width:{{ $failed > 0 ? round(($failed / $barMax) * 100) : 0 }}%;"></div>
        </div>

        <div style="font-size: 13px; margin-top: 10px; margin-bottom: 4px;">Total: {{ $total }}</div>
        <div style="background:#e2e8f0;border-radius:4px;height:20px;width:100%;overflow:hidden;">
            <div style="background:#3b82f6;height:100%;width:100%;"></div>
        </div>
    </div>
</div>
@endsection