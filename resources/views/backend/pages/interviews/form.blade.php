@extends('backend.layouts.master-layout')

@section('title', $interview ? 'Edit Interview' : 'Create Interview')

@section('content')
<div id="wrapper-content">
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="text-white mb-0">{{ $interview ? 'Edit Interview' : 'Create Interview' }}</h4>
        <a href="{{ route('admin.recruitment.interviews.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left mr-1"></i> Back to Interviews
        </a>
    </div>

    <div class="card bg-dark text-white border-secondary shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ $interview ? route('admin.recruitment.interviews.update', $interview->id) : route('admin.recruitment.interviews.store') }}">
                @csrf
                @if($interview)
                    @method('PUT')
                @endif

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Interview Title</label>
                        <input type="text" name="title" class="form-control bg-dark text-white border-secondary"
                               value="{{ old('title', $interview?->title) }}" required>
                    </div>
                    <div class="form-group col-md-3">
                        <label>Stage</label>
                        <select name="stage" class="form-control bg-dark text-white border-secondary">
                            @foreach(['screening', 'technical', 'final'] as $st)
                                <option value="{{ $st }}" {{ old('stage', $interview?->stage ?? 'screening') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label>Status</label>
                        <select name="status" class="form-control bg-dark text-white border-secondary">
                            @foreach(['active', 'draft', 'archived'] as $s)
                                <option value="{{ $s }}" {{ old('status', $interview?->status ?? 'active') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Based on Template (optional)</label>
                        <select name="template_id" class="form-control bg-dark text-white border-secondary">
                            <option value="">None / Custom</option>
                            @foreach($templates as $tpl)
                                <option value="{{ $tpl->id }}" {{ old('template_id', $interview?->template_id) == $tpl->id ? 'selected' : '' }}>{{ $tpl->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label>Max Attempts</label>
                        <input type="number" name="max_attempts" min="1" class="form-control bg-dark text-white border-secondary"
                               value="{{ old('max_attempts', $interview?->max_attempts ?? 1) }}">
                    </div>
                </div>

                <div class="form-group">
                    <label>Assessment Instructions (shown on applicant "Before you begin" screen)</label>
                    <textarea name="instructions" rows="4" class="form-control bg-dark text-white border-secondary">{{ old('instructions', $interview?->instructions) }}</textarea>
                </div>

                <hr class="border-secondary">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="mb-0 text-warning">Interview Questions &amp; Time Limits</h6>
                    <button type="button" class="btn btn-sm btn-outline-warning" id="addQRowBtn">
                        <i class="fas fa-plus mr-1"></i> Add Question
                    </button>
                </div>

                <div id="questionRowsContainer">
                    @php
                        $existingQuestions = old('questions', $interview?->questions ?? [['question' => '', 'minutes' => 5]]);
                    @endphp
                    @foreach($existingQuestions as $idx => $q)
                    @php
                        $qText = $q['question'] ?? $q['q'] ?? $q['text'] ?? '';
                        $qMins = isset($q['minutes']) ? $q['minutes'] : (isset($q['timeLimitSeconds']) ? (int) ceil($q['timeLimitSeconds'] / 60) : 5);
                    @endphp
                    <div class="form-row align-items-start mb-2 q-row">
                        <div class="col-md-9">
                            <textarea name="questions[{{ $idx }}][question]" rows="2" class="form-control bg-dark text-white border-secondary" placeholder="Enter question text...">{{ $qText }}</textarea>
                        </div>
                        <div class="col-md-2">
                            <input type="number" name="questions[{{ $idx }}][minutes]" min="1" max="60" class="form-control bg-dark text-white border-secondary" value="{{ $qMins }}" title="Minutes">
                            <small class="text-muted">minutes</small>
                        </div>
                        <div class="col-md-1">
                            <button type="button" class="btn btn-sm btn-outline-danger remove-q-row"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                    @endforeach
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-warning font-weight-bold text-dark px-4">
                        <i class="fas fa-save mr-1"></i> {{ $interview ? 'Save Changes' : 'Create Interview' }}
                    </button>
                    <a href="{{ route('admin.recruitment.interviews.index') }}" class="btn btn-secondary ml-2">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
</div>
@endsection

@section('page-script')
<script>
    var qIndex = document.querySelectorAll('#questionRowsContainer .q-row').length;
    document.getElementById('addQRowBtn').addEventListener('click', function() {
        var row = document.createElement('div');
        row.className = 'form-row align-items-start mb-2 q-row';
        row.innerHTML =
            '<div class="col-md-9"><textarea name="questions[' + qIndex + '][question]" rows="2" class="form-control bg-dark text-white border-secondary" placeholder="Enter question text..."></textarea></div>' +
            '<div class="col-md-2"><input type="number" name="questions[' + qIndex + '][minutes]" min="1" max="60" class="form-control bg-dark text-white border-secondary" value="5" title="Minutes"><small class="text-muted">minutes</small></div>' +
            '<div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger remove-q-row"><i class="fas fa-trash"></i></button></div>';
        document.getElementById('questionRowsContainer').appendChild(row);
        qIndex++;
    });
    document.addEventListener('click', function(e) {
        var btn = e.target.closest('.remove-q-row');
        if (btn) {
            var rows = document.querySelectorAll('#questionRowsContainer .q-row');
            if (rows.length > 1) btn.closest('.q-row').remove();
        }
    });
</script>
@endsection
