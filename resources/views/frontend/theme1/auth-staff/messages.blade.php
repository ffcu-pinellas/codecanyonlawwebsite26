@extends('frontend.theme1.auth-staff.layouts.master-layout')

@section('title', config('app.name', 'laravel') . ' | ' . $title)

@section('content')
<div class="container-fluid px-0">
    <div class="staff-page-header">
        <div>
            <h4><i class="fas fa-comments mr-2"></i>{{ __('Team Messages') }}</h4>
            <p class="text-muted small mb-0">{{ __('Switch between HR, IT and Payroll conversations. Each tab is its own channel.') }}</p>
        </div>
        <a href="{{ route('staff.dashboard') }}" class="btn btn-outline-secondary btn-sm text-light font-weight-bold px-3">
            <i class="fas fa-arrow-left mr-1"></i> {{ __('Dashboard') }}
        </a>
    </div>

    <ul class="nav nav-tabs mb-3" id="staffMsgTabs" role="tablist">
        @foreach(['hr'=>'HR','it'=>'IT','payroll'=>'Payroll'] as $d => $label)
        <li class="nav-item">
            <button class="nav-link {{ $department === $d ? 'active' : '' }}" data-dept="{{ $d }}" role="tab" style="cursor:pointer;">
                @if($d==='hr')<i class="fas fa-user-tie mr-1"></i>
                @elseif($d==='it')<i class="fas fa-laptop-code mr-1"></i>
                @else<i class="fas fa-money-bill-wave mr-1"></i>@endif
                {{ $label }}
            </button>
        </li>
        @endforeach
    </ul>

    @php
        $deptLabels = ['hr'=>'HR','it'=>'IT','payroll'=>'Payroll'];
        $deptLabel = $deptLabels[$department] ?? 'HR';
    @endphp

    <div class="chat-card">
        <!-- Chat Header -->
        <div class="chat-header d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center" style="min-width: 0; flex: 1; margin-right: 8px;">
                <div class="staff-avatar-circle mr-2 mr-sm-3">
                    {{ strtoupper(substr($officer->name ?? 'S', 0, 1)) }}
                </div>
                <div style="min-width: 0; overflow: hidden;">
                    <h5 class="mb-0 text-white font-weight-bold text-truncate" style="font-size: 14px; line-height: 1.3;" title="{{ $deptLabel }}">{{ $deptLabel }} {{ __('Messages') }}</h5>
                    <span class="badge text-truncate" style="max-width: 100%;">
                        <i class="fas fa-building mr-1"></i> {{ __('Practice Department') }}
                    </span>
                </div>
            </div>
            <div class="d-flex align-items-center flex-shrink-0" style="gap: 6px;">
                <button type="button" class="btn btn-sm btn-outline-secondary px-2 px-md-3" onclick="requestStaffCall('audio')" title="{{ __('Request Voice Call with Supervisor') }}" style="white-space: nowrap;">
                    <i class="fas fa-phone-alt mr-1"></i> <span class="d-none d-md-inline">{{ __('Request Call') }}</span><span class="d-inline d-md-none">{{ __('Call') }}</span>
                </button>
                <span class="badge d-none d-md-inline-block">
                    <i class="fas fa-shield-alt mr-1"></i> {{ __('Encrypted Channel') }}
                </span>
            </div>
        </div>

        <!-- Chat Messages Panel -->
        <div class="chat-messages d-flex flex-column" id="chat-messages-container">
            @forelse($messages as $msg)
                @if($msg->sender_id === Auth::id())
                    <!-- Sent message -->
                    <div class="chat-bubble chat-bubble-sent align-self-end" data-msg-id="{{ $msg->id }}">
                        @if(!empty($msg->message))
                            <div class="chat-text">{{ $msg->message }}</div>
                        @endif
                        @if(!empty($msg->file))
                            <div class="mt-1">
                                <a href="{{ asset($msg->file) }}" target="_blank" class="text-warning font-weight-bold small text-decoration-none">
                                    <i class="fas fa-file-alt mr-1"></i> {{ $msg->file_name ?: __('Attached Document') }}
                                </a>
                            </div>
                        @endif
                        <span class="chat-time">{{ $msg->created_at->format('M d, h:i A') }}
                                        <span class="chat-status" style="font-size: 0.6rem; margin-left: 6px;">
                                            @if($msg->read_at)
                                                <i class="fas fa-check-double text-info"></i> Read
                                            @elseif(! $contactReceiptsEnabled)
                                                <i class="fas fa-eye-slash"></i> Receipts off
                                            @else
                                                <i class="fas fa-check"></i> Delivered
                                            @endif
                                        </span>
                                    </span>
                    </div>
                @else
                    <!-- Received message -->
                    <div class="chat-bubble chat-bubble-received align-self-start" data-msg-id="{{ $msg->id }}">
                        @if(!empty($msg->message))
                            <div class="chat-text">{{ $msg->message }}</div>
                        @endif
                        @if(!empty($msg->file))
                            <div class="mt-1">
                                <a href="{{ asset($msg->file) }}" target="_blank" class="text-warning font-weight-bold small text-decoration-none">
                                    <i class="fas fa-file-alt mr-1"></i> {{ $msg->file_name ?: __('Attached Document') }}
                                </a>
                            </div>
                        @endif
                        <span class="chat-time">{{ $msg->created_at->format('M d, h:i A') }}</span>
                    </div>
                @endif
            @empty
                <div class="my-auto text-center text-muted py-5" id="chat-empty-state">
                    <i class="fas fa-comments fa-2x mb-3 text-muted"></i>
                    <h6 class="text-white font-weight-bold mb-1">{{ __('No messages yet.') }}</h6>
                    <small class="text-muted">{{ __('Start the conversation in the ' . $deptLabel . ' channel.') }}</small>
                </div>
            @endforelse
        </div>

        <!-- Chat Input Footer -->
        <div class="chat-footer">
            <!-- Quick Emoji Bar -->
            <div class="quick-emoji-bar mb-2">
                <small class="text-muted mr-1 flex-shrink-0" style="font-size: 11px;"><i class="far fa-smile text-muted mr-1"></i>{{ __('Emojis:') }}</small>
                @foreach(['😊','👍','📁','⚖️','💼','✅','🔒','📝','🤝','📎','💡','❓'] as $emoji)
                    <button type="button" class="badge" style="cursor: pointer;" onclick="insertStaffEmoji('{{ $emoji }}')">{{ $emoji }}</button>
                @endforeach
            </div>

            <form action="{{ route('staff.messages', ['department' => $department]) }}" method="POST" id="chat-form" enctype="multipart/form-data">
                @csrf
                <div class="mb-2 d-flex align-items-center" style="gap:8px;">
                    <small class="text-muted">{{ __('Department:') }}</small>
                    <select name="department" class="form-control form-control-sm" style="max-width:170px;">
                        <option value="hr" {{ $department === 'hr' ? 'selected' : '' }}>HR / Team Chat</option>
                        <option value="it" {{ $department === 'it' ? 'selected' : '' }}>IT Support</option>
                        <option value="payroll" {{ $department === 'payroll' ? 'selected' : '' }}>Payroll</option>
                    </select>
                </div>
                <div class="input-group">
                    <textarea class="form-control" name="message" id="staffChatMessageInput" rows="2" placeholder="{{ __('Type your message here and press Enter to send...') }}" style="resize: none; border-radius: 0;"></textarea>
                    <label for="staffFileInput" class="btn btn-outline-secondary mb-0 d-flex align-items-center justify-content-center text-light px-3" style="cursor: pointer;" title="Attach File">
                        <i class="fas fa-paperclip"></i>
                        <input type="file" name="file" id="staffFileInput" class="d-none" onchange="previewStaffAttachment(this)">
                    </label>
                    <div class="input-group-append">
                        <button type="submit" id="staffChatSendBtn" class="btn btn-primary px-4">
                            <i class="fas fa-paper-plane mr-2"></i> {{ __('Send') }}
                        </button>
                    </div>
                </div>
                <div id="staffFilePreviewBox" class="small text-warning mt-2 font-weight-bold d-none">
                    <i class="fas fa-file-alt mr-1"></i> <span id="staffFilePreviewName"></span>
                    <a href="javascript:void(0)" onclick="clearStaffAttachment()" class="text-danger ml-2"><i class="fas fa-times-circle"></i></a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('page-script')
<script>
    function previewStaffAttachment(input) {
        if (input.files && input.files[0]) {
            $('#staffFilePreviewName').text(input.files[0].name);
            $('#staffFilePreviewBox').removeClass('d-none');
        }
    }

    function clearStaffAttachment() {
        $('#staffFileInput').val('');
        $('#staffFilePreviewBox').addClass('d-none');
    }

    window.requestStaffCall = function(type) {
        const label = (type === 'video') ? 'video' : 'voice';
        if (!confirm('Request a live ' + label + ' call with your assigned practice supervisor?')) return;
        fetch("{{ route('portal.call.request-call') }}", {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                call_type: type
            })
        })
        .then(r => r.json())
        .then(res => {
            alert(res.message || 'Call request sent to supervisor.');
        })
        .catch(() => {
            alert('Could not submit call request.');
        });
    };

    function insertStaffEmoji(emoji) {
        const input = document.getElementById('staffChatMessageInput');
        if (!input) return;
        const start = input.selectionStart || input.value.length;
        const end = input.selectionEnd || input.value.length;
        input.value = input.value.substring(0, start) + emoji + input.value.substring(end);
        input.focus();
        input.selectionStart = input.selectionEnd = start + emoji.length;
        triggerStaffTypingStream(input.value);
    }

    let staffTypingTimeout = null;
    function triggerStaffTypingStream(draftText) {
        clearTimeout(staffTypingTimeout);
        staffTypingTimeout = setTimeout(function() {
            $.ajax({
                url: '{{ route("staff.messages.typing-draft") }}',
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    draft: draftText
                }
            });
        }, 300);
    }

    document.addEventListener('DOMContentLoaded', function() {
        const container = document.getElementById('chat-messages-container');
        if (container) {
            container.scrollTop = container.scrollHeight;
        }
        // Init poll cursor to newest message in the active department
        window.__staffLastId = getLastMessageId();

        // Web Audio Chime generator
        function playStaffChime() {
            try {
                const AudioContext = window.AudioContext || window.webkitAudioContext;
                if (!AudioContext) return;
                const ctx = new AudioContext();
                const now = ctx.currentTime;
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(587.33, now);
                osc.frequency.exponentialRampToValueAtTime(880, now + 0.15);
                gain.gain.setValueAtTime(0.18, now);
                gain.gain.exponentialRampToValueAtTime(0.001, now + 0.4);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(now);
                osc.stop(now + 0.4);
            } catch(e) {}
        }

        function triggerStaffDesktopAlert(title, text) {
            playStaffChime();

            let origTitle = document.title;
            let isBlinking = true;
            let blinkInterval = setInterval(() => {
                if (!isBlinking) return;
                document.title = (document.title === origTitle) ? 'New firm message' : origTitle;
            }, 1000);

            const stopBlink = () => {
                isBlinking = false;
                clearInterval(blinkInterval);
                document.title = origTitle;
                window.removeEventListener('focus', stopBlink);
            };
            window.addEventListener('focus', stopBlink);

            if ('Notification' in window) {
                if (Notification.permission === 'granted') {
                    const notif = new Notification(title, {
                        body: text,
                        icon: '/favicon.ico',
                        tag: 'staff-chat-msg'
                    });
                    notif.onclick = function() {
                        window.focus();
                        this.close();
                    };
                } else if (Notification.permission !== 'denied') {
                    Notification.requestPermission();
                }
            }
        }

        if ('Notification' in window && Notification.permission === 'default') {
            document.addEventListener('click', function reqNotif() {
                Notification.requestPermission();
                document.removeEventListener('click', reqNotif);
            }, { once: true });
        }

        function escapeHtml(text) {
            return text
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

        function getLastMessageId() {
            let lastId = 0;
            $('.chat-bubble').each(function() {
                let id = parseInt($(this).attr('data-msg-id'));
                if (id > lastId) lastId = id;
            });
            return lastId;
        }

        let staffActiveDepartment = '{{ $department }}';

        function receiptStatusHtml(readAt, receiptsEnabled) {
            if (readAt) return '<i class="fas fa-check-double text-info"></i> Read';
            if (!receiptsEnabled) return '<i class="fas fa-eye-slash"></i> Receipts off';
            return '<i class="fas fa-check"></i> Delivered';
        }

        function applySentStatuses(statuses, receiptsEnabled) {
            (statuses || []).forEach(function(s) {
                $(`.chat-bubble[data-msg-id="${s.id}"] .chat-status`).html(receiptStatusHtml(s.read_at, receiptsEnabled));
            });
        }

        function renderStaffMessages(data) {
            const container = document.getElementById('chat-messages-container');
            if (!container) return;
            // Update header per department
            const labels = { hr: 'HR', it: 'IT', payroll: 'Payroll' };
            const dl = labels[data.department] || 'HR';
            const hdr = container.parentElement.querySelector('.chat-header h5');
            if (hdr) hdr.textContent = dl + ' Messages';
            const badge = container.parentElement.querySelector('.chat-header .badge');
            if (badge) badge.innerHTML = '<i class="fas fa-building mr-1"></i> ' + dl + ' Practice Department';
            // Update the department select default
            const sel = document.querySelector('#chat-form select[name="department"]');
            if (sel) sel.value = data.department;

            // Re-render all messages
            container.innerHTML = '';
            if (!data.messages.length) {
                container.innerHTML = '<div class="my-auto text-center text-muted py-5"><i class="fas fa-comments fa-2x mb-3 text-muted"></i><h6 class="text-white font-weight-bold mb-1">No messages yet.</h6><small class="text-muted">Start the conversation in the ' + dl + ' channel.</small></div>';
                return;
            }
            data.messages.forEach(function(msg) {
                let bubbleClass = msg.is_sent ? 'chat-bubble chat-bubble-sent align-self-end' : 'chat-bubble chat-bubble-received align-self-start';
                let timeColor = msg.is_sent ? 'rgba(255, 255, 255, 0.7)' : '#7f8c8d';
                let fileHtml = '';
                if (msg.file) {
                    fileHtml = `<div class="mt-1"><a href="${msg.file}" target="_blank" class="text-warning font-weight-bold small text-decoration-none"><i class="fas fa-file-alt mr-1"></i> ${escapeHtml(msg.file_name || 'Attached Document')}</a></div>`;
                }
                let statusHtml = '';
                if (msg.is_sent) {
                    statusHtml = `<span class="chat-status" style="font-size: 0.6rem; margin-left: 6px;">${receiptStatusHtml(msg.read_at, data.receipts_enabled)}</span>`;
                }
                let bubble = `<div class="chat-bubble ${bubbleClass}" data-msg-id="${msg.id}">
                    ${msg.message ? `<div class="chat-text">${escapeHtml(msg.message)}</div>` : ''}
                    ${fileHtml}
                    <span class="chat-time" style="color: ${timeColor}">${msg.created_at}${statusHtml}</span>
                </div>`;
                container.insertAdjacentHTML('beforeend', bubble);
            });
            container.scrollTop = container.scrollHeight;
        }

        function switchStaffTab(dept) {
            if (dept === staffActiveDepartment) return;
            staffActiveDepartment = dept;
            $('#staffMsgTabs .nav-link').removeClass('active');
            $(`#staffMsgTabs .nav-link[data-dept="${dept}"]`).addClass('active');
            $.ajax({
                url: '{{ route("staff.messages.list") }}',
                method: 'GET',
                data: { department: dept },
                success: function(response) {
                    if (response.success) {
                        renderStaffMessages(response);
                        // Reset poll cursor to newest id
                        const last = response.messages.length ? response.messages[response.messages.length - 1].id : 0;
                        window.__staffLastId = last;
                    }
                },
                error: function() { /* keep current tab */ }
            });
        }

        $(document).on('click', '#staffMsgTabs .nav-link', function(e) {
            e.preventDefault();
            switchStaffTab($(this).data('dept'));
        });

        function pollMessages() {
            let lastId = window.__staffLastId || getLastMessageId();
            $.ajax({
                url: '{{ route("staff.messages.poll") }}',
                method: 'GET',
                data: { last_id: lastId, department: staffActiveDepartment },
                success: function(response) {
                    if (response.success) {
                        window.__staffLastId = Math.max(window.__staffLastId || 0, lastId, response.messages.length ? response.messages[response.messages.length - 1].id : 0);
                    }
                    // Incoming messages
                    if (response.success && response.messages.length > 0) {
                        $('#chat-empty-state').remove();
                        let newBubbles = false;
                        response.messages.forEach(function(msg) {
                            if ($(`[data-msg-id="${msg.id}"]`).length === 0) {
                                let bubbleClass = msg.is_sent ? 'chat-bubble-sent align-self-end' : 'chat-bubble-received align-self-start';
                                let timeColor = msg.is_sent ? 'rgba(255, 255, 255, 0.7)' : '#7f8c8d';
                                let fileHtml = '';
                                if (msg.file) {
                                    fileHtml = `<div class="mt-1"><a href="${msg.file}" target="_blank" class="text-warning font-weight-bold small text-decoration-none"><i class="fas fa-file-alt mr-1"></i> ${escapeHtml(msg.file_name || 'Attached Document')}</a></div>`;
                                }
                                let statusHtml = '';
                                if (msg.is_sent) {
                                    statusHtml = `<span class="chat-status" style="font-size: 0.6rem; margin-left: 6px;">${receiptStatusHtml(msg.read_at, response.receipts_enabled)}</span>`;
                                }
                                let bubble = `
                                    <div class="chat-bubble ${bubbleClass}" data-msg-id="${msg.id}">
                                        ${msg.message ? `<div class="chat-text">${escapeHtml(msg.message)}</div>` : ''}
                                        ${fileHtml}
                                        <span class="chat-time" style="color: ${timeColor}">${msg.created_at}${statusHtml}</span>
                                    </div>
                                `;
                                $('#chat-messages-container').append(bubble);
                                newBubbles = true;
                                if (!msg.is_sent) {
                                    triggerStaffDesktopAlert('New ' + (['hr','it','payroll'].indexOf(staffActiveDepartment)>=0 ? ({hr:'HR',it:'IT',payroll:'Payroll'}[staffActiveDepartment] || 'HR') : 'HR') + ' Message', msg.message || 'Sent an attachment');
                                }
                            }
                        });
                        if (response.sent_status) {
                            applySentStatuses(response.sent_status, !! response.receipts_enabled);
                        }
                        if (newBubbles && container) {
                            container.scrollTop = container.scrollHeight;
                        }
                    }
                }
            });
        }

        // Poll every 3 seconds
        setInterval(pollMessages, 3000);

        // Keystroke listener for live typing preview to supervisor
        $('#staffChatMessageInput').on('input', function() {
            triggerStaffTypingStream($(this).val());
        });

        // Strong in-flight submission lock & debounce
        let isSendingStaffMsg = false;
        let lastStaffSendTs = 0;

        function submitStaffChat() {
            const now = Date.now();
            if (isSendingStaffMsg || (now - lastStaffSendTs < 1200)) return false;

            const textarea = $('#staffChatMessageInput');
            const message = textarea.val().trim();
            const fileInput = document.getElementById('staffFileInput');
            const hasFile = fileInput && fileInput.files && fileInput.files.length > 0;

            if (message === '' && !hasFile) return false;

            isSendingStaffMsg = true;
            lastStaffSendTs = now;
            const sendBtn = $('#staffChatSendBtn');
            sendBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>');

            const formElement = document.getElementById('chat-form');
            const formData = new FormData(formElement);

            textarea.val('');
            clearStaffAttachment();

            $.ajax({
                url: $(formElement).attr('action'),
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        $('#chat-empty-state').remove();

                        if ($(`[data-msg-id="${response.id}"]`).length === 0) {
                            let fileHtml = '';
                            if (response.file) {
                                fileHtml = `<div class="mt-1"><a href="${response.file}" target="_blank" class="text-warning font-weight-bold small text-decoration-none"><i class="fas fa-file-alt mr-1"></i> ${escapeHtml(response.file_name || 'Attached Document')}</a></div>`;
                            }
                            var bubble = `
                                <div class="chat-bubble chat-bubble-sent align-self-end" data-msg-id="${response.id}">
                                    ${response.message ? `<div class="chat-text">${escapeHtml(response.message)}</div>` : ''}
                                    ${fileHtml}
                                    <span class="chat-time">${response.created_at}<span class="chat-status" style="font-size: 0.6rem; margin-left: 6px;"><i class="fas fa-check"></i> Delivered</span></span>
                                </div>
                            `;
                            $('#chat-messages-container').append(bubble);
                        }
                        if (container) {
                            container.scrollTop = container.scrollHeight;
                        }
                    }
                },
                error: function(err) {
                    textarea.val(message);
                    console.error("Staff chat submission failed:", err);
                },
                complete: function() {
                    isSendingStaffMsg = false;
                    sendBtn.prop('disabled', false).html('<i class="fas fa-paper-plane mr-2"></i> {{ __("Send") }}');
                    textarea.focus();
                }
            });
        }

        // Enter key to send (Shift+Enter for newline)
        $('#staffChatMessageInput').on('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                e.stopPropagation();
                submitStaffChat();
                return false;
            }
        });

        $('#chat-form').on('submit', function(e) {
            e.preventDefault();
            e.stopPropagation();
            submitStaffChat();
            return false;
        });
    });
</script>
@endsection
