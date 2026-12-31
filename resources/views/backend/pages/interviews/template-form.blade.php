@extends('backend.layouts.master-layout')

@section('title', $template ? 'Edit Interview Template' : 'Create Interview Template')

@section('page-css')
<style>
    .question-row { border: 1px solid #dee2e6; border-radius: .5rem; padding: 1rem; margin-bottom: 1rem; background: #f8f9fa; }
    .question-row .remove-question { color: #dc3545; cursor: pointer; }
    .question-row .remove-question:hover { color: #bd2130; }
    .minutes-input { width: 70px; display: inline-block; }
    .default-instructions { font-size: .85rem; color: #6c757d; background: #f8f9fa; padding: 1rem; border-radius: .5rem; border: 1px dashed #dee2e6; margin-bottom: 1rem; }
</style>
@endsection

@section('content')
<div id="wrapper-content">
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">{{ $template ? 'Edit' : 'Create' }} Interview Template</h4>
            <p class="text-muted mb-0 small">{{ $template ? 'Modify questions, instructions, and assessment settings.' : 'Build a new interview question template for applicant assessments.' }}</p>
        </div>
        <a href="{{ route('admin.recruitment.interviews.templates') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left mr-1"></i> Back to Templates
        </a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ $template ? route('admin.recruitment.interviews.templates.update', $template->id) : route('admin.recruitment.interviews.templates.store') }}">
                @csrf
                @if($template) @method('PUT') @endif

                <div class="form-group">
                    <label class="font-weight-bold">Template Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control" value="{{ old('title', $template->title ?? null) }}" required placeholder="e.g. Staff Accountant Assessment">
                </div>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="font-weight-bold">Role Target</label>
                        <input type="text" name="role_target" class="form-control" value="{{ old('role_target', $template->role_target ?? null) }}" placeholder="e.g. Staff Accountant">
                    </div>
                    <div class="form-group col-md-6">
                        <label class="font-weight-bold">Stage</label>
                        <select name="stage" class="form-control">
                            <option value="">Select stage</option>
                            <option value="screening" {{ old('stage', $template->stage ?? null) === 'screening' ? 'selected' : '' }}>Screening</option>
                            <option value="technical" {{ old('stage', $template->stage ?? null) === 'technical' ? 'selected' : '' }}>Technical</option>
                            <option value="final" {{ old('stage', $template->stage ?? null) === 'final' ? 'selected' : '' }}>Final</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">Pass Threshold (%)</label>
                        <input type="number" name="pass_threshold" class="form-control" value="{{ old('pass_threshold', $template->pass_threshold ?? 70) }}" min="0" max="100">
                    </div>
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">Max Attempts</label>
                        <input type="number" name="max_attempts" class="form-control" value="{{ old('max_attempts', $template->max_attempts ?? 1) }}" min="1">
                    </div>
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">Status</label>
                        <select name="status" class="form-control">
                            <option value="active" {{ old('status', $template->status ?? 'active') === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="draft" {{ old('status', $template->status ?? 'active') === 'draft' ? 'selected' : '' }}>Draft</option>
                            <option value="archived" {{ old('status', $template->status ?? 'active') === 'archived' ? 'selected' : '' }}>Archived</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="font-weight-bold">Assessment Instructions</label>
                    <textarea name="instructions" class="form-control" rows="8" placeholder="Default instructions will be used if left blank.">{{ old('instructions', $template->instructions ?? null) }}</textarea>
                    <div class="default-instructions mt-2">
                        <strong>Default instructions:</strong> Please read each question carefully and provide a clear, thoughtful response based on your own experience, knowledge, and ideas. This assessment contains three questions. You will have 5 minutes to answer each question (15 minutes total).

You may plan your response before submitting each answer, but each question must be completed within its own 5-minute time limit. Please answer in your own words, use practical examples where possible, and explain your reasoning. Your responses will be reviewed by the recruitment team. Once you submit the assessment, you will not be able to edit your answers.
                    </div>
                </div>

                <div class="form-group">
                    <label class="font-weight-bold d-flex justify-content-between align-items-center">
                        Interview Questions
                        <button type="button" id="addQuestionBtn" class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-plus mr-1"></i> Add Question
                        </button>
                    </label>
                    <div id="questionsContainer">
                        @php
                            $questions = old('questions', $template->questions ?? []);
                            if (empty($questions)) {
                                $questions = [['q' => '', 'minutes' => 5], ['q' => '', 'minutes' => 5], ['q' => '', 'minutes' => 5]];
                            }
                        @endphp
                        @foreach($questions as $index => $q)
                        <div class="question-row" id="question-row-{{ $index }}">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <strong class="text-secondary">Question {{ $index + 1 }}</strong>
                                <button type="button" class="remove-question" onclick="removeQuestion({{ $index }})"><i class="fas fa-times"></i></button>
                            </div>
                            <div class="form-row">
                                <div class="form-group col-md-9">
                                    <label class="font-weight-bold small">Question Text</label>
                                    <textarea name="questions[{{ $index }}][q]" class="form-control" rows="2">{{ old('questions.' . $index . '.q', $q['q'] ?? null) }}</textarea>
                                </div>
                                <div class="form-group col-md-3">
                                    <label class="font-weight-bold small">Minutes</label>
                                    <input type="number" name="questions[{{ $index }}][minutes]" class="form-control minutes-input" value="{{ old('questions.' . $index . '.minutes', $q['minutes'] ?? 5) }}" min="1">
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    <div class="mt-2 text-muted small">
                        Tip: Each question gets its own timer during the applicant assessment.
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save mr-1"></i> {{ $template ? 'Update Template' : 'Create Template' }}
                    </button>
                    <a href="{{ route('admin.recruitment.interviews.templates') }}" class="btn btn-secondary ml-2">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
</div>
@endsection

@section('page-script')
<script>
    let questionCount = {{ $questions ? count($questions) : 3 }};

    function addQuestion() {
        const container = document.getElementById('questionsContainer');
        const row = document.createElement('div');
        row.className = 'question-row';
        row.id = 'question-row-' + questionCount;
        row.innerHTML = `
            <div class="d-flex justify-content-between align-items-start mb-2">
                <strong class="text-secondary">Question ${questionCount + 1}</strong>
                <button type="button" class="remove-question" onclick="removeQuestion(${questionCount})"><i class="fas fa-times"></i></button>
            </div>
            <div class="form-row">
                <div class="form-group col-md-9">
                    <label class="font-weight-bold small">Question Text</label>
                    <textarea name="questions[${questionCount}][q]" class="form-control" rows="2"></textarea>
                </div>
                <div class="form-group col-md-3">
                    <label class="font-weight-bold small">Minutes</label>
                    <input type="number" name="questions[${questionCount}][minutes]" class="form-control minutes-input" value="5" min="1">
                </div>
            </div>
        `;
        container.appendChild(row);
        questionCount++;
        updateQuestionNumbers();
    }

    function removeQuestion(index) {
        const row = document.getElementById('question-row-' + index);
        if (row) row.remove();
        updateQuestionNumbers();
    }

    function updateQuestionNumbers() {
        const rows = document.querySelectorAll('#questionsContainer .question-row');
        rows.forEach((row, i) => {
            const label = row.querySelector('.text-secondary');
            if (label) label.innerText = 'Question ' + (i + 1);
            const inputs = row.querySelectorAll('textarea, input');
            inputs.forEach(input => {
                const name = input.getAttribute('name');
                if (name) {
                    const newName = name.replace(/questions\[\d+\]/, 'questions[' + i + ']');
                    input.setAttribute('name', newName);
                }
            });
        });
        questionCount = rows.length;
    }

    document.getElementById('addQuestionBtn').addEventListener('click', addQuestion);
</script>
</script>
@endsection