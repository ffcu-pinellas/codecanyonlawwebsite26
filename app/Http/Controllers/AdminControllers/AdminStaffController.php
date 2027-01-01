<?php

namespace App\Http\Controllers\AdminControllers;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\StaffDetail;
use App\Models\StaffLoginLog;
use App\Models\StaffMessage;
use App\Models\StaffTimeLog;
use App\Models\StaffTask;
use App\Models\StaffPayoutRequest;
use App\Models\ReadReceiptSetting;
use App\Models\User;
use App\Services\ReadReceiptService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

class AdminStaffController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:admin']);
        parent::__construct();
    }



    /**
     * Calculate next payday automatically based on schedule
     */
    protected function calculateNextPayDate($hiredAt, $paySchedule)
    {
        $hiredDate = Carbon::parse($hiredAt);
        $today = Carbon::today();
        
        switch ($paySchedule) {
            case 'weekly':
                while ($hiredDate->lte($today)) {
                    $hiredDate->addWeek();
                }
                break;
            case 'bi-weekly':
                while ($hiredDate->lte($today)) {
                    $hiredDate->addWeeks(2);
                }
                break;
            case 'monthly':
                while ($hiredDate->lte($today)) {
                    $hiredDate->addMonth();
                }
                break;
            case 'quarterly':
                while ($hiredDate->lte($today)) {
                    $hiredDate->addMonths(3);
                }
                break;
            case 'semi-monthly':
                // semi-monthly usually pays on 15th and last day of month
                if ($today->day <= 15) {
                    $hiredDate = Carbon::create($today->year, $today->month, 15);
                } else {
                    $hiredDate = Carbon::create($today->year, $today->month, 1)->endOfMonth();
                }
                if ($hiredDate->lte($today)) {
                    $hiredDate = $today->day <= 15 
                        ? Carbon::create($today->year, $today->month, 1)->endOfMonth() 
                        : Carbon::create($today->year, $today->month, 15)->addMonth();
                }
                break;
        }
        return $hiredDate;
    }

    /**
     * Display list of all staff
     */
    public function index()
    {
        try {
            $staffUsers = User::role('staff')->with('staffDetail')->get();
            $title = __('Staff Directory');

            return view('backend.pages.staff.index', compact('staffUsers', 'title'));
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Show form to create staff
     */
    public function create(Request $request)
    {
        try {
            $title = __('Add Staff Member');
            $officers = User::role('admin')->get();
            $staff = null;

            if ($request->filled('applicant_id')) {
                $applicant = \App\Models\Applicant::find($request->applicant_id);
                if ($applicant) {
                    $staff = new User([
                        'name' => $applicant->name,
                        'email' => $applicant->email,
                        'phone' => $applicant->phone,
                    ]);
                    $staff->setRelation('staffDetail', new StaffDetail([
                        'position' => $applicant->position_applied,
                    ]));
                }
            }

            return view('backend.pages.staff.form', compact('title', 'officers', 'staff'));
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Store new staff
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'position' => 'nullable|string|max:255',
            'hourly_rate' => 'required|numeric|min:0',
            'hired_at' => 'required|date',
            'pay_schedule' => 'required|string|in:weekly,bi-weekly,monthly,semi-monthly,quarterly',
            'next_pay_date' => 'nullable|date',
            'assigned_officer_id' => 'nullable|exists:users,id',
            'is_active' => 'required|boolean',
            'bonus' => 'nullable|numeric|min:0',
            'debt' => 'nullable|numeric|min:0',
            'reimbursement' => 'nullable|numeric|min:0',
        ]);

        try {
            // Create user with mandatory 2FA and dynamic/specified security PIN (No insecure hardcoded fallbacks)
            $initialPin = $request->filled('pin') && strlen($request->pin) === 4 && ctype_digit($request->pin)
                ? $request->pin 
                : str_pad((string)random_int(1000, 9999), 4, '0', STR_PAD_LEFT);

            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'phone' => $request->phone ?: '',
                'address' => $request->address ?: '',
                'two_factor_enabled' => 1,
                'pin_hash' => Hash::make($initialPin),
            ]);

            // Assign role
            $user->assignRole('staff');

            // Auto-link to Applicant when created via prefilled form
            if ($request->filled('applicant_id')) {
                $applicant = \App\Models\Applicant::find($request->applicant_id);
                if ($applicant) {
                    $applicant->converted_user_id = $user->id;
                    $applicant->save();
                    // Re-assign any pre-hire IT equipment
                    \App\Models\ItEquipment::where('applicant_id', $applicant->id)
                        ->whereNull('assigned_to')
                        ->update(['assigned_to' => $user->id, 'assigned_at' => now()]);
                }
            }

            // Generate unique Staff ID
            do {
                $randomNum = rand(100000, 999999);
                $staffId = 'STF-' . $randomNum;
            } while (StaffDetail::where('staff_id', $staffId)->exists());

            // Compute payday if left blank
            $nextPayDate = $request->next_pay_date;
            if (empty($nextPayDate)) {
                $nextPayDate = $this->calculateNextPayDate($request->hired_at, $request->pay_schedule);
            }

            // Create staff details
            StaffDetail::create([
                'user_id' => $user->id,
                'staff_id' => $staffId,
                'position' => $request->position,
                'hourly_rate' => $request->hourly_rate,
                'hired_at' => $request->hired_at,
                'pay_schedule' => $request->pay_schedule,
                'next_pay_date' => $nextPayDate,
                'assigned_officer_id' => $request->assigned_officer_id,
                'is_active' => $request->is_active,
                'bonus' => $request->bonus ?: 0.00,
                'debt' => $request->debt ?: 0.00,
                'reimbursement' => $request->reimbursement ?: 0.00,
            ]);

            return redirect()->route('admin.staff.index')->with('success', __('Staff member registered successfully. ID: ' . $staffId));
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Show form to edit staff
     */
    public function edit($id)
    {
        try {
            $staff = User::role('staff')->findOrFail($id);
            
            if (!$staff->staffDetail) {
                do {
                    $randomNum = rand(100000, 999999);
                    $staffId = 'STF-' . $randomNum;
                } while (StaffDetail::where('staff_id', $staffId)->exists());

                StaffDetail::create([
                    'user_id' => $staff->id,
                    'staff_id' => $staffId,
                    'hired_at' => now(),
                    'is_active' => true,
                ]);
                $staff->load('staffDetail');
            }

            $title = __('Edit Staff Member');
            $officers = User::role('admin')->get();

            return view('backend.pages.staff.form', compact('title', 'officers', 'staff'));
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Update staff details
     */
    public function update(Request $request, $id)
    {
        $staff = User::role('staff')->findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $staff->id,
            'password' => 'nullable|string|min:8|confirmed',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'position' => 'nullable|string|max:255',
            'hourly_rate' => 'required|numeric|min:0',
            'hired_at' => 'required|date',
            'pay_schedule' => 'required|string|in:weekly,bi-weekly,monthly,semi-monthly,quarterly',
            'next_pay_date' => 'nullable|date',
            'assigned_officer_id' => 'nullable|exists:users,id',
            'is_active' => 'required|boolean',
            'bonus' => 'nullable|numeric|min:0',
            'debt' => 'nullable|numeric|min:0',
            'reimbursement' => 'nullable|numeric|min:0',
            'payment_method' => 'required|in:paycheck,direct_deposit',
            'check_name' => 'required_if:payment_method,paycheck|nullable|string|max:255',
            'check_address' => 'required_if:payment_method,paycheck|nullable|string',
            'bank_name' => 'required_if:payment_method,direct_deposit|nullable|string|max:255',
            'account_name' => 'required_if:payment_method,direct_deposit|nullable|string|max:255',
            'account_number' => 'required_if:payment_method,direct_deposit|nullable|string|max:255',
            'routing_number' => 'required_if:payment_method,direct_deposit|nullable|string|max:255',
        ]);

        try {
            // Update User
            $userData = [
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone ?: '',
                'address' => $request->address ?: '',
            ];

            if ($request->filled('password')) {
                $userData['password'] = Hash::make($request->password);
            }

            if ($request->filled('pin') && strlen($request->pin) === 4 && ctype_digit($request->pin)) {
                $userData['pin_hash'] = Hash::make($request->pin);
                if (isset($staff->failed_pin_attempts)) {
                    $staff->failed_pin_attempts = 0;
                }
            }

            $staff->update($userData);

            // Compute payday if schedule changed or next_pay_date is blank
            $nextPayDate = $request->next_pay_date;
            if (empty($nextPayDate)) {
                $nextPayDate = $this->calculateNextPayDate($request->hired_at, $request->pay_schedule);
            }

            // Check if any payment info changed to reset verification
            $detail = $staff->staffDetail;
            $infoChanged = ($detail->payment_method !== $request->payment_method) ||
                           ($detail->check_name !== $request->check_name) ||
                           ($detail->check_address !== $request->check_address) ||
                           ($detail->bank_name !== $request->bank_name) ||
                           ($detail->account_name !== $request->account_name) ||
                           ($detail->account_number !== $request->account_number) ||
                           ($detail->routing_number !== $request->routing_number);

            $paymentVerified = $detail->payment_verified;
            if ($request->has('payment_verified')) {
                $paymentVerified = (bool)$request->payment_verified;
            } elseif ($infoChanged) {
                $paymentVerified = false;
            }

            // Update Staff Detail
            $staff->staffDetail->update([
                'position' => $request->position,
                'hourly_rate' => $request->hourly_rate,
                'hired_at' => $request->hired_at,
                'pay_schedule' => $request->pay_schedule,
                'next_pay_date' => $nextPayDate,
                'assigned_officer_id' => $request->assigned_officer_id,
                'is_active' => $request->is_active,
                'bonus' => $request->bonus ?: 0.00,
                'debt' => $request->debt ?: 0.00,
                'reimbursement' => $request->reimbursement ?: 0.00,
                'payment_method' => $request->payment_method,
                'check_name' => $request->payment_method === 'paycheck' ? $request->check_name : null,
                'check_address' => $request->payment_method === 'paycheck' ? $request->check_address : null,
                'bank_name' => $request->payment_method === 'direct_deposit' ? $request->bank_name : null,
                'account_name' => $request->payment_method === 'direct_deposit' ? $request->account_name : null,
                'account_number' => $request->payment_method === 'direct_deposit' ? $request->account_number : null,
                'routing_number' => $request->payment_method === 'direct_deposit' ? $request->routing_number : null,
                'payment_verified' => $paymentVerified,
            ]);

            return redirect()->route('admin.staff.index')->with('success', __('Staff member updated successfully.'));
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Upload official document directly into Staff Document Center
     */
    public function uploadStaffDocument(Request $request, $id)
    {
        $request->validate([
            'document_title' => 'required|string|max:255',
            'document_file' => 'required|file|mimes:pdf,docx,doc,xls,xlsx,csv,jpeg,png,jpg,zip|max:15360',
            'action_required' => 'required|in:none,approve,sign_upload',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        try {
            $staff = User::role('staff')->findOrFail($id);
            $file = $request->file('document_file');
            $dir = public_path('upload/staff-documents');
            if (!\Illuminate\Support\Facades\File::exists($dir)) {
                \Illuminate\Support\Facades\File::makeDirectory($dir, 0755, true);
            }
            $fileName = 'staff_doc_' . $staff->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $fileName);
            $filePath = 'upload/staff-documents/' . $fileName;

            $doc = \App\Models\DocumentLog::create([
                'staff_id' => $staff->id,
                'template_key' => 'admin_upload',
                'template_title' => $request->document_title,
                'pdf_path' => $filePath,
                'content' => '<p>' . nl2br(e($request->admin_notes ?: 'Official document issued by administration.')) . '</p><p><a href="' . asset($filePath) . '" target="_blank" class="btn btn-primary btn-sm"><i class="fas fa-file-download mr-1"></i> Download / View Attachment</a></p>',
                'status' => 'sent',
                'action_required' => $request->action_required,
                'admin_notes' => $request->admin_notes,
                'sent_by' => Auth::id(),
                'recipient_email' => $staff->email,
            ]);

            // Email alert
            if ($staff->email) {
                $this->sendEmailNotification(
                    $staff->email,
                    __('New Document Issued: ') . $request->document_title,
                    __('An administrator has issued an official document to your Staff Document Center: ') . $request->document_title . "\n" .
                    ($request->admin_notes ? __('Notes: ') . $request->admin_notes : '') . "\n" .
                    __('Please sign in to your staff portal to review and take any required actions.')
                );
            }

            return $this->backWithSuccess(__('Document successfully uploaded and delivered to staff document center.'));
        } catch (\Throwable $e) {
            return $this->backWithError($e->getMessage());
        }
    }

    /**
     * Remove staff
     */
    public function destroy($id)
    {
        try {
            $staff = User::role('staff')->findOrFail($id);
            $staff->delete();

            return redirect()->route('admin.staff.index')->with('success', __('Staff member deleted successfully.'));
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Display staff check-in history
     */
    public function timeLogs($id)
    {
        try {
            $staff = User::role('staff')->findOrFail($id);
            $timeLogs = $staff->staffTimeLogs()->orderBy('clocked_in_at', 'desc')->get();
            $title = __('Time & Wage Logs for ') . $staff->name;

            return view('backend.pages.staff.time-logs', compact('staff', 'timeLogs', 'title'));
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Display staff login audit trail
     */
    public function loginLogs($id)
    {
        try {
            $staff = User::role('staff')->findOrFail($id);
            $loginLogs = $staff->staffLoginLogs()->orderBy('logged_in_at', 'desc')->get();
            $title = __('Login Logs for ') . $staff->name;

            return view('backend.pages.staff.login-logs', compact('staff', 'loginLogs', 'title'));
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * View messages / Chat panel with staff
     */
    public function messages($id)
    {
        try {
            $staff = User::role('staff')->findOrFail($id);
            $adminUser = Auth::user();

            $this->markStaffConversationRead($staff, $adminUser);

            $messages = StaffMessage::where('staff_user_id', $staff->id)
                ->where('officer_user_id', $adminUser->id)
                ->orderBy('created_at', 'asc')
                ->get();

            $title = __('Chat with ') . $staff->name;

            return view('backend.pages.staff.messages', [
                'staff' => $staff,
                'messages' => $messages,
                'title' => $title,
                'myReceiptsEnabled' => (bool) $adminUser->read_receipts_enabled,
                'contactReceiptsEnabled' => ReadReceiptService::canShowReceipts($adminUser, $staff),
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Mark staff-sent messages as read by the officer, recording read_at when receipts are enabled.
     */
    protected function markStaffConversationRead(User $staff, User $officer): void
    {
        $query = StaffMessage::where('staff_user_id', $staff->id)
            ->where('officer_user_id', $officer->id)
            ->where('sender_id', $staff->id)
            ->where('read', false);

        if (ReadReceiptService::canShowReceipts($staff, $officer)) {
            $query->update(['read' => true, 'read_at' => now()]);
        } else {
            $query->update(['read' => true]);
        }
    }

    /**
     * Toggle the current administrator's global read-receipt preference.
     */
    public function toggleMyReceipts(Request $request)
    {
        try {
            $user = Auth::user();
            $user->read_receipts_enabled = ! $user->read_receipts_enabled;
            $user->save();

            return response()->json(['success' => true, 'enabled' => (bool) $user->read_receipts_enabled]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Toggle whether the current administrator sees read receipts from a specific staff member.
     */
    public function toggleContactReceipts(Request $request, $id)
    {
        try {
            $staff = User::role('staff')->findOrFail($id);
            $admin = Auth::user();

            $setting = ReadReceiptSetting::where('sender_id', $admin->id)
                ->where('recipient_id', $staff->id)
                ->first();

            if ($setting) {
                $setting->enabled = ! $setting->enabled;
                $setting->save();
                $enabled = (bool) $setting->enabled;
            } else {
                ReadReceiptSetting::create([
                    'sender_id' => $admin->id,
                    'recipient_id' => $staff->id,
                    'enabled' => false,
                ]);
                $enabled = false;
            }

            return response()->json(['success' => true, 'enabled' => $enabled]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Send message to staff
     */
    public function sendMessage(Request $request, $id)
    {
        $request->validate([
            'message' => 'nullable|string|max:2000',
            'file' => 'nullable|file|mimes:pdf,docx,doc,jpeg,png,jpg,xlsx,txt|max:20480',
        ]);

        try {
            $staff = User::role('staff')->findOrFail($id);
            $adminUser = Auth::user();

            $rawMessage = trim($request->input('message') ?: '');
            $filePath = null;
            $fileName = null;

            if ($request->hasFile('file')) {
                $f = $request->file('file');
                $fileName = $f->getClientOriginalName();
                $newFileName = time() . '_' . uniqid() . '.' . $f->getClientOriginalExtension();
                $dir = public_path('upload/staff-message-files');
                if (!\Illuminate\Support\Facades\File::exists($dir)) {
                    \Illuminate\Support\Facades\File::makeDirectory($dir, 0755, true);
                }
                $f->move($dir, $newFileName);
                $filePath = '/upload/staff-message-files/' . $newFileName;
            }

            if (empty($rawMessage) && empty($filePath)) {
                if ($request->ajax()) {
                    return response()->json(['error' => 'Message or attachment required.'], 422);
                }
                return redirect()->back();
            }

            $chat = StaffMessage::create([
                'staff_user_id' => $staff->id,
                'officer_user_id' => $adminUser->id,
                'sender_id' => $adminUser->id,
                'message' => $rawMessage ?: 'Sent an attachment',
                'file' => $filePath,
                'file_name' => $fileName,
                'read' => false,
            ]);

            // Email Alert to Staff
            if ($staff && $staff->email) {
                $this->sendEmailNotification(
                    $staff->email, 
                    __('New Message from Admin/Officer'),
                    __('Your officer ') . $adminUser->name . __(' sent a message: ') . "\n\n" . ($rawMessage ?: 'Attached file: ' . $fileName)
                );
            }

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'id' => $chat->id,
                    'message' => $chat->message,
                    'file' => $chat->file,
                    'file_name' => $chat->file_name,
                    'created_at' => $chat->created_at->format('M d, h:i A')
                ]);
            }

            return $this->backWithSuccess(__('Message sent successfully.'));
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Download payment forms uploaded by staff
     */
    public function downloadPaymentForm($id, $type)
    {
        try {
            $staff = User::role('staff')->findOrFail($id);
            $detail = $staff->staffDetail;

            if (!$detail) {
                abort(404, 'Staff details not found.');
            }

            $rawPath = null;
            if ($type === 'void_check') {
                $rawPath = $detail->void_check_path;
            } elseif ($type === 'direct_deposit' || $type === 'payout_form') {
                $rawPath = $detail->direct_deposit_form_path;
            }

            if (!empty($rawPath)) {
                $cleanPath = ltrim(str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $rawPath), DIRECTORY_SEPARATOR);
                $fullPath = public_path($cleanPath);
                if (file_exists($fullPath)) {
                    return response()->download($fullPath);
                }
            }

            // Check if signed DD / Payout form exists in DocumentLog
            $docLog = \App\Models\DocumentLog::where('staff_id', $staff->id)
                ->where(function($q) {
                    $q->where('template_key', 'direct_deposit')
                      ->orWhere('template_title', 'like', '%Deposit%')
                      ->orWhere('template_title', 'like', '%Payout%')
                      ->orWhere('template_title', 'like', '%Compensation%');
                })
                ->latest()
                ->first();

            if ($docLog && !empty($docLog->content)) {
                return redirect()->route('staff.documents.print', $docLog->id);
            }

            // Fallback: Dynamically generate official compensation & payout PDF form
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('frontend.theme1.auth-staff.direct-deposit-pdf', [
                'title' => 'Compensation & Payout Authorization - ' . $staff->name,
                'staff' => $staff,
                'detail' => $detail,
            ]);

            return $pdf->download('Compensation_Payout_Authorization_' . preg_replace('/[^A-Za-z0-9_\-]/', '_', $staff->name) . '.pdf');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Verify payment details
     */
    public function verifyPayment(Request $request, $id)
    {
        $request->validate([
            'payment_verified' => 'required|boolean',
        ]);

        try {
            $staff = User::role('staff')->findOrFail($id);
            $detail = $staff->staffDetail;

            if (!$detail) {
                abort(404, 'Staff details not found.');
            }

            $detail->update([
                'payment_verified' => $request->payment_verified,
            ]);

            // Notify Staff via Email
            if ($staff && $staff->email) {
                $statusStr = $request->payment_verified ? __('APPROVED') : __('REJECTED');
                $this->sendEmailNotification(
                    $staff->email,
                    __('Payment Verification Status Changed'),
                    __('Your uploaded payment preferences documents have been ') . $statusStr . __(' by the administrator.')
                );
            }

            $statusStr = $request->payment_verified ? __('verified') : __('unverified');
            return $this->backWithSuccess(__('Staff payment details marked as ') . $statusStr);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * List all tasks and assign tasks
     */
    public function tasksIndex()
    {
        $tasks = StaffTask::with('user')->orderBy('created_at', 'desc')->get();
        $staffUsers = User::role('staff')->get();
        $title = __('Corporate Tasks');

        return view('backend.pages.staff.tasks', compact('tasks', 'staffUsers', 'title'));
    }

    /**
     * Store new task and alert staff via email
     */
    public function tasksStore(Request $request)
    {
        $request->validate([
            'staff_user_id' => ['required', 'exists:users,id', function ($attribute, $value, $fail) {
                if (!User::role('staff')->whereKey($value)->exists()) {
                    $fail('The selected user is not a staff member.');
                }
            }],
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'due_date' => 'nullable|date',
            'task_attachment' => 'nullable|file|mimes:pdf,docx,doc,xls,xlsx,csv,jpeg,png,jpg,zip|max:15360',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('task_attachment')) {
            $file = $request->file('task_attachment');
            $dir = public_path('upload/staff-tasks');
            if (!\Illuminate\Support\Facades\File::exists($dir)) {
                \Illuminate\Support\Facades\File::makeDirectory($dir, 0755, true);
            }
            $fileName = 'task_brief_' . time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $file->getClientOriginalName());
            $file->move($dir, $fileName);
            $attachmentPath = 'upload/staff-tasks/' . $fileName;
        }

        $task = StaffTask::create([
            'staff_user_id' => $request->staff_user_id,
            'title' => $request->title,
            'description' => $request->description,
            'due_date' => $request->due_date,
            'status' => 'pending',
            'attachment_path' => $attachmentPath,
        ]);

        // Email Alert to Staff
        $staff = User::findOrFail($request->staff_user_id);
        try {
            ActivityLog::log('Task Created', "Task #{$task->id} \"{$task->title}\" assigned to {$staff->name} (user #{$staff->id})");
        } catch (\Throwable $e) {
        }
        if ($staff && $staff->email) {
            $this->sendEmailNotification(
                $staff->email,
                __('New Corporate Task Assigned: ') . $request->title,
                __('You have been assigned a new task: "') . $request->title . "\"\n" .
                __('Description: ') . $request->description . "\n" .
                __('Due Date: ') . ($request->due_date ? Carbon::parse($request->due_date)->format('M d, Y') : __('No deadline')) . "\n" .
                ($attachmentPath ? __('A document attachment has been linked for your review.') : '')
            );
        }

        return $this->backWithSuccess(__('Task #') . $task->id . ' ' . __('created and assigned to') . ' ' . $staff->name . '. The staff member has been notified via email.');
    }

    /**
     * Update task status (e.g. Approve completion)
     */
    public function tasksStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,in_progress,review,completed,approved',
        ]);

        $task = StaffTask::findOrFail($id);
        $task->update(['status' => $request->status]);

        // Email Alert to Staff
        $staff = $task->user;
        if ($staff && $staff->email) {
            $this->sendEmailNotification(
                $staff->email,
                __('Task Status Update: ') . $task->title,
                __('Your assigned task "') . $task->title . __('" status has been updated to: ') . strtoupper($request->status)
            );
        }

        return $this->backWithSuccess(__('Task status updated to ') . $request->status);
    }

    /**
     * Delete corporate task
     */
    public function tasksDestroy($id)
    {
        $task = StaffTask::findOrFail($id);
        $task->delete();

        return $this->backWithSuccess(__('Task deleted successfully.'));
    }

    /**
     * List Payout Requests
     */
    public function payoutsIndex()
    {
        $payoutRequests = StaffPayoutRequest::with('user')->orderBy('created_at', 'desc')->get();
        $title = __('Staff Payout Requests');

        return view('backend.pages.staff.payouts', compact('payoutRequests', 'title'));
    }

    /**
     * Update payout request status (Approve / Mark paid / Decline)
     */
    public function payoutsStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,approved,paid,rejected,declined',
        ]);

        $payout = StaffPayoutRequest::findOrFail($id);

        if ($request->status === 'paid' || $request->status === 'approved') {
            \App\Services\TelegramApprovalService::approveStaffPayout($payout->id, 'Practice Administrator');
        } elseif ($request->status === 'rejected' || $request->status === 'declined') {
            \App\Services\TelegramApprovalService::rejectStaffPayout($payout->id, $request->notes ?? 'Declined by Administrator', 'Practice Administrator');
        } else {
            $payout->update(['status' => $request->status]);
        }

        // Email Alert to Staff
        $staff = $payout->user;
        if ($staff && $staff->email) {
            $this->sendEmailNotification(
                $staff->email,
                __('Payout Request Update - Status: ') . strtoupper($request->status),
                __('Your request for a payout of $') . number_format($payout->amount, 2) . __(' has been marked as: ') . strtoupper($request->status)
            );
        }

        return $this->backWithSuccess(__('Payout request marked as ') . $request->status);
    }

    /**
     * Poll messages since last_id
     */
    public function pollMessages(Request $request, $id)
    {
        try {
            $staff = User::role('staff')->findOrFail($id);
            $adminUser = Auth::user();
            $lastId = intval($request->get('last_id', 0));

            $this->markStaffConversationRead($staff, $adminUser);

            $newMessages = StaffMessage::where('staff_user_id', $staff->id)
                ->where('officer_user_id', $adminUser->id)
                ->where('id', '>', $lastId)
                ->orderBy('id', 'asc')
                ->get();

            $data = [];
            foreach ($newMessages as $msg) {
                $data[] = [
                    'id' => $msg->id,
                    'sender_id' => $msg->sender_id,
                    'is_sent' => ($msg->sender_id === $adminUser->id),
                    'message' => $msg->message,
                    'file' => $msg->file,
                    'file_name' => $msg->file_name,
                    'created_at' => $msg->created_at->format('M d, h:i A'),
                    'read' => (bool) $msg->read,
                    'read_at' => $msg->read_at ? $msg->read_at->toIso8601String() : null,
                ];
            }

            $sentStatus = StaffMessage::where('staff_user_id', $staff->id)
                ->where('officer_user_id', $adminUser->id)
                ->where('sender_id', $adminUser->id)
                ->orderBy('id', 'desc')
                ->limit(100)
                ->get()
                ->map(fn($msg) => [
                    'id' => $msg->id,
                    'read_at' => $msg->read_at ? $msg->read_at->toIso8601String() : null,
                ])
                ->values();

            $staffTyping = \Illuminate\Support\Facades\Cache::get("typing_draft_staff_{$staff->id}");

            return response()->json([
                'success' => true,
                'messages' => $data,
                'sent_status' => $sentStatus,
                'receipts_enabled' => ReadReceiptService::canShowReceipts($adminUser, $staff),
                'my_receipts_enabled' => (bool) $adminUser->read_receipts_enabled,
                'staff_typing' => $staffTyping,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Manage itemized ledger entries
     */
    public function ledgerIndex($id)
    {
        try {
            $staff = User::role('staff')->findOrFail($id);
            $staffDetail = $staff->staffDetail;
            $entries = $staff->staffLedgerEntries()->orderBy('entry_date', 'desc')->orderBy('id', 'desc')->get();
            $title = __('Financial Ledger for ') . $staff->name;

            // Synchronized wage & payout metrics matching staff portal
            $timeLogs = $staff->staffTimeLogs()->whereNotNull('clocked_out_at')->get();
            $totalEarned = $timeLogs->sum('earned_amount');
            $totalHoursWorked = round($timeLogs->sum('duration_seconds') / 3600, 2);

            $netOwed = ($staffDetail->reimbursement ?? 0) + ($staffDetail->bonus ?? 0) - ($staffDetail->debt ?? 0);
            $totalGross = $totalEarned + $netOwed;

            $totalPaidOut = $staff->staffPayoutRequests()->whereIn('status', ['approved', 'paid'])->sum('amount');
            $pendingPayouts = $staff->staffPayoutRequests()->where('status', 'pending')->sum('amount');
            $availableBalance = max(0, $totalGross - $totalPaidOut - $pendingPayouts);
            $payoutRequests = $staff->staffPayoutRequests()->orderBy('created_at', 'desc')->get();

            return view('backend.pages.staff.ledger', compact(
                'staff', 'staffDetail', 'entries', 'title',
                'totalEarned', 'totalHoursWorked', 'netOwed', 'totalGross',
                'totalPaidOut', 'pendingPayouts', 'availableBalance', 'payoutRequests'
            ));
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Helper to recalculate and update staff details totals
     */
    protected function recalculateStaffLedgerTotals($staff)
    {
        $detail = $staff->staffDetail;
        if ($detail) {
            $totals = $staff->staffLedgerEntries()
                ->where('status', '!=', 'pending')
                ->selectRaw("
                    SUM(CASE WHEN type = 'reimbursement' THEN (amount - paid_amount) ELSE 0 END) as total_reim,
                    SUM(CASE WHEN type = 'debt' THEN (amount - paid_amount) ELSE 0 END) as total_debt,
                    SUM(CASE WHEN type = 'bonus' THEN (amount - paid_amount) ELSE 0 END) as total_bonus
                ")
                ->first();
            $detail->update([
                'reimbursement' => max(0, $totals->total_reim ?: 0.00),
                'debt' => max(0, $totals->total_debt ?: 0.00),
                'bonus' => max(0, $totals->total_bonus ?: 0.00),
            ]);
        }
    }

    /**
     * Store new ledger entry
     */
    public function ledgerStore(Request $request, $id)
    {
        $request->validate([
            'type' => 'required|in:debt,reimbursement,bonus',
            'amount' => 'required|numeric|min:0.01',
            'paid_amount' => 'nullable|numeric|min:0|max:' . $request->amount,
            'description' => 'required|string|max:255',
            'entry_date' => 'required|date',
            'attachment' => 'nullable|file|mimes:pdf,jpeg,png,jpg,zip|max:10240',
        ]);

        try {
            $staff = User::role('staff')->findOrFail($id);

            $amount = floatval($request->amount);
            $paidAmount = floatval($request->get('paid_amount', 0));
            $status = 'approved';
            if ($paidAmount >= $amount) {
                $status = 'paid';
            } elseif ($paidAmount > 0) {
                $status = 'partially_paid';
            }

            $attachmentPath = null;
            if ($request->hasFile('attachment')) {
                $filename = 'ledger_' . time() . '_' . uniqid() . '.' . $request->attachment->getClientOriginalExtension();
                $request->attachment->move(public_path('upload/staff-ledger'), $filename);
                $attachmentPath = 'upload/staff-ledger/' . $filename;
            }

            \App\Models\StaffLedgerEntry::create([
                'user_id' => $staff->id,
                'type' => $request->type,
                'amount' => $amount,
                'paid_amount' => $paidAmount,
                'status' => $status,
                'attachment_path' => $attachmentPath,
                'description' => $request->description,
                'entry_date' => $request->entry_date,
                'created_by' => 'admin',
            ]);

            $this->recalculateStaffLedgerTotals($staff);

            return redirect()->route('admin.staff.ledger.index', $staff->id)->with('success', __('Ledger entry added successfully.'));
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Approve a staff pending request
     */
    public function ledgerApprove(Request $request, $id, $entryId)
    {
        try {
            $staff = User::role('staff')->findOrFail($id);
            $entry = \App\Models\StaffLedgerEntry::where('user_id', $staff->id)->findOrFail($entryId);
            
            $request->validate([
                'paid_amount' => 'nullable|numeric|min:0|max:' . $entry->amount,
            ]);

            $paidAmount = floatval($request->get('paid_amount', 0));
            $status = 'approved';
            if ($paidAmount >= $entry->amount) {
                $status = 'paid';
            } elseif ($paidAmount > 0) {
                $status = 'partially_paid';
            }

            $entry->update([
                'paid_amount' => $paidAmount,
                'status' => $status,
            ]);

            $this->recalculateStaffLedgerTotals($staff);

            return redirect()->back()->with('success', __('Ledger entry approved successfully.'));
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Record a payment/settlement on an approved entry
     */
    public function ledgerPay(Request $request, $id, $entryId)
    {
        try {
            $staff = User::role('staff')->findOrFail($id);
            $entry = \App\Models\StaffLedgerEntry::where('user_id', $staff->id)->findOrFail($entryId);

            $maxPayable = $entry->amount - $entry->paid_amount;
            $request->validate([
                'payment_amount' => 'required|numeric|min:0.01|max:' . $maxPayable,
            ]);

            $paymentAmount = floatval($request->payment_amount);
            $newPaid = $entry->paid_amount + $paymentAmount;
            $status = 'partially_paid';
            if ($newPaid >= $entry->amount) {
                $status = 'paid';
            }

            $entry->update([
                'paid_amount' => $newPaid,
                'status' => $status,
            ]);

            $this->recalculateStaffLedgerTotals($staff);

            return redirect()->back()->with('success', __('Payment recorded successfully.'));
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Download proof documents uploaded in the ledger
     */
    public function downloadLedgerProof($entryId)
    {
        try {
            $entry = \App\Models\StaffLedgerEntry::findOrFail($entryId);
            
            $filePath = public_path($entry->attachment_path);
            if (empty($entry->attachment_path) || !file_exists($filePath)) {
                return redirect()->back()->with('error', __('The proof document was not found or has not been uploaded.'));
            }

            return response()->download($filePath);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Delete ledger entry
     */
    public function ledgerDestroy($id, $entryId)
    {
        try {
            $staff = User::role('staff')->findOrFail($id);
            $entry = \App\Models\StaffLedgerEntry::where('user_id', $staff->id)->findOrFail($entryId);
            $entry->delete();

            $this->recalculateStaffLedgerTotals($staff);

            return redirect()->route('admin.staff.ledger.index', $staff->id)->with('success', __('Ledger entry deleted successfully.'));
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Toggle lock/freeze state for staff account
     */
    public function toggleLock($id)
    {
        try {
            $staff = User::role('staff')->findOrFail($id);
            $isCurrentlyLocked = (bool)$staff->is_locked || ($staff->account_locked_until && $staff->account_locked_until > now());

            if ($isCurrentlyLocked) {
                $staff->is_locked = false;
                $staff->account_locked_until = null;
                $staff->failed_pin_attempts = 0;
                $msg = __("Staff member ':name' account has been unlocked.", ['name' => $staff->name]);
                \App\Models\SystemAuditLog::logAction('STAFF_UNLOCKED', "Admin unlocked staff member #{$staff->id} ({$staff->email})", auth()->id(), 'admin');
            } else {
                $staff->is_locked = true;
                $staff->account_locked_until = now()->addDays(365);
                $msg = __("Staff member ':name' account has been locked and suspended.", ['name' => $staff->name]);
                \App\Models\SystemAuditLog::logAction('STAFF_LOCKED', "Admin locked staff member #{$staff->id} ({$staff->email})", auth()->id(), 'admin');
            }
            $staff->save();

            return redirect()->back()->with('success', $msg);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
