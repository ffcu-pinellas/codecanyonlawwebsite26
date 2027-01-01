<?php
namespace App\Http\Controllers;

use App\Models\Applicant;
use App\Models\GeneralSettings;
use App\Models\InterviewSubmission;
use App\Services\TelegramRecruitmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ApplicantInterviewController extends Controller
{
    public function show(Request $request, $token)
    {
        $applicant = Applicant::where('token', $token)->first();
        if (!$applicant || !$applicant->isTokenValid()) {
            return view('applicant.status-invalid', ['reason' => 'Invalid link.']);
        }

        if (!$request->session()->get('applicant_verified_' . $token)) {
            return redirect()->route('applicant.status', $token);
        }

        $interview = $applicant->interview;
        if (!$interview) {
            return view('applicant.status-invalid', ['reason' => 'No interview assigned.']);
        }

        // If already submitted, show status page directly
        $existingSub = InterviewSubmission::where('applicant_id', $applicant->id)
            ->where('interview_id', $interview->id)
            ->first();
        if ($existingSub) {
            return redirect()->route('applicant.status', $token);
        }

        $serverDraft = null;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('interview_drafts')) {
                $row = \Illuminate\Support\Facades\DB::table('interview_drafts')
                    ->where('applicant_id', $applicant->id)
                    ->where('interview_id', $interview->id)
                    ->first();
                if ($row) {
                    $serverDraft = [
                        'answers' => json_decode($row->answers ?? '{}', true) ?: [],
                        'current_index' => (int) ($row->current_index ?? 0),
                        'tab_switches' => (int) ($row->tab_switches ?? 0),
                    ];
                }
            }
        } catch (\Throwable $e) {}

        $template = $interview->template;
        return view('applicant.interview', compact('applicant', 'interview', 'template', 'token', 'serverDraft'));
    }

    public function submit(Request $request, $token)
    {
        $applicant = Applicant::where('token', $token)->first();
        if (!$applicant || !$applicant->isTokenValid()) {
            return response()->json(['error' => 'Invalid link'], 403);
        }
        $interview = $applicant->interview;
        if (!$interview) {
            return response()->json(['error' => 'No interview assigned'], 404);
        }

        $answers = $request->input('answers', []);
        $tabSwitches = (int) $request->input('tab_switches', 0);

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
            'pass_fail' => null,
        ]);

        // Update applicant status so neither Admin nor Applicant stays stuck on "interview_pending"
        $applicant->status = 'interview_submitted';
        $applicant->save();

        $interview->attempts_used = ($interview->attempts_used ?? 0) + 1;
        $interview->save();

        // Telegram notification
        try {
            TelegramRecruitmentService::sendRecruitmentAlert('Interview Submitted', $applicant, [
                'Interview' => $interview->title,
                'Tab switches' => $tabSwitches,
                'Status' => 'Awaiting Admin Review',
            ]);
        } catch (\Throwable $e) {
            try {
                GeneralSettings::sendTelegramNotification(
                    "📝 <b>Interview Submitted</b>\nApplicant: " . htmlspecialchars($applicant->name) . "\nInterview: " . htmlspecialchars($interview->title) . "\nTab switches: {$tabSwitches}"
                );
            } catch (\Throwable $ignored) {}
        }

        // Send confirmation email using company email template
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
                'slot' => '<h2 style="color:#111827;margin-top:0;">Assessment Received</h2>'
                    . '<p style="color:#374151;line-height:1.6;">Hello ' . e($applicant->name) . ',</p>'
                    . '<p style="color:#374151;line-height:1.6;">Thank you for completing <strong>' . e($interview->title) . '</strong>. Our recruitment team has received your responses and will review them shortly.</p>'
                    . '<p style="margin:24px 0;"><a href="' . e($portalUrl) . '" style="background:#1e3a8a;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:6px;font-weight:700;">View Application Status</a></p>',
            ])->render();
            Mail::html($html, function ($m) use ($applicant, $appName) {
                $m->to($applicant->email, $applicant->name)->subject("Assessment Received | {$appName}");
            });
        } catch (\Throwable $e) {}

        return response()->json(['success' => true, 'status' => 'submitted']);
    }

    /**
     * Save in-progress interview draft server-side so candidate can resume across devices.
     */
    public function saveDraft(Request $request, $token)
    {
        $applicant = Applicant::where('token', $token)->first();
        if (!$applicant || !$applicant->isTokenValid() || !$applicant->interview_id) {
            return response()->json(['ok' => false], 403);
        }

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('interview_drafts')) {
                \Illuminate\Support\Facades\DB::table('interview_drafts')->updateOrInsert(
                    [
                        'applicant_id' => $applicant->id,
                        'interview_id' => $applicant->interview_id,
                    ],
                    [
                        'answers' => json_encode($request->input('answers', [])),
                        'current_index' => (int) $request->input('current_index', 0),
                        'tab_switches' => (int) $request->input('tab_switches', 0),
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        } catch (\Throwable $e) {}

        return response()->json(['ok' => true]);
    }
}
