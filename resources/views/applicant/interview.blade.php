@extends('applicant.layout')

@php
    $rawQuestions = $interview->questions ?? ($template->questions ?? []);
    $questions = array_values(is_array($rawQuestions) ? $rawQuestions : []);
    $totalQuestions = count($questions);
    $totalMinutes = 0;
    foreach ($questions as $qItem) {
        if (isset($qItem['timeLimitSeconds']) && (int) $qItem['timeLimitSeconds'] > 0) {
            $totalMinutes += (int) ceil(((int) $qItem['timeLimitSeconds']) / 60);
        } else {
            $totalMinutes += max(1, (int) ($qItem['minutes'] ?? 5));
        }
    }
    $draftKey = 'interview_draft_' . ($interview->id ?? $token);
    $applicantName = isset($applicant) ? strtoupper($applicant->name) : __('CANDIDATE');
@endphp

@section('title', $interview->title . ' | ' . config('app.name', 'Your CPA Expert'))

@section('styles')
<style>
    .iv-progress-wrap {
        width: 100%;
        height: 6px;
        background: #28303f;
        border-radius: 999px;
        overflow: hidden;
        margin: 12px 0 18px;
    }
    .iv-progress-bar {
        height: 100%;
        background: linear-gradient(90deg, #fecc56, #f0a500);
        width: 0%;
        transition: width 0.25s ease;
    }
    .iv-header-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: #94a3b8;
    }
    .iv-timer-card {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #11151e;
        border: 1px solid #28303f;
        border-radius: 10px;
        padding: 14px 18px;
        margin-bottom: 22px;
    }
    .iv-timer-label {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 1px;
        text-transform: uppercase;
        color: #94a3b8;
    }
    .iv-timer-value {
        font-size: 22px;
        font-weight: 800;
        font-variant-numeric: tabular-nums;
        color: #fecc56;
    }
    .iv-timer-value.is-urgent { color: #ef4444; }
    .iv-question-text {
        font-size: 19px;
        font-weight: 700;
        line-height: 1.4;
        color: #ffffff;
        margin: 0 0 18px;
    }
    .iv-textarea {
        width: 100%;
        min-height: 180px;
        background: #0b0e14;
        border: 1px solid #28303f;
        border-radius: 10px;
        padding: 14px;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 14px;
        line-height: 1.55;
        color: #f1f5f9;
        resize: vertical;
    }
    .iv-textarea:focus {
        outline: none;
        border-color: #fecc56;
        box-shadow: 0 0 0 3px rgba(254, 204, 86, 0.16);
    }
    .iv-meta-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin: 8px 0 20px;
        font-size: 12px;
        color: #94a3b8;
    }
    .iv-tab-warning {
        display: none;
        background: rgba(239, 68, 68, 0.12);
        border: 1px solid rgba(239, 68, 68, 0.35);
        color: #fca5a5;
        font-size: 12.5px;
        padding: 10px 14px;
        border-radius: 10px;
        margin-bottom: 16px;
    }
    .iv-hidden { display: none !important; }
</style>
@endsection

@section('content')
    <!-- Step 1: Assessment Intro Screen -->
    <div id="ivIntroScreen">
        <span class="cp-kicker">{{ __('Candidate Assessment') }}</span>
        <h1 class="cp-title">{{ $interview->title }}</h1>
        <p class="cp-subtitle">{{ __('Welcome,') }} {{ $applicantName }}.</p>

        <div class="cp-panel">
            <h4 style="margin:0 0 8px;font-size:15px;font-weight:700;color:#ffffff;">{{ __('Before you begin') }}</h4>
            <p style="margin:0 0 12px;font-size:13.5px;font-weight:600;color:#fecc56;">{{ $interview->title }}</p>
            <p style="margin:0 0 16px;font-size:14px;color:#cbd5e1;white-space:pre-line;">
                {{ $interview->instructions ?: "Please read each question carefully and provide a clear, thoughtful response based on your own experience, knowledge, and ideas. This assessment contains {$totalQuestions} questions. You will have 5 minutes to answer each question ({$totalMinutes} minutes total).\n\nYou may plan your response before submitting each answer, but each question must be completed within its own 5-minute time limit. Please answer in your own words, use practical examples where possible, and explain your reasoning. Your responses will be reviewed by the recruitment team. Once you submit the assessment, you will not be able to edit your answers." }}
            </p>
            <div style="border-top:1px solid #28303f;padding-top:12px;display:flex;flex-wrap:wrap;gap:14px;font-size:12.5px;color:#94a3b8;">
                <span><i class="far fa-clock"></i> {{ __('Individual question time limits apply') }}</span>
                <span><strong style="color:#ffffff;">{{ $totalQuestions }} {{ __('questions') }} &middot; {{ $totalMinutes }} {{ __('minutes total') }}</strong></span>
            </div>
        </div>

        <button type="button" id="startAssessmentBtn" class="cp-btn cp-btn-primary">
            {{ __('Start assessment') }}
        </button>

        <div class="cp-privacy">
            <i class="fas fa-shield-alt"></i>
            <span>{{ __('Your answers are private and visible only to the recruitment team.') }}</span>
        </div>
    </div>

    <!-- Step 2: Active One-Question-At-A-Time Screen -->
    <div id="ivQuestionScreen" class="iv-hidden">
        <div class="iv-header-row">
            <span>{{ $interview->title }}</span>
            <span id="ivStepCounter">QUESTION 1 OF {{ $totalQuestions }}</span>
        </div>
        <div class="iv-progress-wrap">
            <div class="iv-progress-bar" id="ivProgressBar"></div>
        </div>

        <div class="iv-timer-card">
            <span class="iv-timer-label"><i class="far fa-clock"></i> {{ __('Time Remaining') }}</span>
            <span class="iv-timer-value" id="ivTimerDisplay">5:00</span>
        </div>

        <div class="iv-tab-warning" id="ivTabWarning">
            <i class="fas fa-exclamation-triangle"></i>
            {{ __('Tab switching is monitored during this assessment. Please stay on this window.') }}
        </div>

        <form id="ivForm">
            @foreach($questions as $i => $q)
                <div class="iv-q-pane {{ $i === 0 ? '' : 'iv-hidden' }}" id="ivPane{{ $i }}">
                    <h2 class="iv-question-text">{{ $q['text'] ?? $q['question'] ?? '' }}</h2>
                    <label for="a{{ $i }}" style="display:block;font-size:12.5px;font-weight:700;margin-bottom:8px;color:#334155;">
                        {{ __('Your response') }}
                    </label>
                    <textarea id="a{{ $i }}" name="answers[{{ $i }}]" maxlength="12000" class="iv-textarea"
                              placeholder="{{ __('Type your answer here. Explain your thinking and include practical examples where helpful.') }}"></textarea>
                    <div class="iv-meta-row">
                        <span id="charCount{{ $i }}">0/12,000 characters</span>
                        <span>{{ __('One submission per question') }}</span>
                    </div>
                </div>
            @endforeach
            <input type="hidden" name="tab_switches" id="ts" value="0">

            <button type="button" id="nextQuestionBtn" class="cp-btn cp-btn-primary">
                {{ $totalQuestions > 1 ? __('Submit Answer & Next Question') : __('Submit Assessment') }}
            </button>
        </form>
    </div>
@endsection

@section('scripts')
<script>
const qs = @json($questions);
const draftKey = @json($draftKey);
const serverDraft = @json($serverDraft ?? null);
const draftUrl = @json(route('applicant.interview.draft', $token));
const submitUrl = @json(route('applicant.interview.submit', $token));
const statusUrl = @json('/apply/status/' . $token);
const csrfToken = @json(csrf_token());

let currentIdx = 0;
let tabSwitches = 0;
let submitting = false;
let submitted = false;
let activeTimer = null;
let started = false;
let saveTimer = null;

function formatTime(totalSeconds) {
    const minutes = Math.floor(totalSeconds / 60);
    const seconds = totalSeconds % 60;
    return minutes + ':' + String(seconds).padStart(2, '0');
}

function getQuestionSeconds(q) {
    if (q && Number(q.timeLimitSeconds) > 0) return Math.round(Number(q.timeLimitSeconds));
    const mins = q && Number(q.minutes) > 0 ? Math.round(Number(q.minutes)) : 5;
    return mins * 60;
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
    const payload = {
        answers: collectAnswers(),
        tab_switches: tabSwitches,
        current_index: currentIdx,
        saved_at: Date.now()
    };
    try {
        localStorage.setItem(draftKey, JSON.stringify(payload));
    } catch (e) {}
    fetch(draftUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify(payload)
    }).catch(() => {});
}

function restoreDraft() {
    let draft = serverDraft || null;
    try {
        const raw = localStorage.getItem(draftKey);
        if (raw) {
            const local = JSON.parse(raw);
            if (!draft) draft = local;
            else if (local && local.answers) {
                draft.answers = Object.assign({}, draft.answers, local.answers);
            }
        }
    } catch (e) {}
    if (draft && draft.answers) {
        qs.forEach((q, i) => {
            const el = document.getElementById('a' + i);
            if (el && typeof draft.answers[i] === 'string') {
                el.value = draft.answers[i];
                updateCharCount(i);
            }
        });
    }
    if (draft && Number.isInteger(draft.tab_switches)) {
        tabSwitches = draft.tab_switches;
        document.getElementById('ts').value = tabSwitches;
    }
}

function updateCharCount(i) {
    const el = document.getElementById('a' + i);
    const counter = document.getElementById('charCount' + i);
    if (el && counter) {
        counter.textContent = el.value.length.toLocaleString() + '/12,000 characters';
    }
}

function showQuestion(idx) {
    currentIdx = idx;
    qs.forEach((q, i) => {
        const pane = document.getElementById('ivPane' + i);
        if (pane) pane.classList.toggle('iv-hidden', i !== idx);
    });

    const stepEl = document.getElementById('ivStepCounter');
    if (stepEl) stepEl.textContent = 'QUESTION ' + (idx + 1) + ' OF ' + qs.length;

    const progressEl = document.getElementById('ivProgressBar');
    if (progressEl && qs.length > 0) {
        progressEl.style.width = (((idx + 1) / qs.length) * 100) + '%';
    }

    const nextBtn = document.getElementById('nextQuestionBtn');
    if (nextBtn) {
        nextBtn.textContent = (idx < qs.length - 1) ? 'Submit Answer & Next Question' : 'Submit Assessment';
    }

    startTimerForQuestion(idx);
}

function startTimerForQuestion(idx) {
    if (activeTimer) clearInterval(activeTimer);
    const totalSeconds = getQuestionSeconds(qs[idx]);
    const deadline = Date.now() + totalSeconds * 1000;
    const display = document.getElementById('ivTimerDisplay');

    function tick() {
        const remaining = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
        if (display) {
            display.textContent = formatTime(remaining);
            display.classList.toggle('is-urgent', remaining <= 60);
        }
        if (remaining <= 0) {
            clearInterval(activeTimer);
            activeTimer = null;
            advanceOrSubmit();
        }
    }
    tick();
    activeTimer = setInterval(tick, 500);
}

function advanceOrSubmit() {
    saveDraft();
    if (currentIdx < qs.length - 1) {
        showQuestion(currentIdx + 1);
    } else {
        submitForm();
    }
}

async function submitForm() {
    if (submitting || submitted) return;
    submitting = true;
    if (activeTimer) clearInterval(activeTimer);

    const btn = document.getElementById('nextQuestionBtn');
    if (btn) {
        btn.disabled = true;
        btn.textContent = 'Submitting assessment...';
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
        window.location = statusUrl;
    } catch (e) {
        submitting = false;
        if (btn) {
            btn.disabled = false;
            btn.textContent = 'Submit Assessment';
        }
        alert('Could not submit your assessment. Please check your connection and try again.');
    }
}

restoreDraft();

qs.forEach((q, i) => {
    const el = document.getElementById('a' + i);
    if (el) {
        el.addEventListener('input', () => {
            updateCharCount(i);
            if (saveTimer) clearTimeout(saveTimer);
            saveTimer = setTimeout(saveDraft, 400);
        });
    }
});

document.getElementById('startAssessmentBtn').addEventListener('click', () => {
    started = true;
    document.getElementById('ivIntroScreen').classList.add('iv-hidden');
    document.getElementById('ivQuestionScreen').classList.remove('iv-hidden');
    if (qs.length === 0) {
        submitForm();
        return;
    }
    showQuestion(0);
});

document.getElementById('nextQuestionBtn').addEventListener('click', advanceOrSubmit);

document.addEventListener('visibilitychange', () => {
    if (started && !submitted && document.hidden) {
        tabSwitches += 1;
        document.getElementById('ts').value = tabSwitches;
        const warn = document.getElementById('ivTabWarning');
        if (warn) warn.style.display = 'block';
        saveDraft();
    }
});

window.addEventListener('pagehide', saveDraft);

['copy', 'cut', 'paste'].forEach((ev) => {
    document.addEventListener(ev, (e) => e.preventDefault());
});
document.addEventListener('contextmenu', (e) => e.preventDefault());
</script>
@endsection
