@extends('backend.layouts.master-layout')

@section('title', config('app.name', 'laravel').' | Applicant Details')

@section('content')
    <div id="wrapper-content">
<div class="container-fluid">
<div class="row mb-3">
        <div class="col-12 text-right">
            <button type="button" class="btn btn-warning btn-sm text-dark font-weight-bold" data-toggle="modal" data-target="#uploadDocModal">
                <i class="fas fa-upload mr-1"></i> Upload Document to Staff Center
            </button>
        </div>
    </div>

    <!-- Upload Document Modal -->
    <div class="modal fade" id="uploadDocModal" tabindex="-1" role="dialog" aria-labelledby="uploadDocModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content bg-dark text-white">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title" id="uploadDocModalLabel">Upload Document to Staff Center</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <form action="{{ route('admin.recruitment.applicants.upload-document', $applicant->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <label class="text-light">File</label>
                            <input type="file" name="file" class="form-control-file text-white" required>
                        </div>
                        <div class="form-group">
                            <label class="text-light">Notes (optional)</label>
                            <textarea name="notes" class="form-control bg-dark text-white border-secondary" rows="2"></textarea>
                        </div>
                        @if(!$applicant->converted_user_id)
                            <small class="text-warning d-block">Applicant must be converted to a staff account for the document to appear in the staff document center.</small>
                        @endif
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning text-dark font-weight-bold">Upload</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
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

        @php
            $__hasSub = $applicant->submissions && $applicant->submissions->count() > 0;
            $__letters = \App\Models\EmploymentLetter::where('applicant_id', $applicant->id)->latest()->get();
            $__hasSignedOffer = $__letters->where('status', 'signed')->isNotEmpty();
            $__equipment = \App\Models\ItEquipment::where('applicant_id', $applicant->id)->orWhere('assigned_to', $applicant->converted_user_id ?: -1)->get();
            $__steps = [
                ['label' => 'Invited', 'done' => !empty($applicant->token)],
                ['label' => 'Assessment Done', 'done' => $__hasSub || in_array($applicant->status, ['interview_submitted','approved','on_hold'])],
                ['label' => 'Reviewed', 'done' => $applicant->score !== null],
                ['label' => 'Approved', 'done' => $applicant->status === 'approved'],
                ['label' => 'Offer Signed', 'done' => $__hasSignedOffer],
                ['label' => 'Staff Active', 'done' => !empty($applicant->converted_user_id)],
            ];
        @endphp
        <!-- Visual Pipeline Stepper -->
        <div class="row mb-3">
            <div class="col-12">
                <div class="card card-dark bg-dark p-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap:8px;">
                        @foreach($__steps as $idx => $st)
                            <div class="d-flex align-items-center" style="gap:6px;font-size:12.5px;">
                                <span class="badge badge-pill {{ $st['done'] ? 'badge-success' : 'badge-secondary' }}" style="width:22px;height:22px;display:inline-flex;align-items:center;justify-content:center;">
                                    @if($st['done'])<i class="fas fa-check" style="font-size:10px;"></i>@else{{ $idx + 1 }}@endif
                                </span>
                                <span class="{{ $st['done'] ? 'text-white font-weight-bold' : 'text-muted' }}">{{ $st['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Profile Card -->
        <div class="row mb-3">
            <div class="col-12">
                <div class="card card-dark bg-dark">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center" style="gap:8px;">
                        <h6 class="card-title mb-0"><i class="fas fa-user mr-2"></i>{{ __('Applicant Profile') }}</h6>
                        <div class="d-flex flex-wrap" style="gap:6px;">
                            <a href="{{ route('admin.recruitment.applicants.edit', $applicant->id) }}" class="btn btn-sm btn-outline-warning"><i class="fas fa-edit mr-1"></i>{{ __('Edit') }}</a>
                            <a href="{{ route('admin.staff.create', ['applicant_id' => $applicant->id]) }}" class="btn btn-sm btn-success"><i class="fas fa-user-plus mr-1"></i>{{ __('Create Staff Account (Prefilled)') }}</a>
                            <a href="{{ route('admin.recruitment.message-hub.index') }}" class="btn btn-sm btn-outline-info"><i class="fas fa-comments mr-1"></i>{{ __('Message Hub') }}</a>
                            <a href="{{ route('admin.recruitment.index') }}" class="btn btn-sm btn-outline-light"><i class="fas fa-arrow-left mr-1"></i>{{ __('Back') }}</a>
                        </div>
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
                                <div class="text-white">{{ $applicant->position_applied ?: __('Not specified') }}</div>
                            </div>
                            <div class="col-md-3 mb-2">
                                <p class="mb-1 font-weight-bold small text-muted">{{__('Work Arrangement')}}</p>
                                <div class="text-white">{{ ucfirst($applicant->work_arrangement ?: 'onsite') }}</div>
                            </div>
                            <div class="col-md-3 mb-2">
                                <p class="mb-1 font-weight-bold small text-muted">{{__('Status')}}</p>
                                <div class="text-white">
                                    @php
                                        $statusColors = [
                                            'under_review' => 'warning',
                                            'interview_pending' => 'info',
                                            'interview_submitted' => 'primary',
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
                                <div class="text-white">
                                    @if($applicant->score !== null)
                                        <span class="badge badge-primary">{{ number_format((float) $applicant->score, 0) }}%</span>
                                    @else
                                        <span class="text-muted small">Not scored</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="col-md-4 mb-2">
                                <p class="mb-1 font-weight-bold small text-muted">{{__('Email')}}</p>
                                <div class="text-white">{{ $applicant->email }}</div>
                            </div>
                            <div class="col-md-4 mb-2">
                                <p class="mb-1 font-weight-bold small text-muted">{{__('Phone')}}</p>
                                <div class="text-white">{{ $applicant->phone ?: __('Not provided') }}</div>
                            </div>
                            <div class="col-md-4 mb-2">
                                <p class="mb-1 font-weight-bold small text-muted">{{__('Source')}}</p>
                                <div class="text-white">{{ $applicant->source ?: 'Manual' }}</div>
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
                                                        <span class="badge badge-primary">{{ number_format((float) $s->score, 0) }}%</span>
                                                    @else
                                                        <span class="text-muted small">-</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($s->pass_fail === 'pass')
                                                        <span class="badge badge-success">{{ __('Pass') }}</span>
                                                    @elseif($s->pass_fail === 'fail')
                                                        <span class="badge badge-danger">{{ __('Fail') }}</span>
                                                    @else
                                                        <span class="badge badge-secondary">{{ __('Pending Review') }}</span>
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
                        <div class="mt-3 d-flex flex-wrap align-items-center" style="gap:8px;">
                            <a href="{{ route('admin.staff.create', ['applicant_id' => $applicant->id]) }}" class="btn btn-success btn-sm">
                                <i class="fas fa-user-plus mr-1"></i>{{ __('Create Staff Account (Prefilled)') }}
                            </a>
                            <form method="POST" action="{{ route('admin.recruitment.applicants.convert', $applicant->id) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-outline-success btn-sm" {{ $applicant->status !== 'approved' ? 'disabled' : '' }}><i class="fas fa-magic mr-1"></i>{{ __('Quick Auto-Convert') }}</button>
                            </form>
                            <span class="text-muted small">{{ $applicant->status !== 'approved' ? __('(Quick auto-convert requires Approved status; prefilled form works anytime.)') : '' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Offer Letters & IT Equipment Summary -->
        <div class="row mb-3">
            <div class="col-md-6 mb-3 mb-md-0">
                <div class="card card-dark bg-dark h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="card-title mb-0"><i class="fas fa-file-signature mr-2 text-warning"></i>{{ __('Offer Letters') }}</h6>
                        <a href="{{ route('admin.employment-letters.index') }}" class="btn btn-xs btn-outline-warning">{{ __('Manage') }}</a>
                    </div>
                    <div class="card-body">
                        @forelse($__letters as $lt)
                            <div class="d-flex justify-content-between align-items-center border-bottom border-secondary py-2">
                                <span class="text-white small">{{ $lt->title }}</span>
                                <span class="badge {{ $lt->status === 'signed' ? 'badge-success' : 'badge-info' }} text-uppercase">{{ $lt->status }}</span>
                            </div>
                        @empty
                            <div class="text-muted small">{{ __('No offer letters sent yet.') }}</div>
                        @endforelse
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card card-dark bg-dark h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="card-title mb-0"><i class="fas fa-laptop-code mr-2 text-warning"></i>{{ __('IT & Equipment') }}</h6>
                        <a href="{{ route('admin.it-equipment.index') }}" class="btn btn-xs btn-outline-warning">{{ __('Assign') }}</a>
                    </div>
                    <div class="card-body">
                        @forelse($__equipment as $eq)
                            <div class="d-flex justify-content-between align-items-center border-bottom border-secondary py-2">
                                <div>
                                    <span class="text-white small font-weight-bold">{{ $eq->name }}</span>
                                    @if($eq->tracking_number)<div class="small text-info">{{ $eq->carrier }} {{ $eq->tracking_number }}</div>@endif
                                </div>
                                <span class="badge badge-info text-uppercase">{{ str_replace('_', ' ', $eq->status) }}</span>
                            </div>
                        @empty
                            <div class="text-muted small">{{ __('No equipment assigned yet.') }}</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- Onboarding & Module Access -->
        <div class="row mb-3">
            <div class="col-12">
                <div class="card card-dark bg-dark">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="card-title mb-0"><i class="fas fa-sliders-h mr-2 text-warning"></i>{{ __('Onboarding & Module Access') }}</h6>
                        <a href="{{ route('admin.recruitment.onboarding.index') }}" class="btn btn-sm btn-outline-light"><i class="fas fa-cog mr-1"></i>{{ __('All Staff Modules') }}</a>
                    </div>
                    <div class="card-body">
                        @if($applicant->convertedUser)
                            @php
                                $uMods = $applicant->convertedUser->getEnabledModules();
                                $allMods = \App\Models\ModuleSetting::DEFAULT_MODULES;
                            @endphp
                            <form method="POST" action="{{ route('admin.recruitment.onboarding.staff-modules', $applicant->convertedUser->id) }}">
                                @csrf
                                <div class="d-flex flex-wrap mb-3" style="gap:10px;">
                                    @foreach($allMods as $mKey => $mMeta)
                                    <label class="d-inline-flex align-items-center mb-0 px-2 py-1 rounded" style="gap:6px;background:#1e293b;border:1px solid #334155;color:#e2e8f0;font-size:12.5px;cursor:pointer;">
                                        <input type="checkbox" name="modules[]" value="{{ $mKey }}"
                                               style="width:17px;height:17px;accent-color:#eab308;cursor:pointer;"
                                               {{ in_array($mKey, $uMods, true) ? 'checked' : '' }}>
                                        <span>{{ $mMeta['label'] }}</span>
                                    </label>
                                    @endforeach
                                </div>
                                <button type="submit" class="btn btn-warning btn-sm font-weight-bold text-dark">
                                    <i class="fas fa-save mr-1"></i>{{ __('Save Modules for ') . $applicant->name }}
                                </button>
                            </form>
                        @else
                            <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap:10px;">
                                <span class="text-muted small">{{ __('Once this applicant has a staff account, you can toggle their individual portal modules right here.') }}</span>
                                <a href="{{ route('admin.staff.create', ['applicant_id' => $applicant->id]) }}" class="btn btn-sm btn-success">
                                    <i class="fas fa-user-plus mr-1"></i>{{ __('Create Staff Account (Prefilled)') }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
    </div>
@endsection
