@php
  $questions = $interview->questions ?? ($template->questions ?? []);
  $draftKey = 'interview_draft_' . ($interview->id ?? $token);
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
  <button type="submit" id="submitBtn">Submit</button>
</form>
<script>
const qs = @json($questions);
const draftKey = @json($draftKey);
const submitUrl = @json(route('applicant.interview.submit', $token));
const statusUrl = @json('/apply/status/' . $token);
const csrfToken = @json(csrf_token());

let tabSwitches = 0;
let submitting = false;
let submitted = false;
let saveTimer = null;

function formatTime(totalSeconds) {
  const minutes = Math.floor(totalSeconds / 60);
  const seconds = totalSeconds % 60;
  return minutes + ':' + String(seconds).padStart(2, '0');
}

function collectAnswers() {
  const answers = {};
  qs.forEach((q, i) => {
    const el = document.getElementById('a' + i);
    answers[i] = el ? el.value : '';
  });
  return answers;
}

function saveDraft() {
  try {
    localStorage.setItem(draftKey, JSON.stringify({
      answers: collectAnswers(),
      tab_switches: tabSwitches,
      saved_at: Date.now()
    }));
  } catch (e) {}
}

function restoreDraft() {
  try {
    const raw = localStorage.getItem(draftKey);
    if (!raw) return;
    const draft = JSON.parse(raw);
    if (draft && draft.answers) {
      qs.forEach((q, i) => {
        const el = document.getElementById('a' + i);
        if (el && typeof draft.answers[i] === 'string') el.value = draft.answers[i];
      });
    }
    if (draft && Number.isInteger(draft.tab_switches)) {
      tabSwitches = draft.tab_switches;
      document.getElementById('ts').value = tabSwitches;
    }
  } catch (e) {}
}

async function submitForm() {
  if (submitting || submitted) return;
  submitting = true;
  const btn = document.getElementById('submitBtn');
  if (btn) {
    btn.disabled = true;
    btn.textContent = 'Submitting...';
  }
  try {
    const response = await fetch(submitUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrfToken
      },
      body: JSON.stringify({ answers: collectAnswers(), tab_switches: tabSwitches })
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(data.error || 'Submission failed');
    submitted = true;
    try { localStorage.removeItem(draftKey); } catch (e) {}
    alert('Submitted: ' + (data.pass_fail || 'unknown'));
    window.location = statusUrl;
  } catch (e) {
    submitting = false;
    if (btn) {
      btn.disabled = false;
      btn.textContent = 'Submit';
    }
    alert('Could not submit. Please try again.');
  }
}

function startQuestionTimer(i, totalSeconds) {
  const el = document.getElementById('t' + i);
  const deadline = Date.now() + totalSeconds * 1000;
  let finished = false;
  let intervalId = null;

  function tick() {
    if (finished) return;
    const remaining = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
    if (el) el.textContent = formatTime(remaining);
    if (remaining <= 0) {
      finished = true;
      if (intervalId !== null) clearInterval(intervalId);
      if (!submitting) submitForm();
    }
  }

  intervalId = setInterval(tick, 500);
  tick();
  return intervalId;
}

restoreDraft();

qs.forEach((q, i) => {
  const minutes = Number(q.minutes) > 0 ? Math.round(Number(q.minutes)) : 5;
  startQuestionTimer(i, minutes * 60);
});

document.addEventListener('input', () => {
  if (saveTimer) clearTimeout(saveTimer);
  saveTimer = setTimeout(saveDraft, 500);
});

document.addEventListener('visibilitychange', () => {
  if (document.hidden) {
    tabSwitches += 1;
    document.getElementById('ts').value = tabSwitches;
    saveDraft();
  }
});

window.addEventListener('pagehide', saveDraft);

['copy', 'cut', 'paste'].forEach((event) => {
  document.addEventListener(event, (e) => e.preventDefault());
});
document.addEventListener('contextmenu', (e) => e.preventDefault());

document.getElementById('ivForm').addEventListener('submit', (e) => {
  e.preventDefault();
  submitForm();
});
</script>
</body>
</html>