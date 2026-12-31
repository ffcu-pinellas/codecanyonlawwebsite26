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
        $submissions = InterviewSubmission::with('applicant', 'interview')->latest('submitted_at')->get();
        $templates = InterviewTemplate::all();
        return view('backend.pages.interviews.index', compact('interviews', 'submissions', 'templates'));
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
        $submission = InterviewSubmission::with('applicant', 'interview')->findOrFail($id);
        $rawScores = (array) $request->input('scores', []);
        $numericScores = array_map('floatval', array_filter($rawScores, fn ($v) => $v !== null && $v !== ''));

        // Correlate per-question 1–5 scores cleanly into a 0–100 percentage score
        if (!empty($numericScores)) {
            $maxPossible = count($numericScores) * 5;
            $percentScore = round((array_sum($numericScores) / $maxPossible) * 100, 2);
        } else {
            $rawOverall = (float) $request->input('overall_score', 0);
            $percentScore = $rawOverall <= 5 ? round(($rawOverall / 5) * 100, 2) : min(100, round($rawOverall, 2));
        }

        $passFail = $request->input('pass_fail', $percentScore >= 70 ? 'pass' : 'fail');

        $submission->scores = $rawScores;
        $submission->reviewer_notes = $request->input('reviewer_comments');
        $submission->score = $percentScore;
        $submission->pass_fail = $passFail;
        $submission->reviewed_by = \Illuminate\Support\Facades\Auth::id();
        $submission->reviewed_at = now();
        $submission->status = 'reviewed';
        $submission->save();

        // Sync score & status onto the Applicant record
        if ($submission->applicant) {
            $applicant = $submission->applicant;
            $applicant->score = $percentScore;
            $applicant->decision_notes = $request->input('reviewer_comments') ?: $applicant->decision_notes;
            if (in_array($applicant->status, ['under_review', 'interview_pending', 'interview_submitted'])) {
                $applicant->status = $passFail === 'pass' ? 'approved' : 'on_hold';
            }
            $applicant->decided_by = \Illuminate\Support\Facades\Auth::id();
            $applicant->decided_at = now();
            $applicant->save();

            // Send review-completed email to applicant using company layout
            try {
                $appName = config('app.name', 'Your CPA Expert');
                $portalUrl = url('/apply/status/' . $applicant->token);
                $html = view('emails.layouts.base', [
                    'appName' => $appName,
                    'app_url' => config('app.url'),
                    'companyLogoHtml' => '<strong>' . e($appName) . '</strong>',
                    'companyAddress' => config('app.address', '702 Philadelphia Avenue, Holladay, Utah'),
                    'companyPhone' => config('app.phone', ''),
                    'companyEmail' => config('app.email', 'info@yourcpaexpert.store'),
                    'slot' => '<h2 style="color:#111827;margin-top:0;">Assessment Review Complete</h2>'
                        . '<p style="color:#374151;line-height:1.6;">Hello ' . e($applicant->name) . ',</p>'
                        . '<p style="color:#374151;line-height:1.6;">Our recruitment team has completed reviewing your <strong>' . e($submission->interview?->title ?? 'interview assessment') . '</strong>.</p>'
                        . '<p style="color:#374151;line-height:1.6;"><strong>Status:</strong> ' . e(ucfirst(str_replace('_', ' ', $applicant->status))) . '<br><strong>Score:</strong> ' . number_format($percentScore, 0) . '%</p>'
                        . '<p style="margin:24px 0;"><a href="' . e($portalUrl) . '" style="background:#1e3a8a;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:6px;font-weight:700;">Check Application Status</a></p>',
                ])->render();
                \Illuminate\Support\Facades\Mail::html($html, function ($m) use ($applicant, $appName) {
                    $m->to($applicant->email, $applicant->name)->subject("Your Application Review Update | {$appName}");
                });
            } catch (\Throwable $e) {}
        }

        return redirect()->route('admin.recruitment.interviews.index')->with('success', "Review saved ({$percentScore}%). Applicant notified by email.");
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
