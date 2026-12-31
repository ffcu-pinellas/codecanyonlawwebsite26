<?php

namespace App\Http\Controllers\AdminControllers;

use App\Http\Controllers\Controller;
use App\Models\Interview;
use App\Models\InterviewSubmission;
use App\Models\InterviewTemplate;
use Illuminate\Http\Request;

class AdminInterviewController extends Controller
{
    public function index()
    {
        $interviews = Interview::with('template', 'submissions')->latest()->get();
        $templates = InterviewTemplate::all();
        return view('backend.pages.interviews.index', compact('interviews', 'templates'));
    }

    public function create()
    {
        $templates = InterviewTemplate::orderBy('title')->get();
        $interview = null;
        return view('backend.pages.interviews.form', compact('interview', 'templates'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'template_id' => 'nullable|exists:interview_templates,id',
            'stage' => 'nullable|string|max:100',
            'status' => 'required|in:active,draft,archived',
            'instructions' => 'nullable|string',
            'max_attempts' => 'nullable|integer|min:1',
            'questions' => 'nullable|array',
            'questions.*.question' => 'nullable|string',
            'questions.*.minutes' => 'nullable|integer|min:1',
        ]);

        $questions = [];
        $order = 1;
        foreach (($validated['questions'] ?? []) as $q) {
            if (!empty(trim($q['question'] ?? ''))) {
                $mins = max(1, (int) ($q['minutes'] ?? 5));
                $questions[] = [
                    'id' => $order,
                    'order' => $order,
                    'question' => trim($q['question']),
                    'timeLimitSeconds' => $mins * 60,
                    'minutes' => $mins,
                ];
                $order++;
            }
        }

        Interview::create([
            'title' => $validated['title'],
            'template_id' => $validated['template_id'] ?? null,
            'stage' => $validated['stage'] ?? 'screening',
            'status' => $validated['status'],
            'instructions' => $validated['instructions'] ?? null,
            'max_attempts' => $validated['max_attempts'] ?? 1,
            'questions' => $questions,
            'created_by' => \Illuminate\Support\Facades\Auth::id(),
        ]);

        return redirect()->route('admin.recruitment.interviews.index')->with('success', 'Interview created.');
    }

    public function edit($id)
    {
        $interview = Interview::findOrFail($id);
        $templates = InterviewTemplate::orderBy('title')->get();
        return view('backend.pages.interviews.form', compact('interview', 'templates'));
    }

    public function update(Request $request, $id)
    {
        $interview = Interview::findOrFail($id);
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'template_id' => 'nullable|exists:interview_templates,id',
            'stage' => 'nullable|string|max:100',
            'status' => 'required|in:active,draft,archived',
            'instructions' => 'nullable|string',
            'max_attempts' => 'nullable|integer|min:1',
            'questions' => 'nullable|array',
            'questions.*.question' => 'nullable|string',
            'questions.*.minutes' => 'nullable|integer|min:1',
        ]);

        $questions = [];
        $order = 1;
        foreach (($validated['questions'] ?? []) as $q) {
            if (!empty(trim($q['question'] ?? ''))) {
                $mins = max(1, (int) ($q['minutes'] ?? 5));
                $questions[] = [
                    'id' => $order,
                    'order' => $order,
                    'question' => trim($q['question']),
                    'timeLimitSeconds' => $mins * 60,
                    'minutes' => $mins,
                ];
                $order++;
            }
        }

        $interview->update([
            'title' => $validated['title'],
            'template_id' => $validated['template_id'] ?? null,
            'stage' => $validated['stage'] ?? $interview->stage,
            'status' => $validated['status'],
            'instructions' => $validated['instructions'] ?? null,
            'max_attempts' => $validated['max_attempts'] ?? $interview->max_attempts ?? 1,
            'questions' => $questions,
        ]);

        return redirect()->route('admin.recruitment.interviews.index')->with('success', 'Interview updated.');
    }

    public function destroy($id)
    {
        Interview::findOrFail($id)->delete();
        return redirect()->route('admin.recruitment.interviews.index')->with('success', 'Interview deleted.');
    }

    public function review($id)
    {
        $submission = InterviewSubmission::with('applicant', 'interview', 'interview.template')->findOrFail($id);
        return view('backend.pages.interviews.review', compact('submission'));
    }

    public function reviewStore(Request $request, $id)
    {
        $submission = InterviewSubmission::findOrFail($id);
        $submission->scores = $request->input('scores', []);
        $submission->reviewer_notes = $request->input('reviewer_comments');
        $submission->score = $request->input('overall_score');
        $submission->pass_fail = $request->input('pass_fail', $submission->pass_fail);
        $submission->reviewed_by = \Illuminate\Support\Facades\Auth::id();
        $submission->reviewed_at = now();
        $submission->status = 'reviewed';
        $submission->save();

        return redirect()->route('admin.recruitment.interviews.index')->with('success', 'Review saved.');
    }

    public function analytics()
    {
        $subs = InterviewSubmission::all();
        $total = $subs->count();
        $passed = $subs->where('pass_fail', 'pass')->count();
        $failed = $subs->where('pass_fail', 'fail')->count();
        $avg = $subs->avg('score') ?? 0;
        return view('backend.pages.interviews.analytics', compact('total', 'passed', 'failed', 'avg'));
    }

    public function templates()
    {
        $templates = InterviewTemplate::with('interviews')->latest()->get();
        return view('backend.pages.interviews.templates', compact('templates'));
    }

    public function templateCreate()
    {
        return view('backend.pages.interviews.template-form');
    }

    public function templateStore(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'role_target' => 'nullable|string|max:255',
            'stage' => 'nullable|string|max:100',
            'instructions' => 'nullable|string',
            'pass_threshold' => 'nullable|integer|min:0|max:100',
            'max_attempts' => 'nullable|integer|min:1',
            'status' => 'nullable|in:active,draft,archived',
            'questions' => 'nullable|array',
            'questions.*.q' => 'nullable|string',
            'questions.*.minutes' => 'nullable|integer|min:1',
        ]);

        $questions = [];
        foreach (($validated['questions'] ?? []) as $q) {
            if (!empty($q['q'])) {
                $questions[] = [
                    'q' => $q['q'],
                    'minutes' => (int)($q['minutes'] ?? 5),
                ];
            }
        }

        InterviewTemplate::create([
            'title' => $validated['title'],
            'role_target' => $validated['role_target'] ?? null,
            'stage' => $validated['stage'] ?? null,
            'instructions' => $validated['instructions'] ?? 'Please read each question carefully and provide a clear, thoughtful response based on your own experience, knowledge, and ideas. This assessment contains three questions. You will have 5 minutes to answer each question (15 minutes total).

You may plan your response before submitting each answer, but each question must be completed within its own 5-minute time limit. Please answer in your own words, use practical examples where possible, and explain your reasoning. Your responses will be reviewed by the recruitment team. Once you submit the assessment, you will not be able to edit your answers.',
            'pass_threshold' => $validated['pass_threshold'] ?? 70,
            'max_attempts' => $validated['max_attempts'] ?? 1,
            'status' => $validated['status'] ?? 'active',
            'questions' => $questions,
            'created_by' => \Illuminate\Support\Facades\Auth::id(),
        ]);

        return redirect()->route('admin.recruitment.interviews.templates')->with('success', 'Interview template created.');
    }

    public function templateEdit($id)
    {
        $template = InterviewTemplate::findOrFail($id);
        return view('backend.pages.interviews.template-form', compact('template'));
    }

    public function templateUpdate(Request $request, $id)
    {
        $template = InterviewTemplate::findOrFail($id);
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'role_target' => 'nullable|string|max:255',
            'stage' => 'nullable|string|max:100',
            'instructions' => 'nullable|string',
            'pass_threshold' => 'nullable|integer|min:0|max:100',
            'max_attempts' => 'nullable|integer|min:1',
            'status' => 'nullable|in:active,draft,archived',
            'questions' => 'nullable|array',
            'questions.*.q' => 'nullable|string',
            'questions.*.minutes' => 'nullable|integer|min:1',
        ]);

        $questions = [];
        foreach (($validated['questions'] ?? []) as $q) {
            if (!empty($q['q'])) {
                $questions[] = [
                    'q' => $q['q'],
                    'minutes' => (int)($q['minutes'] ?? 5),
                ];
            }
        }

        $template->update([
            'title' => $validated['title'],
            'role_target' => $validated['role_target'] ?? null,
            'stage' => $validated['stage'] ?? null,
            'instructions' => $validated['instructions'] ?? $template->instructions,
            'pass_threshold' => $validated['pass_threshold'] ?? $template->pass_threshold,
            'max_attempts' => $validated['max_attempts'] ?? $template->max_attempts,
            'status' => $validated['status'] ?? $template->status,
            'questions' => $questions,
        ]);

        return redirect()->route('admin.recruitment.interviews.templates')->with('success', 'Interview template updated.');
    }

    public function templateDestroy($id)
    {
        $template = InterviewTemplate::findOrFail($id);
        $template->delete();
        return redirect()->route('admin.recruitment.interviews.templates')->with('success', 'Interview template deleted.');
    }
}
