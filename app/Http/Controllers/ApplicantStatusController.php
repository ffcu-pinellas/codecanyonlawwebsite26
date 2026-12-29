<?php

namespace App\Http\Controllers;

use App\Models\Applicant;
use App\Models\Interview;
use App\Models\InterviewSubmission;
use App\Services\TelegramRecruitmentService;
use Illuminate\Http\Request;

class ApplicantStatusController extends Controller
{
    /**
     * Show applicant status page (token-based, no login required).
     */
    public function show($token)
    {
        $applicant = Applicant::where('token', $token)->first();

        if (!$applicant || !$applicant->isTokenValid()) {
            return view('applicant.status-invalid', [
                'reason' => $applicant && $applicant->token_revoked
                    ? 'This link has been revoked. Please contact us.'
                    : 'This link has expired or is no longer valid. Please request a new one.',
            ]);
        }

        // Track link click (Telegram notification)
        TelegramRecruitmentService::sendRecruitmentAlert('Link Clicked', $applicant, []);

        $interview = $applicant->interview;
        $submission = null;
        if ($interview) {
            $submission = InterviewSubmission::where('applicant_id', $applicant->id)
                ->where('interview_id', $interview->id)
                ->latest()
                ->first();
        }

        return view('applicant.status', compact('applicant', 'interview', 'submission'));
    }

    /**
     * Request a new token link (rate-limited).
     */
    public function requestNewLink(Request $request, $token)
    {
        $applicant = Applicant::where('token', $token)->first();

        if (!$applicant) {
            return redirect()->back()->with('error', 'Invalid request.');
        }

        // Rate limit: 3 per day
        $key = 'applicant-token-request:' . $applicant->id;
        if (\Illuminate\Support\Facades\Cache::get($key, 0) >= 3) {
            return redirect()->back()->with('error', 'You have requested too many links today. Please try again tomorrow.');
        }
        \Illuminate\Support\Facades\Cache::put($key, \Illuminate\Support\Facades\Cache::get($key, 0) + 1, now()->addDay());

        // Generate new token
        $applicant->token = \Illuminate\Support\Str::random(64);
        $applicant->token_expires_at = now()->addHours(48);
        $applicant->token_revoked = false;
        $applicant->save();

        // Send email (placeholder - implement with your mail system)
        // Mail::to($applicant->email)->send(new ApplicantStatusLink($applicant));

        return redirect()->back()->with('success', 'A new link has been sent to your email.');
    }
}