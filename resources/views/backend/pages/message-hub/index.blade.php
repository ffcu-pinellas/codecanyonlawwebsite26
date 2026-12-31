@extends('backend.layouts.master-layout')

@section('title', 'Message Hub')

@section('content')
<div id="wrapper-content">
<div class="container-fluid">
    <h4 class="text-white mb-4">Message Hub (HR / IT / Payroll)</h4>
    <ul class="nav nav-tabs mb-4" id="messageTabs" role="tablist">
        <li class="nav-item">
            <a class="nav-link active" id="tab-hr" data-toggle="tab" href="#tab-hr" role="tab" aria-controls="tab-hr" aria-selected="true">
                <i class="fas fa-user-tie text-warning mr-1"></i> HR
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="tab-it" data-toggle="tab" href="#tab-it" role="tab" aria-controls="tab-it" aria-selected="false">
                <i class="fas fa-laptop-code text-warning mr-1"></i> IT
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="tab-payroll" data-toggle="tab" href="#tab-payroll" role="tab" aria-controls="tab-payroll" aria-selected="false">
                <i class="fas fa-money-bill-wave text-warning mr-1"></i> Payroll
            </a>
        </li>
    </ul>

    <div class="tab-content" id="messageTabsContent">
        @php
            $departments = ['hr' => 'HR', 'it' => 'IT', 'payroll' => 'Payroll'];
            $threads = $threads ?? collect();
        @endphp
        @foreach($departments as $dept => $label)
        @php
            $deptThreads = $threads->where('department', $dept);
        @endphp
        <div class="tab-pane fade {{ $dept === 'hr' ? 'show active' : '' }} row" id="tab-{{ $dept }}" role="tabpanel" aria-labelledby="tab-{{ $dept }}">
            <div class="col-md-4">
                <div class="card bg-dark border-secondary h-100">
                    <div class="card-header bg-dark text-white border-secondary">
                        <h6 class="mb-0">{{ $label }} Threads</h6>
                    </div>
                    <div class="card-body p-2 list-group list-group-flush">
                        @forelse($deptThreads as $t)
                        <a href="#" class="list-group-item list-group-item-action bg-dark text-white border-secondary thread-item" data-thread="{{ $t->id }}" data-dept="{{ $dept }}" data-subject="{{ $t->subject ?? ('Thread #' . $t->id) }}" data-preview="{{ $t->preview ?? '' }}">
                            <div class="d-flex w-100 justify-content-between align-items-center">
                                <h6 class="mb-1 text-truncate" style="max-width:170px;">{{ $t->subject ?? ('Thread #' . $t->id) }}</h6>
                                <small class="text-muted">{{ $t->updated_at ?? '' }}</small>
                            </div>
                            <p class="mb-0 text-truncate small text-muted">{{ $t->preview ?? '' }}</p>
                        </a>
                        @empty
                        <div class="list-group-item bg-dark text-muted text-center p-3">No threads</div>
                        @endforelse
                    </div>
                    <div class="card-footer bg-dark border-secondary">
                        <form method="POST" action="{{ route('admin.message-hub.send') }}" class="d-flex align-items-center">
                            @csrf
                            <input type="hidden" name="department" value="{{ $dept }}">
                            <select name="recipient_id" class="form-control form-control-sm mr-2" style="width:130px;">
                                @foreach($staff as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                @endforeach
                            </select>
                            <textarea name="message" class="form-control form-control-sm mr-2 flex-fill" rows="1" placeholder="New {{ $label }} thread..." required></textarea>
                            <button class="btn btn-warning btn-sm text-dark font-weight-bold">Send</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="card bg-dark border-secondary h-100">
                    <div class="card-header bg-dark text-white border-secondary d-flex justify-content-between align-items-center">
                        <h6 class="mb-0" id="thread-title-{{ $dept }}">{{ $label }} Thread</h6>
                        <button class="btn btn-sm btn-outline-secondary text-light" onclick="closeThreadView('{{ $dept }}')">Close</button>
                    </div>
                    <div class="card-body p-0">
                        <div class="p-3 bg-dark" id="thread-messages-{{ $dept }}" style="min-height:320px;max-height:560px;overflow-y:auto;">
                            <div class="text-muted text-center py-5">Select a thread to view messages</div>
                        </div>
                    </div>
                    <div class="card-footer bg-dark border-secondary">
                        <form method="POST" action="{{ route('admin.message-hub.send') }}" class="d-flex align-items-center">
                            @csrf
                            <input type="hidden" name="department" value="{{ $dept }}">
                            <input type="hidden" name="thread_id" id="thread-reply-id-{{ $dept }}">
                            <select name="recipient_id" class="form-control form-control-sm mr-2" style="width:130px;">
                                @foreach($staff as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                @endforeach
                            </select>
                            <textarea name="message" id="thread-reply-msg-{{ $dept }}" class="form-control form-control-sm mr-2 flex-fill" rows="1" placeholder="Reply..." required></textarea>
                            <button class="btn btn-warning btn-sm text-dark font-weight-bold" id="thread-reply-btn-{{ $dept }}" disabled>Reply</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</div>
</div>
@endsection

@section('page-script')
<script>
    document.querySelectorAll('.thread-item').forEach(function (item) {
        item.addEventListener('click', function (e) {
            e.preventDefault();
            var dept = this.getAttribute('data-dept');
            var id = this.getAttribute('data-thread');
            var subject = this.getAttribute('data-subject');
            document.getElementById('thread-title-' + dept).innerText = subject;
            document.getElementById('thread-reply-id-' + dept).value = id;
            document.getElementById('thread-reply-btn-' + dept).disabled = false;
            var box = document.getElementById('thread-messages-' + dept);
            box.innerHTML = '<div class="text-muted text-center py-4">Loading messages...</div>';
        });
    });
    function closeThreadView(dept) {
        document.getElementById('thread-title-' + dept).innerText = dept.toUpperCase() + ' Thread';
        document.getElementById('thread-reply-id-' + dept).value = '';
        document.getElementById('thread-reply-btn-' + dept).disabled = true;
        document.getElementById('thread-messages-' + dept).innerHTML = '<div class="text-muted text-center py-5">Select a thread to view messages</div>';
    }
</script>
@endsection
