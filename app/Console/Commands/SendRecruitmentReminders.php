<?php

namespace App\Console\Commands;

use App\Models\Applicant;
use App\Models\GeneralSettings;
use App\Models\InterviewSubmission;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendRecruitmentReminders extends Command
{
    protected $signature = 'recruitment:send-reminders';
    protected $description = 'Send 24h email reminders to applicants with pending assessments and alert Telegram for overdue reviews';

    public function handle(): int
    {
        $appName = config('app.name', 'Your CPA Expert');

        // 1. Applicants whose token expires in <24h and have not submitted yet
        $pending = Applicant::whereNotNull('interview_id')
            ->where('token_revoked', false)
            ->whereBetween('token_expires_at', [now(), now()->addHours(24)])
            ->get();

        $reminded = 0;
        foreach ($pending as $applicant) {
            $hasSub = InterviewSubmission::where('applicant_id', $applicant->id)
                ->where('interview_id', $applicant->interview_id)
                ->exists();
            if ($hasSub) {
                continue;
            }
            try {
                $portalUrl = url('/apply/status/' . $applicant->token);
                $html = view('emails.layouts.base', [
                    'appName' => $appName,
                    'app_url' => config('app.url'),
                    'companyLogoHtml' => '<strong>' . e($appName) . '</strong>',
                    'companyAddress' => config('app.address', '702 Philadelphia Avenue, Holladay, Utah'),
                    'companyPhone' => config('app.phone', ''),
                    'companyEmail' => config('app.email', 'info@yourcpaexpert.store'),
                    'slot' => '<h2 style="color:#111827;margin-top:0;">Friendly Reminder: Assessment Closing Soon</h2>'
                        . '<p style="color:#374151;line-height:1.6;">Hello ' . e($applicant->name) . ',</p>'
                        . '<p style="color:#374151;line-height:1.6;">Your private link for the <strong>' . e($applicant->position_applied ?? 'open role') . '</strong> assessment expires within 24 hours.</p>'
                        . '<p style="margin:24px 0;"><a href="' . e($portalUrl) . '" style="background:#1e3a8a;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:6px;font-weight:700;">Complete Assessment</a></p>',
                ])->render();
                Mail::html($html, function ($m) use ($applicant, $appName) {
                    $m->to($applicant->email, $applicant->name)->subject("Reminder: Complete Your Assessment | {$appName}");
                });
                $reminded++;
            } catch (\Throwable $e) {}
        }

        // 2. Alert Telegram if submissions have waited >48h without admin review
        $overdue = InterviewSubmission::with('applicant')
            ->where('status', 'submitted')
            ->where('submitted_at', '<=', now()->subHours(48))
            ->count();

        if ($overdue > 0) {
            try {
                GeneralSettings::sendTelegramNotification("⏰ <b>Recruitment Review Reminder</b>\n{$overdue} interview submission(s) have been waiting more than 48 hours for admin review.");
            } catch (\Throwable $e) {}
        }

        $this->info("Reminders sent: {$reminded}. Overdue reviews: {$overdue}.");
        return self::SUCCESS;
    }
}
