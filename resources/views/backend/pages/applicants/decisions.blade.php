@extends('backend.layouts.master-layout')

@section('title', config('app.name', 'laravel').' | Decisions')

@section('content')
    <div id="wrapper-content">
        <div class="row">
            <div class="col">
                <nav class="breadcrumb justify-content-sm-start justify-content-center text-center text-light bg-dark">
                    <a class="breadcrumb-item text-white" href="{{ route('admin.dashboard') }}">{{__('Home')}}</a>
                    <a class="breadcrumb-item text-white" href="{{ route('admin.recruitment.index') }}">{{__('Recruitment')}}</a>
                    <span class="breadcrumb-item active">{{__('Decisions')}}</span>
                    <span class="breadcrumb-info" id="time"></span>
                </nav>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-3">
                {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show mb-3">
                {{ session('error') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
        @endif

        <div class="row mb-3">
            <div class="col-12">
                <div class="card card-dark bg-dark">
                    <div class="card-header">
                        <h6 class="card-title mb-0"><i class="fas fa-tasks mr-2"></i>{{ __('Applicant Decisions') }}</h6>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <a href="{{ route('admin.recruitment.index') }}" class="btn btn-sm btn-outline-light"><i class="fas fa-arrow-left mr-1"></i>{{ __('Back to Applicants') }}</a>
                            <span class="badge badge-secondary">{{ $applicants->count() }} {{ __('Decided') }}</span>
                        </div>

                        <ul class="nav nav-tabs mb-3">
                            <li class="nav-item">
                                <a class="nav-link active" href="#all" data-toggle="tab">{{ __('All') }}</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#approved" data-toggle="tab">{{ __('Approved') }}</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#not_selected" data-toggle="tab">{{ __('Not Selected') }}</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#on_hold" data-toggle="tab">{{ __('On Hold') }}</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#re_interview_requested" data-toggle="tab">{{ __('Re-interview') }}</a>
                            </li>
                        </ul>

                        <div class="tab-content">
                            <div class="tab-pane fade show active" id="all">
                                <div class="table-responsive">
                                    <table class="table table-hover table-bordered mb-0">
                                        <thead class="thead-light">
                                            <tr>
                                                <th>{{ __('Name') }}</th>
                                                <th>{{ __('Position') }}</th>
                                                <th>{{ __('Status') }}</th>
                                                <th>{{ __('Score') }}</th>
                                                <th>{{ __('Notes') }}</th>
                                                <th>{{ __('Decided At') }}</th>
                                                <th>{{ __('Decided By') }}</th>
                                                <th class="text-right">{{ __('Actions') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($applicants as $a)
                                                <tr>
                                                    <td>
                                                        <strong>{{ $a->name }}</strong>
                                                        <div class="text-muted small">{{ $a->email }}</div>
                                                    </td>
                                                    <td>{{ $a->position_applied ?: __('-') }}</td>
                                                    <td>
                                                        @php
                                                            $statusColors = [
                                                                'approved' => 'success',
                                                                'not_selected' => 'danger',
                                                                'on_hold' => 'secondary',
                                                                're_interview_requested' => 'warning',
                                                            ];
                                                            $statusColor = $statusColors[$a->status] ?? 'secondary';
                                                        @endphp
                                                        <span class="badge badge-{{ $statusColor }}">{{ ucfirst(str_replace('_', ' ', $a->status)) }}</span>
                                                    </td>
                                                    <td>
                                                        @if($a->score !== null)
                                                            <span class="badge badge-primary">{{ number_format($a->score, 0) }}%</span>
                                                        @else
                                                            <span class="text-muted small">-</span>
                                                        @endif
                                                    </td>
                                                    <td class="text-light small">{{ $a->decision_notes ?: __('-') }}</td>
                                                    <td>{{ $a->decided_at ? $a->decided_at->format('M d, Y h:i A') : __('-') }}</td>
                                                    <td>{{ $a->decidedBy ? $a->decidedBy->name : __('-') }}</td>
                                                    <td class="text-right" style="white-space:nowrap;">
                                                        <a href="{{ route('admin.recruitment.applicants.show', $a->id) }}" class="btn btn-xs btn-outline-info mr-1"><i class="fas fa-eye"></i> View</a>
                                                        @if($a->status === 'approved')
                                                            <a href="{{ route('admin.staff.create', ['applicant_id' => $a->id]) }}" class="btn btn-xs btn-success mr-1"><i class="fas fa-user-plus"></i> Create Staff</a>
                                                        @endif
                                                        <form action="{{ route('admin.recruitment.applicants.decide', $a->id) }}" method="POST" class="d-inline">
                                                            @csrf
                                                            <input type="hidden" name="decision" value="approved">
                                                            <button type="submit" class="btn btn-xs btn-outline-success" title="Approve"><i class="fas fa-check"></i></button>
                                                        </form>
                                                        <form action="{{ route('admin.recruitment.applicants.decide', $a->id) }}" method="POST" class="d-inline">
                                                            @csrf
                                                            <input type="hidden" name="decision" value="on_hold">
                                                            <button type="submit" class="btn btn-xs btn-outline-warning" title="Hold"><i class="fas fa-pause"></i></button>
                                                        </form>
                                                        <form action="{{ route('admin.recruitment.applicants.decide', $a->id) }}" method="POST" class="d-inline">
                                                            @csrf
                                                            <input type="hidden" name="decision" value="not_selected">
                                                            <button type="submit" class="btn btn-xs btn-outline-danger" title="Reject"><i class="fas fa-times"></i></button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="8" class="text-center text-muted py-4">{{ __('No decisions found.') }}</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            @foreach(['approved', 'not_selected', 'on_hold', 're_interview_requested'] as $status)
                                <div class="tab-pane fade" id="{{ $status }}">
                                    <div class="table-responsive">
                                        <table class="table table-hover table-bordered mb-0">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>{{ __('Name') }}</th>
                                                    <th>{{ __('Position') }}</th>
                                                    <th>{{ __('Score') }}</th>
                                                    <th>{{ __('Notes') }}</th>
                                                    <th>{{ __('Decided At') }}</th>
                                                    <th>{{ __('Decided By') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($applicants->where('status', $status) as $a)
                                                    <tr>
                                                        <td>
                                                            <strong>{{ $a->name }}</strong>
                                                            <div class="text-muted small">{{ $a->email }}</div>
                                                        </td>
                                                        <td>{{ $a->position_applied ?: __('-') }}</td>
                                                        <td>
                                                            @if($a->score !== null)
                                                                <span class="badge badge-primary">{{ number_format($a->score, 2) }}</span>
                                                            @else
                                                                <span class="text-muted small">-</span>
                                                            @endif
                                                        </td>
                                                        <td class="text-light small">{{ $a->decision_notes ?: __('-') }}</td>
                                                        <td>{{ $a->decided_at ? $a->decided_at->format('M d, Y h:i A') : __('-') }}</td>
                                                        <td>{{ $a->decidedBy ? $a->decidedBy->name : __('-') }}</td>
                                                    </tr>
                                                @endforeach
                                                @if($applicants->where('status', $status)->isEmpty())
                                                    <tr>
                                                        <td colspan="6" class="text-center text-muted py-4">{{ __('No decisions.') }}</td>
                                                    </tr>
                                                @endif
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
