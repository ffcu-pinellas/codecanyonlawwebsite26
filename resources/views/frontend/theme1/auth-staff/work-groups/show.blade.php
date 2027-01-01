@extends('frontend.theme1.auth-staff.layouts.master-layout')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="text-white mb-0"><i class="fas fa-users text-warning mr-2"></i>{{ $group->name }}</h4>
        <small class="text-muted">{{ $group->description }}</small>
    </div>
    <a href="{{ route('staff.work-groups') }}" class="btn btn-sm btn-outline-light"><i class="fas fa-arrow-left mr-1"></i>{{ __('Back') }}</a>
</div>

<div class="card bg-dark border-secondary">
    <div class="card-body" style="min-height:360px;max-height:520px;overflow-y:auto;display:flex;flex-direction:column;gap:10px;">
        @forelse($group->messages as $m)
        @php($mine = $m->user_id === Auth::id())
        <div style="align-self:{{ $mine ? 'flex-end' : 'flex-start' }};max-width:78%;background:{{ $mine ? '#1e3a8a' : '#1e293b' }};color:#fff;padding:10px 14px;border-radius:10px;border:1px solid {{ $mine ? '#2563eb' : '#334155' }};" data-wg-id="{{ $m->id }}">
            <div class="small font-weight-bold text-warning mb-1">{{ $m->user?->name ?? 'Team Member' }}</div>
            @if($m->message)<div style="white-space:pre-line;font-size:13.5px;">{{ $m->message }}</div>@endif
            @if($m->file)
                <div class="mt-1"><a href="{{ asset($m->file) }}" target="_blank" class="text-warning small"><i class="fas fa-paperclip mr-1"></i>{{ $m->file_name ?: 'Attachment' }}</a></div>
            @endif
            <div class="small text-muted mt-1" style="font-size:10.5px;">{{ $m->created_at?->format('M d, h:i A') }}</div>
        </div>
        @empty
        <div class="text-center text-muted py-5">{{ __('No messages yet. Say hello to your team!') }}</div>
        @endforelse
    </div>
    <div class="card-footer bg-dark border-secondary">
        <form method="POST" action="{{ route('staff.work-groups.messages', $group->id) }}" enctype="multipart/form-data" class="d-flex align-items-center" style="gap:8px;">
            @csrf
            <input type="text" name="message" class="form-control form-control-sm bg-dark text-white border-secondary flex-fill" placeholder="{{ __('Type a message...') }}">
            <label class="btn btn-sm btn-outline-secondary mb-0 text-light" style="cursor:pointer;">
                <i class="fas fa-paperclip"></i>
                <input type="file" name="file" class="d-none">
            </label>
            <button type="submit" class="btn btn-sm btn-warning font-weight-bold text-dark px-3">{{ __('Send') }}</button>
        </form>
    </div>
</div>
@endsection

@section('page-script')
<script>
    function escapeHtmlWg(t){return (t||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');}
    function getLastWgId(){let l=0;document.querySelectorAll('[data-wg-id]').forEach(e=>{let i=parseInt(e.getAttribute('data-wg-id'));if(i>l)l=i;});return l;}
    function triggerWgAlert(text){try{const AC=window.AudioContext||window.webkitAudioContext;if(AC){const c=new AC();const o=c.createOscillator();const g=c.createGain();o.type='sine';o.frequency.value=660;g.gain.value=0.15;o.connect(g);g.connect(c.destination);o.start();o.stop(c.currentTime+0.3);}}catch(e){} if('Notification' in window&&Notification.permission==='granted'){new Notification('Work Group Message',{body:text,icon:'/favicon.ico',tag:'wg-msg'});}}
    function pollWg(){let lastId=getLastWgId();fetch("{{ route('staff.work-groups.messages.poll', $group->id) }}?last_id="+lastId,{headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}}).then(r=>r.json()).then(d=>{if(!d.success||!d.messages.length)return;const container=document.querySelector('.card-body');d.messages.forEach(m=>{if(document.querySelector('[data-wg-id="'+m.id+'"]'))return;const mine=m.is_mine;const div=document.createElement('div');div.setAttribute('data-wg-id',m.id);div.style.cssText='align-self:'+(mine?'flex-end':'flex-start')+';max-width:78%;background:'+(mine?'#1e3a8a':'#1e293b')+';color:#fff;padding:10px 14px;border-radius:10px;border:1px solid '+(mine?'#2563eb':'#334155');let html='<div class="small font-weight-bold text-warning mb-1">'+escapeHtmlWg(m.user_name)+'</div>';if(m.message)html+='<div style="white-space:pre-line;font-size:13.5px;">'+escapeHtmlWg(m.message)+'</div>';if(m.file)html+='<div class="mt-1"><a href="'+m.file+'" target="_blank" class="text-warning small"><i class="fas fa-paperclip mr-1"></i>'+(m.file_name||'Attachment')+'</a></div>';html+='<div class="small text-muted mt-1" style="font-size:10.5px;">'+(m.created_at||'')+'</div>';div.innerHTML=html;container.appendChild(div);container.scrollTop=container.scrollHeight;if(!mine)triggerWgAlert(m.message||'New attachment');});}).catch(()=>{});}
    setInterval(pollWg,3000);
    document.querySelectorAll('.card-body > div').forEach(d=>{const id=d.querySelector('[data-wg-id]');});
    // tag existing bubbles with data-wg-id
    document.addEventListener('DOMContentLoaded',function(){document.querySelectorAll('.card-body > div').forEach((d,i)=>{if(!d.getAttribute('data-wg-id'))d.setAttribute('data-wg-id','0');});});
</script>
@endsection
