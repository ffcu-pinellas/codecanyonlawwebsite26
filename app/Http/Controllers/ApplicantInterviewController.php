<?php
namespace App\Http\Controllers;

use App\Models\Applicant;
use App\Models\Interview;
use App\Models\InterviewSubmission;
use App\Models\InterviewTemplate;
use App\Services\TelegramRecruitmentService;
use Illuminate\Http\Request;

class ApplicantInterviewController extends Controller
{
    public function show($token)
    {
        $applicant = Applicant::where('token', $token)->first();
        if (!$applicant || !$applicant->isTokenValid()) {
            return view('applicant.status-invalid', ['reason' => 'Invalid link.']);
        }
        $interview = $applicant->interview;
        if (!$interview) {
            return view('applicant.status-invalid', ['reason' => 'No interview assigned.']);
        }
        $template = $interview->template;
        return view('applicant.interview', compact('applicant', 'interview', 'template', 'token'));
    }

    public function submit(Request $request, $token)
    {
        $applicant = Applicant::where('token', $token)->first();
        if (!$applicant || !$applicant->isTokenValid()) {
            return response()->json(['error' => 'Invalid link'], 403);
        }
        $interview = $applicant->interview;
        $template = $interview ? $interview->template : null;
        $answers = $request->input('answers', []);
        $tabSwitches = (int)$request->input('tab_switches', 0);
        $threshold = $template->pass_threshold ?? 0;
        $score = 0;
        // simple: count non-empty answers
        foreach ($answers as $a) { if (trim((string)$a) !== '') $score++; }
        $total = is_array($interview->questions) ? count($interview->questions) : (is_array($template?->questions) ? count($template->questions) : 0);
        $passFail = $total > 0 && ($score / max(1, $total) * 100) >= $threshold ? 'pass' : 'fail';

        $submission = InterviewSubmission::create([
            'applicant_id' => $applicant->id,
            'interview_id' => $interview->id,
            'answers' => $answers,
            'status' => 'submitted',
            'started_at' => now(),
            'submitted_at' => now(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'tab_switches' => $tabSwitches,
            'pass_fail' => $passFail,
        ]);
        $interview->attempts_used = ($interview->attempts_used ?? 0) + 1;
        $interview->save();

        TelegramRecruitmentService::sendRecruitmentAlert('Interview Submitted', $applicant, [
            'Interview' => $interview->title,
            'Tab switches' => $tabSwitches,
            'Result' => $passFail,
        ]);

        return response()->json(['success' => true, 'pass_fail' => $passFail]);
    }
}
