<?php

namespace App\Http\Controllers;

use App\Models\Applicant;
use App\Models\InterviewSubmission;
use App\Services\TelegramRecruitmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ApplicantStatusController extends Controller
{
    /**
     * Show candidate portal login gate (First Name, Last Name, Email)
     * or status/assessment dashboard once verified for this token.
     */
    public function show(Request $request, $token)
    {
        $applicant = Applicant::where('token', $token)->first();

        if (!$applicant || !$applicant->isTokenValid()) {
            return view('applicant.status-invalid', [
                'reason' => $applicant && $applicant->token_revoked
                    ? 'This link has been revoked. Please contact us.'
                    : 'This link has expired or is no longer valid. Please request a new one.',
            ]);
        }

        $sessionKey = 'applicant_verified_' . $token;
        if (!$request->session()->get($sessionKey)) {
            return view('applicant.login', compact('applicant', 'token'));
        }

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
     * Verify applicant identity (First Name + Last Name + Invited Email).
     */
    public function verify(Request $request, $token)
    {
        $applicant = Applicant::where('token', $token)->first();

        if (!$applicant || !$applicant->isTokenValid()) {
            return view('applicant.status-invalid', [
                'reason' => 'This link is expired or invalid.',
            ]);
        }

        $request->validate([
            'first_name' => 'required|string|max:120',
            'last_name' => 'required|string|max:120',
            'email' => 'required|email|max:255',
        ]);

        $enteredEmail = strtolower(trim($request->email));
        $expectedEmail = strtolower(trim((string) $applicant->email));
        $enteredFull = strtolower(preg_replace('/\s+/', ' ', trim($request->first_name . ' ' . $request->last_name)));
        $expectedFull = strtolower(preg_replace('/\s+/', ' ', trim((string) $applicant->name)));

        if ($enteredEmail !== $expectedEmail || ($enteredFull !== $expectedFull && !str_contains($expectedFull, strtolower(trim($request->first_name))))) {
            return redirect()->back()->withInput()->with('error', 'Your name or email does not match our invitation record. Please check and try again.');
        }

        $request->session()->put('applicant_verified_' . $token, true);

        // Notify via Telegram
        try {
            TelegramRecruitmentService::sendRecruitmentAlert('Candidate Signed Into Portal', $applicant, [
                'Position' => $applicant->position_applied ?? 'Applicant',
                'IP' => $request->ip(),
            ]);
        } catch (\Throwable $e) {}

        // If interview assigned and not yet submitted, route directly into assessment intro screen
        if ($applicant->interview_id) {
            $hasSub = InterviewSubmission::where('applicant_id', $applicant->id)
                ->where('interview_id', $applicant->interview_id)
                ->exists();
            if (!$hasSub) {
                return redirect()->route('applicant.interview', $token);
            }
        }

        return redirect()->route('applicant.status', $token);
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

        $key = 'applicant-token-request:' . $applicant->id;
        if (Cache::get($key, 0) >= 3) {
            return redirect()->back()->with('error', 'You have requested too many links today. Please try again tomorrow.');
        }
        Cache::put($key, Cache::get($key, 0) + 1, now()->addDay());

        $applicant->token = Str::random(64);
        $applicant->token_expires_at = now()->addHours(48);
        $applicant->token_revoked = false;
        $applicant->save();

        try {
            \Illuminate\Support\Facades\Mail::to($applicant->email)->send(new \App\Mail\ApplicantStatusLink($applicant));
        } catch (\Throwable $e) {}

        return redirect()->back()->with('success', 'A new link has been sent to your email.');
    }
}
