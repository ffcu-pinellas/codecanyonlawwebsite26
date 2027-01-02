<?php

namespace App\Http\Controllers\AdminControllers;

use App\Http\Controllers\Controller;
use App\Models\Applicant;
use App\Models\EmploymentLetter;
use App\Models\OfferTemplate;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

class AdminEmploymentLetterController extends Controller
{
    public function index()
    {
        $letters = EmploymentLetter::with(['applicant', 'user', 'creator'])->latest()->get();
        $applicants = Applicant::orderBy('name')->get();
        $staff = User::role('staff')->orderBy('name')->get();
        $templates = OfferTemplate::orderBy('name')->get();

        return view('backend.pages.employment-letters.index', compact('letters', 'applicants', 'staff', 'templates'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'applicant_id' => 'nullable|exists:applicants,id',
            'user_id' => 'nullable|exists:users,id',
            'template_id' => 'nullable|exists:offer_templates,id',
            'title' => 'required|string|max:255',
            'body' => 'required|string',
            'send_email' => 'nullable|boolean',
        ]);

        $letter = EmploymentLetter::create([
            'applicant_id' => $data['applicant_id'] ?? null,
            'user_id' => $data['user_id'] ?? null,
            'template_id' => $data['template_id'] ?? null,
            'title' => $data['title'],
            'body' => $data['body'],
            'status' => $request->boolean('send_email') ? 'sent' : 'draft',
            'sent_at' => $request->boolean('send_email') ? now() : null,
            'created_by' => Auth::id(),
        ]);

        if ($request->boolean('send_email')) {
            $this->emailLetter($letter);
        }

        return redirect()->back()->with('success', 'Offer / employment letter saved.');
    }

    public function send($id)
    {
        $letter = EmploymentLetter::with(['applicant', 'user'])->findOrFail($id);
        $letter->status = 'sent';
        $letter->sent_at = now();
        $letter->save();

        $this->emailLetter($letter);

        return redirect()->back()->with('success', 'Letter sent by email.');
    }

    public function destroy($id)
    {
        EmploymentLetter::findOrFail($id)->delete();
        return redirect()->back()->with('success', 'Letter deleted.');
    }

    protected function emailLetter(EmploymentLetter $letter): void
    {
        try {
            $recipientEmail = $letter->applicant?->email ?? $letter->user?->email;
            $recipientName = $letter->applicant?->name ?? $letter->user?->name ?? 'Candidate';
            $portalUrl = $letter->applicant?->token
                ? url('/apply/status/' . $letter->applicant->token)
                : route('staff.documents.index');
            $workArrangement = $letter->applicant?->work_arrangement ?? 'Remote';
            $replacements = [
                '{{name}}' => $recipientName,
                '{{job_role}}' => $jobRole,
                '{{work_arrangement}}' => ucfirst($workArrangement),
                '{{start_date}}' => now()->format('m/d/Y'),
                '{{compensation}}' => 'Per agreed terms',
                '{{working_hours}}' => '20 hours per week',
                '{{work_location}}' => ucfirst($workArrangement),
                '{{reporting_supervisor}}' => 'Human Resources',
            ];
            $renderedBody = str_replace(array_keys($replacements), array_values($replacements), $letter->body);

            // Mirror offer/employment letter into staff document center
            if ($letter->user_id) {
                $exists = \App\Models\DocumentLog::where('staff_id', $letter->user_id)
                    ->where('template_title', $letter->title)
                    ->first();
                $payload = [
                    'template_key' => 'offer_letter',
                    'template_title' => $letter->title,
                    'content' => $renderedBody,
                    'action_required' => 'approve',
                    'staff_id' => $letter->user_id,
                    'recipient_email' => $recipientEmail,
                    'sent_by' => $letter->created_by ?? Auth::id(),
                    'sent_to_email' => true,
                    'status' => 'sent',
                ];
                if (!$exists) {
                    \App\Models\DocumentLog::create($payload);
                } else {
                    $exists->update($payload);
                }
            }
            $appName = config('app.name', 'Your CPA Expert');
            $html = view('emails.layouts.base', [
                'appName' => $appName,
                'app_url' => config('app.url'),
                'companyLogoHtml' => '<strong>' . e($appName) . '</strong>',
                'companyAddress' => config('app.address', '702 Philadelphia Avenue, Holladay, Utah'),
                'companyPhone' => config('app.phone', ''),
                'companyEmail' => config('app.email', 'info@yourcpaexpert.store'),
                'slot' => '<h2 style="color:#111827;margin-top:0;">' . e($letter->title) . '</h2>'
                    . '<p style="color:#374151;line-height:1.6;">Hello ' . e($recipientName) . ',</p>'
                    . '<p style="color:#374151;line-height:1.6;">An official employment/offer letter is ready for your review and signature.</p>'
                    . '<p style="margin:24px 0;"><a href="' . e($portalUrl) . '" style="background:#1e3a8a;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:6px;font-weight:700;">Review &amp; Sign Letter</a></p>',
            ])->render();
            Mail::html($html, function ($m) use ($recipientEmail, $recipientName, $letter, $appName) {
                $m->to($recipientEmail, $recipientName)->subject("{$letter->title} | {$appName}");
            });
        } catch (\Throwable $e) {}
    }
}
