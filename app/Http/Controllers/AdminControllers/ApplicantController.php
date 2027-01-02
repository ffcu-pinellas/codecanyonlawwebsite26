<?php

namespace App\Http\Controllers\AdminControllers;

use App\Http\Controllers\Controller;
use App\Services\TelegramRecruitmentService;
use App\Models\Applicant;
use App\Models\Interview;
use App\Models\InterviewSubmission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ApplicantController extends Controller
{
    public function index(Request $request)
    {
        $applicants = Applicant::with(['interview', 'decidedBy', 'convertedUser'])
            ->orderBy('created_at', 'desc')
            ->paginate(25);

        return view('backend.pages.applicants.index', compact('applicants'));
    }

    public function create()
    {
        $interviews = Interview::where('status', 'active')->orderBy('title')->get();
        return view('backend.pages.applicants.create', compact('interviews'));
    }

    public function edit($id)
    {
        $applicant = Applicant::findOrFail($id);
        $interviews = Interview::where('status', 'active')->orderBy('title')->get();
        return view('backend.pages.applicants.edit', compact('applicant', 'interviews'));
    }

    public function update(Request $request, $id)
    {
        $applicant = Applicant::findOrFail($id);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:30',
            'position_applied' => 'nullable|string|max:255',
            'work_arrangement' => 'nullable|in:remote,hybrid,onsite',
            'source' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'interview_id' => 'nullable|exists:interviews,id',
        ]);

        $applicant->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'position_applied' => $validated['position_applied'] ?? null,
            'work_arrangement' => $validated['work_arrangement'] ?? 'onsite',
            'source' => $validated['source'] ?? 'Manual',
            'notes' => $validated['notes'] ?? null,
            'interview_id' => $validated['interview_id'] ?: null,
        ]);

        return redirect()->route('admin.recruitment.applicants.show', $applicant->id)
            ->with('success', 'Applicant updated successfully.');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:30',
            'position_applied' => 'nullable|string|max:255',
            'work_arrangement' => 'nullable|in:remote,hybrid,onsite',
            'source' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'interview_id' => 'nullable|exists:interviews,id',
        ]);

        $applicant = Applicant::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'position_applied' => $validated['position_applied'] ?? null,
            'work_arrangement' => $validated['work_arrangement'] ?? 'onsite',
            'source' => $validated['source'] ?? 'Manual',
            'notes' => $validated['notes'] ?? null,
            'interview_id' => $validated['interview_id'] ?? null,
            'status' => $validated['interview_id'] ? 'interview_pending' : 'under_review',
            'token' => Str::random(64),
            'token_expires_at' => now()->addHours(48),
        ]);

        // Send token link email (placeholder - implement with your mail system)
        Mail::to($applicant->email)->send(new \App\Mail\ApplicantStatusLink($applicant));

        return redirect()->route('admin.recruitment.index')
            ->with('success', "Applicant created. Status link sent to {$applicant->email}.");
    }

    public function show($id)
    {
        $applicant = Applicant::with(['interview', 'submissions', 'decidedBy', 'convertedUser'])->findOrFail($id);
        return view('backend.pages.applicants.show', compact('applicant'));
    }

    public function uploadDocument(Request $request, $id)
    {
        $applicant = Applicant::findOrFail($id);

        $request->validate([
            'file' => 'required|file|max:10240',
            'notes' => 'nullable|string|max:500',
        ]);

        $staffId = $applicant->converted_user_id;
        if (!$staffId) {
            return redirect()->back()->with('error', 'Applicant must be converted to a staff account before uploading documents to the staff document center.');
        }

        $file = $request->file('file');
        $fileName = $file->getClientOriginalName();
        $stored = $file->store('staff-documents', 'public');
        $path = 'storage/' . $stored;

        \App\Models\DocumentLog::create([
            'staff_id' => $staffId,
            'sent_by' => Auth::id(),
            'template_title' => 'Uploaded Document',
            'template_key' => 'manual_upload',
            'status' => 'pending',
            'action_required' => 'sign_upload',
            'pdf_path' => $path,
            'admin_notes' => $request->input('notes') ?: $fileName,
        ]);

        return redirect()->back()->with('success', 'Document uploaded to the staff document center.');
    }

    public function sendLink($id)
    {
        $applicant = Applicant::findOrFail($id);

        $applicant->token = Str::random(64);
        $applicant->token_expires_at = now()->addHours(48);
        $applicant->token_revoked = false;
        $applicant->save();

        Mail::to($applicant->email)->send(new \App\Mail\ApplicantStatusLink($applicant));

        return redirect()->back()->with('success', "Status link sent to {$applicant->email}.");
    }

    public function revokeLink($id)
    {
        $applicant = Applicant::findOrFail($id);
        $applicant->token_revoked = true;
        $applicant->save();

        TelegramRecruitmentService::sendRecruitmentAlert('Token Revoked', $applicant, []);
        return redirect()->back()->with('success', 'Token link revoked. Applicant can no longer access the status page.');
    }

    public function extendLink($id)
    {
        $applicant = Applicant::findOrFail($id);
        $applicant->token_expires_at = now()->addHours(48);
        $applicant->token_revoked = false;
        $applicant->save();

        return redirect()->back()->with('success', 'Token link extended by 48 hours.');
    }

    public function decide(Request $request, $id)
    {
        $applicant = Applicant::findOrFail($id);

        $validated = $request->validate([
            'decision' => 'required|in:approved,not_selected,on_hold,re_interview_requested',
            'score' => 'nullable|numeric|min:0|max:100',
            'decision_notes' => 'nullable|string',
        ]);

        $applicant->status = $validated['decision'];
        $applicant->score = $validated['score'] ?? null;
        $applicant->decision_notes = $validated['decision_notes'] ?? null;
        $applicant->decided_at = now();
        $applicant->decided_by = Auth::id();
        $applicant->save();

        // Send follow-up email (placeholder)
        Mail::to($applicant->email)->send(new \App\Mail\ApplicantDecision($applicant));

        TelegramRecruitmentService::sendRecruitmentAlert('Decision Made', $applicant, ['Decision' => $validated['decision']]);
        return redirect()->back()->with('success', "Decision saved: {$validated['decision']}.");
    }

    public function convertToStaff($id)
    {
        $applicant = Applicant::findOrFail($id);

        if ($applicant->status !== 'approved') {
            return redirect()->back()->with('error', 'Only approved applicants can be converted to staff.');
        }

        if ($applicant->converted_user_id) {
            return redirect()->back()->with('error', 'This applicant has already been converted to staff.');
        }

        // Create user account
        $user = User::create([
            'name' => $applicant->name,
            'email' => $applicant->email,
            'password' => \Illuminate\Support\Facades\Hash::make(\Illuminate\Support\Str::random(16)),
            'is_temp_password' => true,
            'is_first_login' => true,
            'enabled_modules' => ['dashboard', 'tasks', 'messages', 'documents', 'work_groups', 'interviews', 'profile'],
            'portal_access' => true,
        ]);

        // Assign staff role
        $user->assignRole('staff');

        // Create staff detail
        \App\Models\StaffDetail::create([
            'user_id' => $user->id,
            'staff_id' => 'STF-' . str_pad($user->id, 4, '0', STR_PAD_LEFT),
        ]);

        // Generate magic link
        $magicToken = Str::random(64);
        $applicant->magic_token = $magicToken;
        $applicant->magic_token_expires_at = now()->addDays(7);
        $applicant->converted_user_id = $user->id;
        $applicant->save();

        // Send welcome email with magic link (placeholder)
        Mail::to($applicant->email)->send(new \App\Mail\StaffWelcomeMagicLink($applicant, $magicToken));

        TelegramRecruitmentService::sendRecruitmentAlert('Converted to Staff', $applicant, []);
        return redirect()->back()->with('success', "Staff account created for {$applicant->name}. Magic link sent to {$applicant->email}.");
    }

    public function toggleModule(Request $request, $id)
    {
        $applicant = Applicant::findOrFail($id);

        if (!$applicant->converted_user_id) {
            return redirect()->back()->with('error', 'Applicant has not been converted to staff yet.');
        }

        $user = User::findOrFail($applicant->converted_user_id);
        $modules = $user->enabled_modules ?? [];
        $module = $request->input('module');

        if (in_array($module, $modules)) {
            $modules = array_values(array_diff($modules, [$module]));
        } else {
            $modules[] = $module;
        }

        $user->enabled_modules = $modules;
        $user->save();

        TelegramRecruitmentService::sendRecruitmentAlert('Module Toggled', $applicant, ['Module' => $module]);
        return redirect()->back()->with('success', "Module '{$module}' " . (in_array($module, $modules) ? 'enabled' : 'disabled') . ".");
    }

    public function togglePortalAccess($id)
    {
        $applicant = Applicant::findOrFail($id);

        if (!$applicant->converted_user_id) {
            return redirect()->back()->with('error', 'Applicant has not been converted to staff yet.');
        }

        $user = User::findOrFail($applicant->converted_user_id);
        $user->portal_access = !$user->portal_access;
        $user->save();

        return redirect()->back()->with('success', 'Portal access ' . ($user->portal_access ? 'enabled' : 'disabled') . '.');
    }

    public function decisions()
    {
        $applicants = Applicant::whereIn('status', ['approved', 'not_selected', 'on_hold', 're_interview_requested'])->get();
        return view('backend.pages.applicants.decisions', compact('applicants'));
    }
}