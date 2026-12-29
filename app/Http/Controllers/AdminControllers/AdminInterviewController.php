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
}
