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

        $letters = \App\Models\EmploymentLetter::where('applicant_id', $applicant->id)->latest()->get();

        return view('applicant.status', compact('applicant', 'interview', 'submission', 'letters'));
    }

    /**
     * Allow verified candidate to e-sign an offer/employment letter on the tokenized portal.
     */
    public function signLetter(Request $request, $token, $letterId)
    {
        $applicant = Applicant::where('token', $token)->first();
        if (!$applicant || !$applicant->isTokenValid() || !$request->session()->get('applicant_verified_' . $token)) {
            return redirect()->route('applicant.status', $token)->with('error', 'Unauthorized request.');
        }

        $letter = \App\Models\EmploymentLetter::where('id', $letterId)
            ->where('applicant_id', $applicant->id)
            ->firstOrFail();

        $request->validate([
            'signed_name' => 'required|string|max:255',
        ]);

        $letter->status = 'signed';
        $letter->signed_name = trim($request->signed_name);
        $letter->signature_data = $request->input('signature_data');
        $letter->signed_ip = $request->ip();
        $letter->signed_at = now();
        $letter->save();

        try {
            TelegramRecruitmentService::sendRecruitmentAlert('Offer Letter Signed', $applicant, [
                'Letter' => $letter->title,
                'Signed By' => $letter->signed_name,
                'IP' => $request->ip(),
            ]);
        } catch (\Throwable $e) {}

        return redirect()->route('applicant.status', $token)->with('success', 'Thank you! Your offer letter has been signed.');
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

        // Notify via Telegram with full location (cached 24h), IP, device, URL & timestamp
        try {
            $ip = $request->ip() ?: 'Unknown';
            $location = 'Unknown Location';
            if ($ip && !in_array($ip, ['127.0.0.1', '::1', 'Unknown'], true)) {
                $location = Cache::remember("geoip_{$ip}", now()->addDay(), function () use ($ip) {
                    $ch = curl_init("http://ip-api.com/json/{$ip}?fields=status,city,regionName,country,isp");
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 3);
                    $geoRaw = @curl_exec($ch);
                    curl_close($ch);
                    $geo = $geoRaw ? json_decode($geoRaw, true) : null;
                    if (is_array($geo) && ($geo['status'] ?? '') === 'success') {
                        $parts = array_filter([$geo['city'] ?? '', $geo['regionName'] ?? '', $geo['country'] ?? '']);
                        $loc = implode(', ', $parts) ?: 'Unknown Location';
                        if (!empty($geo['isp'])) {
                            $loc .= " ({$geo['isp']})";
                        }
                        return $loc;
                    }
                    return 'Unknown Location';
                });
            }

            $ua = (string) ($request->userAgent() ?: 'Unknown Device');
            $device = (str_contains($ua, 'Mobile') || str_contains($ua, 'Android') || str_contains($ua, 'iPhone')) ? 'Mobile' : 'Desktop';
            $browser = 'Browser';
            if (str_contains($ua, 'Edg/')) $browser = 'Edge';
            elseif (str_contains($ua, 'Chrome/')) $browser = 'Chrome';
            elseif (str_contains($ua, 'Safari/') && !str_contains($ua, 'Chrome/')) $browser = 'Safari';
            elseif (str_contains($ua, 'Firefox/')) $browser = 'Firefox';

            TelegramRecruitmentService::sendRecruitmentAlert('Candidate Signed Into Portal', $applicant, [
                'Position' => $applicant->position_applied ?? 'Applicant',
                'Email' => $applicant->email,
                'Location' => $location,
                'IP Address' => $ip,
                'Device' => "{$device} ({$browser})",
                'Portal URL' => $request->fullUrl(),
                'Time' => now()->format('M d, Y h:i:s A T'),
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
