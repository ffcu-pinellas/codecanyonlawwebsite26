@extends('backend.layouts.master-layout')

@section('title', config('app.name', 'laravel').' | Applicant Details')

@section('content')
    <div id="wrapper-content">
        <div class="row">
            <div class="col">
                <nav class="breadcrumb justify-content-sm-start justify-content-center text-center text-light bg-dark">
                    <a class="breadcrumb-item text-white" href="{{ route('admin.dashboard') }}">{{__('Home')}}</a>
                    <a class="breadcrumb-item text-white" href="{{ route('admin.recruitment.index') }}">{{__('Recruitment')}}</a>
                    <span class="breadcrumb-item active">{{__('Applicant Details')}}</span>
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

        <!-- Profile Card -->
        <div class="row mb-3">
            <div class="col-12">
                <div class="card card-dark bg-dark">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="card-title mb-0"><i class="fas fa-user mr-2"></i>{{ __('Applicant Profile') }}</h6>
                        <a href="{{ route('admin.recruitment.index') }}" class="btn btn-sm btn-outline-light"><i class="fas fa-arrow-left mr-1"></i>{{ __('Back to Applicants') }}</a>
                    </div>
                    <div class="card-body">
                        <div class="row align-items-center mb-3">
                            <div class="col-auto">
                                <div class="avatar avatar-xl bg-info"><i class="fas fa-user text-white"></i></div>
                            </div>
                            <div class="col">
                                <h5 class="mb-1">{{ $applicant->name }}</h5>
                                <p class="text-muted small mb-0">{{ $applicant->email }}</p>
                            </div>
                        </div>
                        <div class="form-row mb-3">
                            <div class="col-md-3 mb-2">
                                <p class="mb-1 font-weight-bold small text-muted">{{__('Position')}}</p>
                                <div class="text-dark">{{ $applicant->position_applied ?: __('Not specified') }}</div>
                            </div>
                            <div class="col-md-3 mb-2">
                                <p class="mb-1 font-weight-bold small text-muted">{{__('Work Arrangement')}}</p>
                                <div class="text-dark">{{ ucfirst($applicant->work_arrangement ?: 'onsite') }}</div>
                            </div>
                            <div class="col-md-3 mb-2">
                                <p class="mb-1 font-weight-bold small text-muted">{{__('Status')}}</p>
                                <div class="text-dark">
                                    @php
                                        $statusColors = [
                                            'under_review' => 'warning',
                                            'interview_pending' => 'info',
                                            'approved' => 'success',
                                            'not_selected' => 'danger',
                                            'on_hold' => 'secondary',
                                            're_interview_requested' => 'warning',
                                        ];
                                        $statusColor = $statusColors[$applicant->status] ?? 'secondary';
                                    @endphp
                                    <span class="badge badge-{{ $statusColor }}">{{ ucfirst(str_replace('_', ' ', $applicant->status)) }}</span>
                                </div>
                            </div>
                            <div class="col-md-3 mb-2">
                                <p class="mb-1 font-weight-bold small text-muted">{{__('Score')}}</p>
                                <div class="text-dark">
                                    @if($applicant->score !== null)
                                        <span class="badge badge-primary">{{ number_format($applicant->score, 2) }}</span>
                                    @else
                                        <span class="text-muted small">Not scored</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="col-md-4 mb-2">
                                <p class="mb-1 font-weight-bold small text-muted">{{__('Email')}}</p>
                                <div class="text-dark">{{ $applicant->email }}</div>
                            </div>
                            <div class="col-md-4 mb-2">
                                <p class="mb-1 font-weight-bold small text-muted">{{__('Phone')}}</p>
                                <div class="text-dark">{{ $applicant->phone ?: __('Not provided') }}</div>
                            </div>
                            <div class="col-md-4 mb-2">
                                <p class="mb-1 font-weight-bold small text-muted">{{__('Source')}}</p>
                                <div class="text-dark">{{ $applicant->source ?: 'Manual' }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Interview Results -->
        <div class="row mb-3">
            <div class="col-12">
                <div class="card card-dark bg-dark">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="card-title mb-0"><i class="fas fa-clipboard-list mr-2"></i>{{ __('Interview Results') }}</h6>
                        <a href="{{ route('admin.recruitment.interviews.index') }}" class="btn btn-sm btn-outline-light"><i class="fas fa-external-link-alt mr-1"></i>{{ __('Open Interviews') }}</a>
                    </div>
                    <div class="card-body">
                        @if(!$applicant->interview)
                            <div class="alert alert-info mb-0">{{ __('No interview assigned to this applicant.') }}</div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>{{ __('Interview') }}</th>
                                            <th>{{ __('Score') }}</th>
                                            <th>{{ __('Result') }}</th>
                                            <th>{{ __('Submitted At') }}</th>
                                            <th>{{ __('Notes') }}</th>
                                            <th>{{ __('Reviewed By') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($applicant->submissions as $s)
                                            <tr>
                                                <td>
                                                    <a href="{{ route('admin.recruitment.interviews.review', $s->id) }}" class="text-dark">{{ $s->interview->title ?: __('Untitled') }}</a>
                                                </td>
                                                <td>
                                                    @if($s->score !== null)
                                                        <span class="badge badge-primary">{{ number_format($s->score, 2) }}</span>
                                                    @else
                                                        <span class="text-muted small">-</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($s->pass_fail !== null)
                                                        <span class="badge badge-{{ $s->pass_fail ? 'success' : 'danger' }}">{{ $s->pass_fail ? __('Pass') : __('Fail') }}</span>
                                                    @else
                                                        <span class="badge badge-secondary">{{ __('Pending') }}</span>
                                                    @endif
                                                </td>
                                                <td>{{ $s->submitted_at ? $s->submitted_at->format('M d, Y h:i A') : __('-') }}</td>
                                                <td class="text-dark small">{{ $s->reviewer_notes ?: __('-') }}</td>
                                                <td>{{ $s->reviewedBy ? $s->reviewedBy->name : __('-') }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center text-muted py-4">{{ __('No interview submissions found.') }}</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Decision Form -->
        <div class="row mb-3">
            <div class="col-12">
                <div class="card card-dark bg-dark">
                    <div class="card-header">
                        <h6 class="card-title mb-0"><i class="fas fa-gavel mr-2"></i>{{ __('Decision Form') }}</h6>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.recruitment.applicants.decide', $applicant->id) }}" class="form-row align-items-end">
                            @csrf
                            <div class="col-md-3 mb-2">
                                <label class="font-weight-bold small text-dark">{{ __('Decision') }}</label>
                                <select name="decision" class="form-control form-control-sm">
                                    <option value="approved">{{ __('Approved') }}</option>
                                    <option value="not_selected">{{ __('Not Selected') }}</option>
                                    <option value="on_hold">{{ __('On Hold') }}</option>
                                    <option value="re_interview_requested">{{ __('Re-interview') }}</option>
                                </select>
                            </div>
                            <div class="col-md-2 mb-2">
                                <label class="font-weight-bold small text-dark">{{ __('Score (0-100)') }}</label>
                                <input type="number" name="score" class="form-control form-control-sm" placeholder="Score" step="0.01" min="0" max="100" value="{{ old('score', $applicant->score) }}">
                            </div>
                            <div class="col-md-5 mb-2">
                                <label class="font-weight-bold small text-dark">{{ __('Decision Notes') }}</label>
                                <textarea name="decision_notes" class="form-control form-control-sm" rows="2" placeholder="Notes...">{{ old('decision_notes', $applicant->decision_notes) }}</textarea>
                            </div>
                            <div class="col-md-2 mb-2">
                                <button type="submit" class="btn btn-primary btn-block">{{ __('Save Decision') }}</button>
                            </div>
                        </form>

                        @if($applicant->decided_at)
                            <div class="mt-3 p-3 border rounded bg-light text-dark">
                                <p class="mb-1 font-weight-bold small">{{ __('Last Decision') }}</p>
                                <div class="text-dark">{{ ucfirst(str_replace('_', ' ', $applicant->status)) }}</div>
                                <p class="mb-1 font-weight-bold small">{{ __('Decided At') }}</p>
                                <div class="text-dark">{{ $applicant->decided_at->format('M d, Y h:i A') }}</div>
                                <p class="mb-1 font-weight-bold small">{{ __('Decided By') }}</p>
                                <div class="text-dark">{{ $applicant->decidedBy ? $applicant->decidedBy->name : __('Unknown') }}</div>
                                @if($applicant->decision_notes)
                                    <p class="mb-1 font-weight-bold small">{{ __('Notes') }}</p>
                                    <div class="text-dark">{{ $applicant->decision_notes }}</div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Token Actions -->
        <div class="row mb-3">
            <div class="col-12">
                <div class="card card-dark bg-dark">
                    <div class="card-header">
                        <h6 class="card-title mb-0"><i class="fas fa-key mr-2"></i>{{ __('Token Actions') }}</h6>
                    </div>
                    <div class="card-body">
                        <div class="row align-items-center mb-3">
                            <div class="col-md-4">
                                <p class="mb-1 font-weight-bold small text-muted">{{__('Token')}}</p>
                                <div class="input-group mb-2">
                                    <input type="text" class="form-control form-control-sm" value="{{ $applicant->token ?: 'None' }}" readonly>
                                    <div class="input-group-append">
                                        <span class="input-group-text bg-light text-dark">
                                            @if($applicant->isTokenValid())
                                                <span class="badge badge-success">{{ __('Valid') }}</span>
                                            @elseif($applicant->token_revoked)
                                                <span class="badge badge-danger">{{ __('Revoked') }}</span>
                                            @elseif($applicant->token_expires_at && $applicant->token_expires_at->isPast())
                                                <span class="badge badge-warning">{{ __('Expired') }}</span>
                                            @else
                                                <span class="badge badge-secondary">{{ __('None') }}</span>
                                            @endif
                                        </span>
                                    </div>
                                </div>
                                <p class="mb-0 font-weight-bold small text-muted">{{__('Expires At')}}</p>
                                <div class="text-dark small">{{ $applicant->token_expires_at ? $applicant->token_expires_at->format('M d, Y h:i A') : __('-') }}</div>
                            </div>
                            <div class="col-md-8">
                                <div class="d-flex flex-wrap gap-2">
                                    @if(!$applicant->isTokenValid() || $applicant->token_revoked)
                                        <form method="POST" action="{{ route('admin.recruitment.applicants.send-link', $applicant->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-warning btn-sm"><i class="fas fa-paper-plane mr-1"></i>{{ __('Send Link') }}</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.recruitment.applicants.revoke-link', $applicant->id) }}" class="d-inline" onsubmit="return confirm('{{ __('Revoke this applicant\'s status link?') }}');">
                                            @csrf
                                            <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-ban mr-1"></i>{{ __('Revoke Link') }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.recruitment.applicants.extend-link', $applicant->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-info btn-sm"><i class="fas fa-clock mr-1"></i>{{ __('Extend 48h') }}</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="mt-3">
                            <form method="POST" action="{{ route('admin.recruitment.applicants.convert', $applicant->id) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-success btn-sm" {{ $applicant->status !== 'approved' ? 'disabled' : '' }}><i class="fas fa-user-plus mr-1"></i>{{ __('Convert to Staff') }}</button>
                            </form>
                            <span class="ml-2 text-muted small">{{ $applicant->status !== 'approved' ? __('Only approved applicants can be converted.') : '' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
