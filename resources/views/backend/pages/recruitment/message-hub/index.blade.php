@extends('backend.layouts.master-layout')

@section('title', 'Recruitment Message Hub')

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
    .chat-status { font-size: 0.65rem; margin-left: 6px; white-space: nowrap; }
    .thread-item { cursor: pointer; }
    .thread-item:hover, .thread-item.active { background: #2a2d32 !important; border-left: 3px solid #fecc56 !important; }
    .msg-stream { display: flex; flex-direction: column; min-height: 320px; max-height: 560px; overflow-y: auto; }
</style>
@endsection

@section('content')
<div id="wrapper-content">
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap:10px;">
        <div>
            <h4 class="text-white mb-0"><i class="fas fa-comments text-warning mr-2"></i>Recruitment Message Hub (HR / IT / Payroll)</h4>
            <small class="text-muted">Manage department conversations with applicants, interns, and newly onboarded staff.</small>
        </div>
        <div class="d-flex align-items-center" style="gap:10px;">
            <label class="d-inline-flex align-items-center mb-0 text-white" style="gap:8px;cursor:pointer;font-size:13px;">
                <input type="checkbox" id="recMyReceiptsToggle" style="width:18px;height:18px;accent-color:#eab308;cursor:pointer;" {{ !empty($myReceiptsEnabled) ? 'checked' : '' }}>
                <span>Show read receipts</span>
            </label>
        </div>
    <div class="input-group" style="max-width:340px;">
        <div class="input-group-prepend">
            <span class="input-group-text bg-dark text-white border-secondary"><i class="fas fa-search"></i></span>
        </div>
        <input type="text" id="recHubSearch" class="form-control bg-dark text-white border-secondary" placeholder="Search threads, staff names..." autocomplete="off">
    </div>
</div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    @endif

    <ul class="nav nav-tabs mb-4" id="recMessageTabs" role="tablist">
        <li class="nav-item">
            <a class="nav-link active" id="rec-tab-link-hr" data-toggle="tab" href="#rec-pane-hr" role="tab" aria-controls="rec-pane-hr" aria-selected="true">
                <i class="fas fa-user-tie text-warning mr-1"></i> HR
                @if(($unreadCounts['hr'] ?? 0) > 0)<span class="badge badge-danger ml-1">{{ $unreadCounts['hr'] }}</span>@endif
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="rec-tab-link-it" data-toggle="tab" href="#rec-pane-it" role="tab" aria-controls="rec-pane-it" aria-selected="false">
                <i class="fas fa-laptop-code text-warning mr-1"></i> IT
                @if(($unreadCounts['it'] ?? 0) > 0)<span class="badge badge-danger ml-1">{{ $unreadCounts['it'] }}</span>@endif
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="rec-tab-link-payroll" data-toggle="tab" href="#rec-pane-payroll" role="tab" aria-controls="rec-pane-payroll" aria-selected="false">
                <i class="fas fa-money-bill-wave text-warning mr-1"></i> Payroll
                @if(($unreadCounts['payroll'] ?? 0) > 0)<span class="badge badge-danger ml-1">{{ $unreadCounts['payroll'] }}</span>@endif
            </a>
        </li>
    </ul>

    <div class="tab-content" id="recMessageTabsContent">
        @php
            $departments = ['hr' => 'HR', 'it' => 'IT', 'payroll' => 'Payroll'];
            $threads = $threads ?? collect();
            $staffNameMap = [];
            foreach ($staff as $su) { $staffNameMap[$su->id] = $su->name; }
        @endphp
        @foreach($departments as $dept => $label)
        @php
            $deptThreads = $threads->where('department', $dept);
        @endphp
        <div class="tab-pane fade {{ $dept === 'hr' ? 'show active' : '' }}" id="rec-pane-{{ $dept }}" role="tabpanel" aria-labelledby="rec-tab-link-{{ $dept }}">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <div class="card bg-dark border-secondary h-100">
                        <div class="card-header bg-dark text-white border-secondary d-flex justify-content-between align-items-center">
                            <h6 class="mb-0">{{ $label }} Department Threads</h6>
                            <span class="badge badge-secondary">{{ $deptThreads->count() }}</span>
                        </div>
                        <div class="card-body p-0 list-group list-group-flush" style="max-height:460px;overflow-y:auto;">
                            @forelse($deptThreads as $t)
                            <a href="#" class="list-group-item list-group-item-action bg-dark text-white border-secondary thread-item"
                               data-thread="{{ $t->id }}"
                               data-dept="{{ $dept }}"
                               data-recipient="{{ $t->staff_user_id }}"
                               data-subject="{{ $t->subject ?? ('Thread #' . $t->id) }}"
                               data-preview="{{ $t->preview ?? '' }}"
                               data-recipient-name="{{ $staffNameMap[$t->staff_user_id] ?? '' }}">
                                <div class="d-flex w-100 justify-content-between align-items-center">
                                    <h6 class="mb-1 text-truncate font-weight-bold" style="max-width:170px;font-size:13px;">{{ $t->subject ?? ('Thread #' . $t->id) }}</h6>
                                    <small class="text-muted">{{ $t->updated_at?->diffForHumans() }}</small>
                                </div>
                                <p class="mb-0 text-truncate small text-muted">{{ $t->preview ?? '' }}</p>
                            </a>
                            @empty
                            <div class="list-group-item bg-dark text-muted text-center p-4">No threads</div>
                            @endforelse
                        </div>
                        <div class="card-footer bg-dark border-secondary">
                            <form method="POST" action="{{ route('admin.recruitment.message-hub.send') }}" enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" name="department" value="{{ $dept }}">
                                <div class="form-group mb-2">
                                    <select name="recipient_id" class="form-control form-control-sm bg-dark text-white border-secondary" required>
                                        <option value="">Select staff recipient...</option>
                                        @foreach($staff as $u)
                                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="d-flex" style="gap:6px;">
                                    <textarea name="message" class="form-control form-control-sm bg-dark text-white border-secondary flex-fill" rows="1" placeholder="New {{ $label }} thread..."></textarea>
                                    <label class="btn btn-outline-secondary btn-sm mb-0 d-flex align-items-center" title="Attach file">
                                        <i class="fas fa-paperclip"></i>
                                        <input type="file" name="file" class="d-none">
                                    </label>
                                    <button type="submit" class="btn btn-warning btn-sm text-dark font-weight-bold">Send</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="col-md-8 mb-3">
                    <div class="card bg-dark border-secondary h-100">
                        <div class="card-header bg-dark text-white border-secondary d-flex justify-content-between align-items-center">
                            <h6 class="mb-0" id="rec-thread-title-{{ $dept }}">{{ $label }} Thread</h6>
                            <button type="button" class="btn btn-sm btn-outline-secondary text-light" onclick="closeRecThreadView('{{ $dept }}')">Close</button>
                        </div>
                        <div class="card-body p-0">
                            <div class="p-3 bg-dark msg-stream" id="rec-thread-messages-{{ $dept }}">
                                <div class="text-muted text-center py-5">Select a thread</div>
                            </div>
                        </div>
                        <div class="card-footer bg-dark border-secondary">
                            <form method="POST" action="{{ route('admin.recruitment.message-hub.send') }}" class="d-flex flex-wrap align-items-center" style="gap:8px;" enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" name="department" value="{{ $dept }}">
                                <input type="hidden" name="thread_id" id="rec-thread-reply-id-{{ $dept }}">
                                <select name="recipient_id" id="rec-thread-recipient-{{ $dept }}" class="form-control form-control-sm bg-dark text-white border-secondary" style="width:170px;" required>
                                    @foreach($staff as $u)
                                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                                    @endforeach
                                </select>
                                <textarea name="message" id="rec-thread-reply-msg-{{ $dept }}" class="form-control form-control-sm bg-dark text-white border-secondary flex-fill" rows="1" placeholder="Reply..."></textarea>
                                <label class="btn btn-outline-secondary btn-sm mb-0 d-flex align-items-center" title="Attach file">
                                    <i class="fas fa-paperclip"></i>
                                    <input type="file" name="file" class="d-none">
                                </label>
                                <button type="submit" class="btn btn-warning btn-sm text-dark font-weight-bold" id="rec-thread-reply-btn-{{ $dept }}" disabled>Reply</button>
                            </form>
                        </div>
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
    function escapeHubHtml(str) {
        return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    var recCurrentThread = {};

    function loadRecThread(dept, id) {
        recCurrentThread[dept] = id;
        var box = document.getElementById('rec-thread-messages-' + dept);
        box.innerHTML = '<div class="text-muted text-center py-4">Loading messages...</div>';

        fetch("{{ route('admin.recruitment.message-hub.threads.messages', '__ID__') }}".replace('__ID__', id), {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) {
                box.innerHTML = '<div class="text-danger text-center py-4">Failed to load messages.</div>';
                return;
            }
            var html = '';
            if (!data.messages || data.messages.length === 0) {
                html = '<div class="text-muted text-center py-5">No messages yet.</div>';
            } else {
                data.messages.forEach(function(m) {
                    var isMine = m.is_sent;
                    var bubbleClass = isMine ? 'chat-bubble-sent align-self-end' : 'chat-bubble-received align-self-start';
                    var timeColor = isMine ? 'rgba(255,255,255,0.75)' : '#a5b4fc';
                    var status = '';
                    if (isMine) {
                        if (m.read_at) {
                            status = '<span class="chat-status"><i class="fas fa-check-double text-info"></i> Read</span>';
                        } else if (data.my_receipts_enabled && data.receipts_enabled) {
                            status = '<span class="chat-status"><i class="fas fa-check"></i> Delivered</span>';
                        } else {
                            status = '<span class="chat-status"><i class="fas fa-eye-slash"></i> Receipts off</span>';
                        }
                    }
                    var fileHtml = '';
                    if (m.file) {
                        fileHtml = '<div class="mt-1"><a href="' + escapeHubHtml(m.file) + '" target="_blank" class="text-warning font-weight-bold small text-decoration-none"><i class="fas fa-file-alt mr-1"></i> ' + escapeHubHtml(m.file_name || 'Attached Document') + '</a></div>';
                    }
                    html += '<div class="' + bubbleClass + '">' +
                        (m.message ? '<div style="word-wrap:break-word;">' + escapeHubHtml(m.message) + '</div>' : '') +
                        fileHtml +
                        '<div style="font-size:0.65rem;color:' + timeColor + ';margin-top:4px;">' + escapeHubHtml(m.created_at) + status + '</div>' +
                        '</div>';
                });
            }
            box.innerHTML = html;
            box.scrollTop = box.scrollHeight;
        })
        .catch(function() {
            box.innerHTML = '<div class="text-danger text-center py-4">Error loading messages.</div>';
        });
    }

    function closeRecThreadView(dept) {
        recCurrentThread[dept] = null;
        document.getElementById('rec-thread-reply-id-' + dept).value = '';
        document.getElementById('rec-thread-reply-btn-' + dept).disabled = true;
        document.getElementById('rec-thread-messages-' + dept).innerHTML = '<div class="text-muted text-center py-5">Select a thread</div>';
    }

    document.querySelectorAll('#recMessageTabs .nav-link').forEach(function(link) {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            var target = this.getAttribute('href');
            if (!target) return;
            document.querySelectorAll('#recMessageTabs .nav-link').forEach(function(l) { l.classList.remove('active'); });
            document.querySelectorAll('#recMessageTabsContent .tab-pane').forEach(function(p) { p.classList.remove('show', 'active'); });
            this.classList.add('active');
            var pane = document.querySelector(target);
            if (pane) pane.classList.add('show', 'active');
        });
    });

    document.querySelectorAll('.thread-item').forEach(function(item) {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            document.querySelectorAll('.thread-item').forEach(function(el) { el.classList.remove('active'); });
            this.classList.add('active');

            var dept = this.getAttribute('data-dept');
            var id = this.getAttribute('data-thread');
            recCurrentThread[dept] = id;
            var subject = this.getAttribute('data-subject');
            var recipientId = this.getAttribute('data-recipient');

            document.getElementById('rec-thread-title-' + dept).innerText = subject;
            document.getElementById('rec-thread-reply-id-' + dept).value = id;
            document.getElementById('rec-thread-reply-btn-' + dept).disabled = false;
            var recSelect = document.getElementById('rec-thread-recipient-' + dept);
            if (recSelect && recipientId) recSelect.value = recipientId;

            var box = document.getElementById('rec-thread-messages-' + dept);
            box.innerHTML = '<div class="text-muted text-center py-4">Loading messages...</div>';

            fetch("{{ route('admin.recruitment.message-hub.threads.messages', '__ID__') }}".replace('__ID__', id), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data.success) {
                    box.innerHTML = '<div class="text-danger text-center py-4">Failed to load messages.</div>';
                    return;
                }
                var html = '';
                if (!data.messages || data.messages.length === 0) {
                    html = '<div class="text-muted text-center py-5">No messages yet.</div>';
                } else {
                    data.messages.forEach(function(m) {
                        var isMine = m.is_sent;
                        var bubbleClass = isMine ? 'chat-bubble-sent align-self-end' : 'chat-bubble-received align-self-start';
                        var timeColor = isMine ? 'rgba(255,255,255,0.75)' : '#a5b4fc';
                        var status = '';
                        if (isMine && m.read_at) {
                            status = '<span class="chat-status"><i class="fas fa-check-double text-info"></i> Read</span>';
                        } else if (isMine) {
                            status = '<span class="chat-status"><i class="fas fa-check"></i> Delivered</span>';
                        }
                        var fileHtml = '';
                        if (m.file) {
                            fileHtml = '<div class="mt-1"><a href="' + escapeHubHtml(m.file) + '" target="_blank" class="text-warning font-weight-bold small text-decoration-none"><i class="fas fa-file-alt mr-1"></i> ' + escapeHubHtml(m.file_name || 'Attached Document') + '</a></div>';
                        }
                        html += '<div class="' + bubbleClass + '">' +
                            (m.message ? '<div style="word-wrap:break-word;">' + escapeHubHtml(m.message) + '</div>' : '') +
                            fileHtml +
                            '<div style="font-size:0.65rem;color:' + timeColor + ';margin-top:4px;">' + escapeHubHtml(m.created_at) + status + '</div>' +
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

    var recReceiptToggle = document.getElementById('recMyReceiptsToggle');
    if (recReceiptToggle) {
        recReceiptToggle.addEventListener('change', function() {
            var next = recReceiptToggle.checked;
            fetch("{{ route('admin.staff.receipts.toggle') }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (res && res.success) {
                    recReceiptToggle.checked = !!res.enabled;
                    Object.keys(recCurrentThread).forEach(function(dept) {
                        if (recCurrentThread[dept]) loadRecThread(dept, recCurrentThread[dept]);
                    });
                } else {
                    recReceiptToggle.checked = !next;
                }
            })
            .catch(function() {
                recReceiptToggle.checked = !next;
            });
        });
    }

    var recHubSearch = document.getElementById('recHubSearch');
    if (recHubSearch) {
        recHubSearch.addEventListener('input', function() {
            var term = this.value.trim().toLowerCase();
            var anyVisible = false;
            document.querySelectorAll('.thread-item').forEach(function(item) {
                var hay = (item.getAttribute('data-subject') || '') + ' ' +
                          (item.getAttribute('data-preview') || '') + ' ' +
                          (item.getAttribute('data-recipient-name') || '');
                var show = !term || hay.toLowerCase().indexOf(term) !== -1;
                item.style.display = show ? '' : 'none';
                if (show) anyVisible = true;
            });
            document.querySelectorAll('.list-group-item.bg-dark.text-muted').forEach(function(el) {
                if (el.textContent.indexOf('No threads') !== -1) el.style.display = anyVisible ? 'none' : '';
            });
            var emptyMsg = document.getElementById('recHubEmpty');
            if (!emptyMsg) {
                emptyMsg = document.createElement('div');
                emptyMsg.id = 'recHubEmpty';
                emptyMsg.className = 'text-center text-muted py-4 d-none';
                emptyMsg.textContent = 'No threads match your search.';
                document.getElementById('recMessageTabsContent').appendChild(emptyMsg);
            }
            emptyMsg.classList.toggle('d-none', anyVisible);
        });
    }
</script>
@endsection
