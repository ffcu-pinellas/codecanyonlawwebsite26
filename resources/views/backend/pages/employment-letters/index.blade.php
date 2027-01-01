@extends('backend.layouts.master-layout')

@section('title', 'Offer & Employment Letters')

@section('content')
<div id="wrapper-content">
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4" style="gap:10px;">
        <div>
            <h4 class="text-white mb-0"><i class="fas fa-file-signature text-warning mr-2"></i>Offer &amp; Employment Letters</h4>
            <small class="text-muted">Create, email, and track signed offer letters for applicants and staff.</small>
        </div>
        <button type="button" class="btn btn-warning font-weight-bold text-dark" data-toggle="modal" data-target="#newLetterModal">
            <i class="fas fa-plus mr-1"></i> Create Letter
        </button>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    @endif

    <div class="card bg-dark border-secondary shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-dark table-hover table-bordered mb-0">
                    <thead style="background:#1e293b;">
                        <tr>
                            <th>Title</th>
                            <th>Recipient</th>
                            <th>Status</th>
                            <th>Sent At</th>
                            <th>Signed At</th>
                            <th style="width:170px;" class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($letters as $letter)
                        @php
                            $badge = match($letter->status) {
                                'signed' => 'badge-success',
                                'sent' => 'badge-info',
                                'declined' => 'badge-danger',
                                default => 'badge-secondary',
                            };
                        @endphp
                        <tr>
                            <td class="font-weight-bold text-white">{{ $letter->title }}</td>
                            <td>
                                @if($letter->applicant)
                                    {{ $letter->applicant->name }} <span class="badge badge-warning text-dark">Applicant</span>
                                @elseif($letter->user)
                                    {{ $letter->user->name }} <span class="badge badge-info">Staff</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td><span class="badge {{ $badge }} text-uppercase">{{ $letter->status }}</span></td>
                            <td>{{ $letter->sent_at?->format('M d, Y h:i A') ?? '—' }}</td>
                            <td>
                                @if($letter->signed_at)
                                    <span class="text-success">{{ $letter->signed_at->format('M d, Y h:i A') }}</span>
                                    <div class="small text-muted">{{ $letter->signed_name }}</div>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-right" style="white-space:nowrap;">
                                @if($letter->status !== 'signed')
                                    <form action="{{ route('admin.employment-letters.send', $letter->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-info mr-1" title="Send Email"><i class="fas fa-paper-plane"></i></button>
                                    </form>
                                @endif
                                <form action="{{ route('admin.employment-letters.destroy', $letter->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this letter?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">No offer or employment letters yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</div>

<!-- Create Letter Modal -->
<div class="modal fade" id="newLetterModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <form method="POST" action="{{ route('admin.employment-letters.store') }}" class="modal-content bg-dark text-white border-secondary">
            @csrf
            <div class="modal-header border-secondary">
                <h5 class="modal-title">Create Offer / Employment Letter</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Applicant (optional)</label>
                        <select name="applicant_id" class="form-control bg-dark text-white border-secondary">
                            <option value="">— None —</option>
                            @foreach($applicants as $a)
                                <option value="{{ $a->id }}">{{ $a->name }} ({{ $a->email }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <label>Staff Member (optional)</label>
                        <select name="user_id" class="form-control bg-dark text-white border-secondary">
                            <option value="">— None —</option>
                            @foreach($staff as $u)
                                <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Use Template (auto-fills body below)</label>
                    <select name="template_id" id="offerTemplatePicker" class="form-control bg-dark text-white border-secondary">
                        <option value="">— Write custom letter —</option>
                        @foreach($templates as $tpl)
                            <option value="{{ $tpl->id }}" data-title="{{ $tpl->name }}" data-body="{{ $tpl->body }}">{{ $tpl->name }} ({{ $tpl->job_role ?: 'General' }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Letter Title</label>
                    <input type="text" name="title" id="offerLetterTitle" class="form-control bg-dark text-white border-secondary" placeholder="e.g. Offer of Employment — Staff Accountant" required>
                </div>
                <div class="form-group">
                    <label>Letter Body</label>
                    <textarea name="body" id="offerLetterBody" rows="8" class="form-control bg-dark text-white border-secondary" required placeholder="Write the offer terms, start date, compensation, and responsibilities..."></textarea>
                </div>
                <label class="d-inline-flex align-items-center mb-0" style="gap:8px;cursor:pointer;">
                    <input type="checkbox" name="send_email" value="1" checked style="width:17px;height:17px;accent-color:#eab308;">
                    <span>Email this letter to the recipient immediately</span>
                </label>
            </div>
            <div class="modal-footer border-secondary">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-warning font-weight-bold text-dark">Save Letter</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('page-script')
<script>
    var picker = document.getElementById('offerTemplatePicker');
    if (picker) {
        picker.addEventListener('change', function() {
            var opt = this.options[this.selectedIndex];
            if (!opt || !opt.value) return;
            var t = opt.getAttribute('data-title') || '';
            var b = opt.getAttribute('data-body') || '';
            if (t && !document.getElementById('offerLetterTitle').value) {
                document.getElementById('offerLetterTitle').value = t;
            }
            if (b) {
                document.getElementById('offerLetterBody').value = b;
            }
        });
    }
</script>
@endsection
