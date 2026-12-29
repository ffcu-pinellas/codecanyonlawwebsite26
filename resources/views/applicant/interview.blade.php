@php
  $questions = $interview->questions ?? ($template->questions ?? []);
@endphp
<!DOCTYPE html>
<html>
<head><title>Interview</title>
<style>body{font-family:sans-serif;max-width:800px;margin:auto;padding:20px;} .q{margin:20px 0;padding:15px;border:1px solid #ddd;border-radius:8px;} .timer{font-weight:bold;color:#c00;}</style>
</head>
<body>
<h1>{{ $interview->title }}</h1>
<p>{{ $interview->instructions }}</p>
<form id="ivForm">
  @foreach($questions as $i => $q)
    <div class="q">
      <p><strong>Q{{ $i+1 }}.</strong> {{ $q['text'] ?? $q['question'] ?? '' }}</p>
      <div class="timer" id="t{{ $i }}">5:00</div>
      <textarea name="answers[{{ $i }}]" id="a{{ $i }}" rows="4" style="width:100%"></textarea>
    </div>
  @endforeach
  <input type="hidden" name="tab_switches" id="ts" value="0">
  <button type="submit">Submit</button>
</form>
<script>
let tabSwitches=0;
document.addEventListener('visibilitychange',()=>{ if(document.hidden){ tabSwitches++; document.getElementById('ts').value=tabSwitches; }});
// disable copy/paste
document.addEventListener('copy',e=>e.preventDefault());
document.addEventListener('paste',e=>e.preventDefault());
document.addEventListener('contextmenu',e=>e.preventDefault());

const qs=@json($questions);
let timers=[];
qs.forEach((q,i)=>{
  let mins=q.minutes||5;
  let sec=mins*60;
  const el=document.getElementById('t'+i);
  const iv=setInterval(()=>{
    sec--;
    const m=Math.floor(sec/60),s=sec%60;
    el.textContent=m+':'+(s<10?'0':'')+s;
    if(sec<=0){ clearInterval(iv); autoSubmit(); }
  },1000);
  timers.push(iv);
});
// localStorage draft
const key='interview_draft_{{ $token }}';
function saveDraft(){ const d={}; qs.forEach((q,i)=>{ d[i]=document.getElementById('a'+i).value; }); d.ts=tabSwitches; localStorage.setItem(key,JSON.stringify(d)); }
setInterval(saveDraft,5000);
try{ const d=JSON.parse(localStorage.getItem(key)||'null'); if(d){ qs.forEach((q,i)=>{ if(d[i]) document.getElementById('a'+i).value=d[i]; }); tabSwitches=d.ts||0; document.getElementById('ts').value=tabSwitches; } }catch(e){}

function autoSubmit(){ submitForm(); }
function submitForm(){
  const fd=new FormData(document.getElementById('ivForm'));
  const answers={};
  qs.forEach((q,i)=>{ answers[i]=document.getElementById('a'+i).value; });
  fetch('{{ route("applicant.interview.submit",$token) }}',{
    method:'POST',
    headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},
    body:JSON.stringify({answers:answers,tab_switches:tabSwitches})
  }).then(r=>r.json()).then(d=>{ localStorage.removeItem(key); alert('Submitted: '+d.pass_fail); window.location='/apply/status/{{ $token }}'; });
}
document.getElementById('ivForm').addEventListener('submit',e=>{ e.preventDefault(); submitForm(); });
</script>
</body>
</html>
