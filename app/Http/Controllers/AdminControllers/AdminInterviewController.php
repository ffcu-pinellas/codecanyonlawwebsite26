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
}
