@extends('backend.layouts.master-layout')

@section('title', 'Message Hub')

@section('page-css')
<style>
    .chat-bubble-sent {
        background: #007bff; color: #fff; padding: 8px 12px; border-radius: 10px;
        align-self: flex-end; max-width: 75%; margin: 4px 0; font-size: 13px;
    }
    .chat-bubble-received {
        background: #2f3136; color: #dcddde; padding: 8px 12px; border-radius: 10px;
        align-self: flex-start; max-width: 75%; margin: 4px 0; border: 1px solid #3f4248; font-size: 13px;
    }
    .chat-status { font-size: 0.6rem; margin-left: 6px; white-space: nowrap; }
    .thread-item { cursor: pointer; }
    .thread-item:hover { background: #2a2d32 !important; }
</style>
@endsection

@section('content')
<div id="wrapper-content">
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h4 class="text-white mb-0">Message Hub (HR / IT / Payroll)</h4>
        <div class="custom-control custom-switch text-white">
            <input type="checkbox" class="custom-control-input" id="hubMyReceiptsToggle" {{ (auth()->user()?->read_receipts_enabled ?? true) ? 'checked' : '' }}>
            <label class="custom-control-label small" for="hubMyReceiptsToggle">Show read receipts</label>
        </div>
    </div>
    <ul class="nav nav-tabs mb-4" id="messageTabs" role="tablist">
        <li class="nav-item">
            <a class="nav-link active" id="tab-link-hr" data-toggle="tab" href="#tab-hr" role="tab" aria-controls="tab-hr" aria-selected="true">
                <i class="fas fa-user-tie text-warning mr-1"></i> HR
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="tab-link-it" data-toggle="tab" href="#tab-it" role="tab" aria-controls="tab-it" aria-selected="false">
                <i class="fas fa-laptop-code text-warning mr-1"></i> IT
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="tab-link-payroll" data-toggle="tab" href="#tab-payroll" role="tab" aria-controls="tab-payroll" aria-selected="false">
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
    function closeThreadView(dept) {
        document.getElementById('thread-title-' + dept).innerText = dept.toUpperCase() + ' Thread';
        document.getElementById('thread-reply-id-' + dept).value = '';
        document.getElementById('thread-reply-btn-' + dept).disabled = true;
        document.getElementById('thread-messages-' + dept).innerHTML = '<div class="text-muted text-center py-5">Select a thread to view messages</div>';
    }

    var hubReceiptToggle = document.getElementById('hubMyReceiptsToggle');
    if (hubReceiptToggle) {
        hubReceiptToggle.addEventListener('change', function() {
            fetch("{{ route('admin.staff.receipts.toggle') }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            }).catch(function() {});
        });
    }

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

            fetch("{{ route('admin.message-hub.threads.messages', '__ID__') }}".replace('__ID__', id), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(r => r.json())
            .then(data => {
                if (!data.success) {
                    box.innerHTML = '<div class="text-danger text-center py-4">Failed to load messages.</div>';
                    return;
                }
                var html = '';
                if (data.messages.length === 0) {
                    html = '<div class="text-muted text-center py-5">No messages yet.</div>';
                } else {
                    data.messages.forEach(function(m) {
                        var isMine = m.is_sent;
                        var bubbleClass = isMine ? 'chat-bubble-sent align-self-end' : 'chat-bubble-received align-self-start';
                        var timeColor = isMine ? 'rgba(255,255,255,0.7)' : '#a5b4fc';
                        var status = '';
                        if (isMine && m.read_at) {
                            status = '<span class="chat-status" style="font-size:0.6rem;margin-left:6px;"><i class="fas fa-check-double text-info"></i> Read</span>';
                        } else if (isMine) {
                            status = '<span class="chat-status" style="font-size:0.6rem;margin-left:6px;"><i class="fas fa-check"></i> Delivered</span>';
                        }
                        var fileHtml = '';
                        if (m.file) {
                            fileHtml = '<div class="mt-1"><a href="' + m.file + '" target="_blank" class="text-warning font-weight-bold small text-decoration-none"><i class="fas fa-file-alt mr-1"></i> ' + (m.file_name || 'Attached Document') + '</a></div>';
                        }
                        html += '<div class="chat-bubble ' + bubbleClass + '" style="max-width:75%;margin-bottom:8px;">' +
                            (m.message ? '<div style="word-wrap:break-word;">' + m.message + '</div>' : '') +
                            fileHtml +
                            '<div style="font-size:0.65rem;color:' + timeColor + ';margin-top:4px;">' + m.created_at + status + '</div>' +
                            '</div>';
                    });
                }
                box.innerHTML = html;
                box.scrollTop = box.scrollHeight;
            })
            .catch(function() {
                box.innerHTML = '<div class="text-danger text-center py-4">Error loading messages.</div>';
            });
        });
    });

    // Explicit tab switching for Message Hub (Bootstrap 4 compat)
    document.querySelectorAll('#messageTabs .nav-link').forEach(function(link) {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            var target = this.getAttribute('href');
            if (!target) return;
            
            // Remove active from all links and panes
            document.querySelectorAll('#messageTabs .nav-link').forEach(function(l) {
                l.classList.remove('active');
            });
            document.querySelectorAll('#messageTabsContent .tab-pane').forEach(function(p) {
                p.classList.remove('show', 'active');
            });
            
            // Add active to clicked link and target pane
            this.classList.add('active');
            var pane = document.querySelector(target);
            if (pane) {
                pane.classList.add('show', 'active');
            }
        });
    });
</script>
@endsection
