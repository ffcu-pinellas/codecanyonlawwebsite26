@extends('backend.layouts.master-layout')

@section('title', 'Review Interview')

@section('page-css')
<style>
    .interview-shell .card {
        border-radius: .75rem;
        overflow: hidden;
    }
    .interview-shell .card-header {
        background-color: #fff;
        border-bottom: 1px solid #e9ecef;
        font-weight: 700;
    }
    .interview-shell .detail-label {
        font-size: .72rem;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #64748b;
    }
    .interview-shell .answer-item {
        padding: .9rem 1rem;
        border: 1px solid #e9ecef;
        border-left: 4px solid #2563eb;
        border-radius: .5rem;
        background: #fcfdff;
    }
    .interview-shell .answer-item + .answer-item {
        margin-top: .75rem;
    }
    .interview-shell .empty-state {
        padding: 2rem 1rem;
        text-align: center;
        color: #64748b;
    }
    .interview-shell .form-control:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 .2rem rgba(37, 99, 235, .15);
    }
</style>
@endsection

@section('content')
<div id="wrapper-content">
<div class="container-fluid interview-shell">
    @php
        $answers = $submission->answers ?? [];
        $questions = $submission->interview?->questions ?? [];
        if (!is_array($questions)) {
            $questions = [];
        }

        $reviewItems = [];
        foreach ($answers as $index => $answer) {
            $question = $questions[$index] ?? null;
            if (is_array($question)) {
                $questionText = $question['text'] ?? $question['question'] ?? '';
            } elseif (is_string($question)) {
                $questionText = $question;
            } else {
                $questionText = '';
            }

            if (is_array($answer)) {
                $answerText = $answer['answer'] ?? $answer['text'] ?? '';
                if ($answerText === '' && isset($answer['question'])) {
                    $questionText = $answer['question'];
                }
            } else {
                $answerText = (string) $answer;
            }

            $reviewItems[$index] = [
                'index' => $index,
                'question' => (string) $questionText,
                'answer' => (string) $answerText,
            ];
        }

        $scores = is_array($submission->scores ?? null) ? $submission->scores : [];
        $passFail = $submission->pass_fail;
        $passFailClass = $passFail === 'pass' ? 'badge-success' : ($passFail === 'fail' ? 'badge-danger' : 'badge-secondary');
        $passFailLabel = $passFail === 'pass' ? 'Pass' : ($passFail === 'fail' ? 'Fail' : 'Pending');
        $statusClass = ($submission->status ?? '') === 'reviewed' ? 'badge-success' : 'badge-info';
        $score = ($submission->score !== null && $submission->score !== '') ? number_format((float) $submission->score, 2) : '—';
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-1">Review Interview</h4>
            <ol class="breadcrumb breadcrumb-sm mb-0">
                <li class="breadcrumb-item"><a href="{{ route('admin.recruitment.interviews.index') }}">Interviews</a></li>
                <li class="breadcrumb-item active">Review</li>
            </ol>
        </div>
        <a href="{{ route('admin.recruitment.interviews.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left mr-1"></i> Back to Interviews
        </a>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Submission Overview</span>
            <span class="badge {{ $statusClass }}">{{ $submission->status ?: 'Pending' }}</span>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6 col-lg-4 mb-3">
                    <div class="detail-label">Applicant</div>
                    <div class="font-weight-bold">{{ $submission->applicant?->name ?? 'Unknown applicant' }}</div>
                    <div class="small text-muted">{{ $submission->applicant?->email ?? 'No email provided' }}</div>
                </div>
                <div class="col-md-6 col-lg-4 mb-3">
                    <div class="detail-label">Interview</div>
                    <div class="font-weight-bold">{{ $submission->interview?->title ?? 'Unknown interview' }}</div>
                    <div class="small text-muted">{{ $submission->interview?->template?->title ?? 'No template' }}</div>
                </div>
                <div class="col-md-6 col-lg-4 mb-3">
                    <div class="detail-label">Result</div>
                    <div class="d-flex align-items-center">
                        <span class="badge {{ $passFailClass }} mr-2">{{ $passFailLabel }}</span>
                        <span class="font-weight-bold">{{ $score }}<small class="text-muted font-weight-normal"> / 5</small></span>
                    </div>
                    <div class="small text-muted">Score from review</div>
                </div>
                <div class="col-md-6 col-lg-4 mb-3">
                    <div class="detail-label">Submitted</div>
                    <div class="font-weight-bold">{{ $submission->submitted_at ? $submission->submitted_at->format('M d, Y H:i') : 'Not submitted' }}</div>
                    <div class="small text-muted">Started {{ $submission->started_at ? $submission->started_at->format('M d, Y H:i') : '—' }}</div>
                </div>
                <div class="col-md-6 col-lg-4 mb-3">
                    <div class="detail-label">Reviewed At</div>
                    <div class="font-weight-bold">{{ $submission->reviewed_at ? $submission->reviewed_at->format('M d, Y H:i') : 'Not reviewed' }}</div>
                    <div class="small text-muted">By {{ $submission->reviewedBy?->name ?? '—' }}</div>
                </div>
                <div class="col-md-6 col-lg-4 mb-3">
                    <div class="detail-label">Session Details</div>
                    <div class="font-weight-bold">{{ $submission->tab_switches }} tab switches</div>
                    <div class="small text-muted">IP: {{ $submission->ip_address ?? '—' }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-7">
            <div class="card shadow-sm mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Candidate Answers</span>
                    <span class="badge badge-primary badge-pill">{{ count($reviewItems) }}</span>
                </div>
                <div class="card-body">
                    @forelse($reviewItems as $item)
                        <div class="answer-item">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <span class="font-weight-bold">Q{{ $item['index'] + 1 }}</span>
                                @if(array_key_exists($item['index'], $scores))
                                    <span class="badge badge-success">Score {{ (float) $scores[$item['index']] }}/5</span>
                                @endif
                            </div>
                            <p class="mb-1"><strong>Question:</strong> {{ $item['question'] ?: '—' }}</p>
                            <p class="mb-0"><strong>Answer:</strong> {{ $item['answer'] !== '' ? $item['answer'] : '—' }}</p>
                        </div>
                    @empty
                        <p class="text-muted mb-0">No answers were recorded for this submission.</p>
                    @endforelse
                </div>
            </div>

            @if($submission->reviewer_notes || $submission->reviewed_at)
                <div class="card shadow-sm">
                    <div class="card-header">Previous Review</div>
                    <div class="card-body">
                        <p class="mb-1"><strong>Reviewed by:</strong> {{ $submission->reviewedBy?->name ?? '—' }}</p>
                        <p class="mb-1"><strong>Reviewed at:</strong> {{ $submission->reviewed_at ? $submission->reviewed_at->format('M d, Y H:i') : '—' }}</p>
                        <p class="mb-0"><strong>Comments:</strong> {{ $submission->reviewer_notes ?: 'No comments recorded.' }}</p>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header">Rubric &amp; Review</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.recruitment.interviews.review.store', $submission->id) }}">
                        @csrf

                        <h6 class="font-weight-bold mb-3">Question Scores</h6>

                        @forelse($reviewItems as $item)
                            @php($previousScore = array_key_exists($item['index'], $scores) ? $scores[$item['index']] : null)
                            <div class="form-group">
                                <label for="score-{{ $item['index'] }}">Q{{ $item['index'] + 1 }} <span class="text-muted font-weight-normal">({{ Str::limit($item['question'], 70) }})</span></label>
                                <div class="input-group">
                                    <input type="number"
                                           id="score-{{ $item['index'] }}"
                                           name="scores[{{ $item['index'] }}]"
                                           class="form-control"
                                           min="1"
                                           max="5"
                                           step="1"
                                           required
                                           value="{{ old('scores.'.$item['index'], $previousScore) }}">
                                    <div class="input-group-append">
                                        <span class="input-group-text">/ 5</span>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="text-muted">No questions are available to score for this submission.</p>
                        @endforelse

                        <hr>

                        <div class="form-group">
                            <label for="reviewer_comments">Reviewer Comments</label>
                            <textarea id="reviewer_comments"
                                      name="reviewer_comments"
                                      class="form-control"
                                      rows="4"
                                      placeholder="Add feedback, notes, or context for this review.">{{ old('reviewer_comments', $submission->reviewer_notes) }}</textarea>
                        </div>

                        <div class="form-group">
                            <label for="overall_score">Overall Score (auto-calculated as % from question scores)</label>
                            <div class="input-group">
                                <input type="number"
                                       id="overall_score"
                                       name="overall_score"
                                       class="form-control"
                                       min="0"
                                       max="100"
                                       step="1"
                                       value="{{ old('overall_score', $submission->score !== null ? round((float) $submission->score) : '') }}"
                                       placeholder="Auto from Q scores">
                                <div class="input-group-append">
                                    <span class="input-group-text">% / 100</span>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="pass_fail">Pass / Fail</label>
                            <select id="pass_fail" name="pass_fail" class="form-control" required>
                                <option value="pass" @selected(old('pass_fail', $submission->pass_fail) === 'pass')>Pass</option>
                                <option value="fail" @selected(old('pass_fail', $submission->pass_fail) === 'fail')>Fail</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fas fa-check mr-1"></i> Submit Review
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
@endsection
