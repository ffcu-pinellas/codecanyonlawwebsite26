@extends('backend.layouts.master-layout')

@section('title', 'Interview Analytics')

@section('page-css')
<style>
    .interview-shell .card {
        border-radius: .75rem;
        overflow: hidden;
    }
    .interview-shell .card-header {
        background-color: #fff;
        border-bottom: 1px solid #e9ecef;
        font-weight: 700;
    }
    .interview-shell .metric-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }
    .interview-shell .metric-icon.primary { background: #e8f0fe; color: #1d4ed8; }
    .interview-shell .metric-icon.success { background: #dcfce7; color: #15803d; }
    .interview-shell .metric-icon.danger { background: #fee2e2; color: #b91c1c; }
    .interview-shell .metric-icon.warning { background: #fef3c7; color: #b45309; }
    .interview-shell .stat-value {
        font-size: 1.65rem;
        font-weight: 700;
        line-height: 1.1;
    }
    .interview-shell .stat-label {
        font-size: .72rem;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #64748b;
    }
    .interview-shell .chart-shell {
        position: relative;
        height: 280px;
        width: 100%;
    }
    .interview-shell .chart-placeholder {
        height: 280px;
        border: 1.5px dashed #cbd5e1;
        border-radius: .5rem;
        background: #f8fafc;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 1.5rem;
        color: #64748b;
    }
    .interview-shell .chart-placeholder i {
        font-size: 2rem;
        margin-bottom: .5rem;
        color: #94a3b8;
    }
    .interview-shell .progress {
        height: 12px;
        border-radius: 999px;
        background-color: #e9ecef;
    }
    .interview-shell .progress-bar {
        border-radius: 999px;
    }
</style>
@endsection

@section('content')
<div id="wrapper-content">
<div class="container-fluid interview-shell">
    @php
        $passed = (int) $passed;
        $failed = (int) $failed;
        $total = (int) $total;
        $avg = (float) ($avg ?? 0);
        $other = max(0, $total - $passed - $failed);
        $passRate = $total > 0 ? round(($passed / $total) * 100, 1) : 0;
        $scoreRate = $avg > 0 ? round(min($avg, 5) / 5 * 100, 1) : 0;
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-1">Interview Analytics</h4>
            <p class="text-muted mb-0 small">A summary of interview submissions and outcomes.</p>
        </div>
        <a href="{{ route('admin.recruitment.interviews.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left mr-1"></i> Back to Interviews
        </a>
    </div>

    <div class="row mb-3">
        <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center">
                    <div class="metric-icon primary"><i class="fas fa-paper-plane"></i></div>
                    <div class="ml-3">
                        <div class="stat-label">Total Submissions</div>
                        <div class="stat-value">{{ $total }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center">
                    <div class="metric-icon success"><i class="fas fa-check-circle"></i></div>
                    <div class="ml-3">
                        <div class="stat-label">Passed</div>
                        <div class="stat-value">{{ $passed }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center">
                    <div class="metric-icon danger"><i class="fas fa-times-circle"></i></div>
                    <div class="ml-3">
                        <div class="stat-label">Failed</div>
                        <div class="stat-value">{{ $failed }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center">
                    <div class="metric-icon warning"><i class="fas fa-chart-line"></i></div>
                    <div class="ml-3">
                        <div class="stat-label">Average Score</div>
                        <div class="stat-value">{{ number_format($avg, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-5 mb-3">
            <div class="card shadow-sm h-100">
                <div class="card-header">Outcome Split</div>
                <div class="card-body">
                    <div class="chart-shell">
                        <canvas id="interviewOutcomeChart"></canvas>
                    </div>
                    <div class="text-center small text-muted mt-2">
                        Passed {{ $passed }} &middot; Failed {{ $failed }} &middot; Other / Pending {{ $other }}
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7 mb-3">
            <div class="card shadow-sm h-100">
                <div class="card-header">Pass Rate</div>
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-end mb-2">
                        <div>
                            <div class="stat-label">Pass Rate</div>
                            <div class="stat-value">{{ $passRate }}%</div>
                        </div>
                        <div class="text-right small text-muted">
                            {{ $passed }} of {{ $total }} submissions
                        </div>
                    </div>

                    <div class="progress mb-3">
                        <div class="progress-bar bg-success"
                             role="progressbar"
                             style="width: {{ $passRate }}%;"
                             aria-valuenow="{{ $passRate }}"
                             aria-valuemin="0"
                             aria-valuemax="100"></div>
                    </div>

                    <div class="row text-center">
                        <div class="col-6">
                            <div class="small text-muted">Passed</div>
                            <div class="font-weight-bold">{{ $passed }}</div>
                        </div>
                        <div class="col-6">
                            <div class="small text-muted">Failed</div>
                            <div class="font-weight-bold">{{ $failed }}</div>
                        </div>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-label">Average Score</div>
                            <div class="font-weight-bold">{{ number_format($avg, 2) }} <small class="text-muted font-weight-normal">/ 5</small></div>
                        </div>
                        <div class="text-right">
                            <div class="stat-label">Score Progress</div>
                            <div class="font-weight-bold">{{ $scoreRate }}%</div>
                        </div>
                    </div>
                    <div class="progress mt-2">
                        <div class="progress-bar bg-info"
                             role="progressbar"
                             style="width: {{ $scoreRate }}%;"
                             aria-valuenow="{{ $scoreRate }}"
                             aria-valuemin="0"
                             aria-valuemax="100"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-5 mb-3">
            <div class="card shadow-sm h-100">
                <div class="card-header">Outcome Counts</div>
                <div class="card-body">
                    <div class="chart-shell">
                        <canvas id="interviewOutcomeBarChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7 mb-3">
            <div class="card shadow-sm h-100">
                <div class="card-header">Trend Placeholder</div>
                <div class="card-body">
                    <div class="chart-placeholder">
                        <i class="fas fa-chart-area"></i>
                        <div class="font-weight-bold">Trend chart not available yet</div>
                        <p class="mb-0 small">
                            This area is ready for a time-series view of submissions and outcomes.
                            The current analytics payload only provides aggregate totals.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
@endsection

@section('page-script')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof Chart === 'undefined') return;

        const labels = @json(['Passed', 'Failed', 'Other / Pending']);
        const data = @json([(int) $passed, (int) $failed, (int) $other]);

        const outcomeCanvas = document.getElementById('interviewOutcomeChart');
        if (outcomeCanvas) {
            new Chart(outcomeCanvas, {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: data,
                        backgroundColor: ['#28a745', '#dc3545', '#6c757d'],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    return context.label + ': ' + context.parsed;
                                }
                            }
                        }
                    }
                }
            });
        }

        const barCanvas = document.getElementById('interviewOutcomeBarChart');
        if (barCanvas) {
            new Chart(barCanvas, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Submissions',
                        data: data,
                        backgroundColor: ['#28a745', '#dc3545', '#6c757d'],
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0 }
                        }
                    }
                }
            });
        }
    });
</script>
@endsection
