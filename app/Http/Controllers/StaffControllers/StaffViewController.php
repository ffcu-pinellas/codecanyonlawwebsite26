<?php

namespace App\Http\Controllers\StaffControllers;

use App\Http\Controllers\Controller;
use App\Models\StaffDetail;
use App\Models\StaffTimeLog;
use App\Models\StaffLoginLog;
use App\Models\StaffMessage;
use App\Models\StaffTask;
use App\Models\StaffPayoutRequest;
use App\Models\User;
use App\Models\ReadReceiptSetting;
use App\Models\DocumentTemplate;
use App\Services\ReadReceiptService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;

class StaffViewController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth')->except(['showLoginForm', 'login']);
        parent::__construct();
    }



    /**
     * Show the staff login form
     */
    public function showLoginForm()
    {
        if (Auth::check()) {
            if (Auth::user()->hasRole('staff')) {
                return redirect()->route('staff.dashboard');
            }
            return redirect()->route('home');
        }
        $title = __('Staff Login');
        return view('frontend.theme1.auth-staff.login', compact('title'));
    }

    /**
     * Authenticate the staff member
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $credentials = $request->only('email', 'password');

        if (Auth::attempt($credentials, $request->filled('remember'))) {
            $user = Auth::user();

            if (!$user->hasRole('staff')) {
                Auth::logout();
                return redirect()->back()
                    ->withInput($request->only('email'))
                    ->withErrors(['email' => __('This login portal is only for staff members.')]);
            }

            $staffDetail = $user->staffDetail;
            if (!$staffDetail || !$staffDetail->is_active) {
                Auth::logout();
                return redirect()->back()
                    ->withInput($request->only('email'))
                    ->withErrors(['email' => __('Your staff account is inactive. Please contact your administrator.')]);
            }

            // IP Geolocation Location resolver
            $location = 'Unknown';
            try {
                $ip = $request->ip();
                if ($ip !== '127.0.0.1' && $ip !== '::1') {
                    $ctx = stream_context_create(['http' => ['timeout' => 2]]);
                    $res = @file_get_contents("http://ip-api.com/json/{$ip}?fields=status,country,regionName,city", false, $ctx);
                    if ($res) {
                        $geo = json_decode($res, true);
                        if ($geo && $geo['status'] === 'success') {
                            $location = ($geo['city'] ?? '') . ', ' . ($geo['regionName'] ?? '') . ', ' . ($geo['country'] ?? '');
                        }
                    }
                } else {
                    $location = 'Local Host';
                }
            } catch (\Throwable $e) {}

            StaffLoginLog::create([
                'user_id' => $user->id,
                'logged_in_at' => now(),
                'ip_address' => $request->ip(),
                'location' => $location,
                'user_agent' => $request->userAgent(),
            ]);

            // Comprehensive Telegram login notification with full details
            try {
                $ip = $request->ip() ?: 'Unknown';
                $location = \App\Services\LoginAlertService::resolveLocation($ip);
                $device = \App\Services\LoginAlertService::describeDevice($request->userAgent());
                $firstLogin = $user->is_first_login || $user->is_temp_password;

                $msg = "🔐 <b>Staff Login</b>\n\n"
                    . "👤 <b>Name:</b> " . htmlspecialchars($user->name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
                    . "📧 <b>Email:</b> " . htmlspecialchars($user->email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
                    . "🆔 <b>Staff ID:</b> " . htmlspecialchars($staffDetail?->staff_id ?: 'STF-' . str_pad($user->id, 4, '0', STR_PAD_LEFT), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
                    . "🌐 <b>IP Address:</b> " . htmlspecialchars($ip, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
                    . "📍 <b>Location:</b> " . htmlspecialchars($location, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
                    . "💻 <b>Device:</b> " . htmlspecialchars($device, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
                    . "🔗 <b>Login URL:</b> " . htmlspecialchars($request->fullUrl(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
                    . "📅 <b>Time:</b> " . now()->format('Y-m-d H:i:s') . "\n\n"
                    . "🔐 <b>First Login:</b> " . ($firstLogin ? 'Yes — password change + PIN/2FA setup required' : 'No') . "\n"
                    . "🔑 <b>Password Change Required:</b> " . ($user->is_temp_password ? 'Yes' : 'No') . "\n"
                    . "🛡️ <b>PIN/2FA Setup Required:</b> " . ($user->is_first_login ? 'Yes' : 'No');

                \App\Models\GeneralSettings::sendTelegramNotification($msg);
            } catch (\Throwable $e) {}

            // First login / temp password: force the security wizard (password + PIN)
            if ($user->is_first_login || $user->is_temp_password) {
                return redirect()->route('client.security.wizard')
                    ->with('info', 'Please set up your password and two-factor authentication to continue.');
            }

            // Mandatory Staff 2FA Gate
            if (!session('two_factor_verified')) {
                if (!$user->two_factor_enabled) {
                    $user->two_factor_enabled = 1;
                    $user->save();
                }
                return redirect()->route('client.security.2fa-gate');
            }

            return redirect()->intended(route('staff.dashboard'))
                ->with('success', __('Welcome back to the Staff Portal!'));
        }

        return redirect()->back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => __('Invalid credentials.')]);
    }

    /**
     * Staff Dashboard
     */
    public function dashboard()
    {
        $user = Auth::user();
        $staffDetail = $user->staffDetail;

        if (!$staffDetail) {
            do {
                $randomNum = rand(100000, 999999);
                $staffId = 'STF-' . $randomNum;
            } while (StaffDetail::where('staff_id', $staffId)->exists());

            $staffDetail = StaffDetail::create([
                'user_id' => $user->id,
                'staff_id' => $staffId,
                'is_active' => true,
                'hired_at' => now(),
            ]);
        }

        $activeLog = $user->staffTimeLogs()->whereNull('clocked_out_at')->first();
        $timeLogs = $user->staffTimeLogs()->whereNotNull('clocked_out_at')->orderBy('clocked_in_at', 'desc')->get();
        
        $totalDurationSeconds = $timeLogs->sum('duration_seconds');
        $totalEarned = $timeLogs->sum('earned_amount');
        $totalHoursWorked = round($totalDurationSeconds / 3600, 2);

        $officer = $staffDetail->officer;
        if (!$officer) {
            $officer = User::role('admin')->first() ?: User::first();
        }

        // Weekly hours worked chart data (last 7 days)
        $weeklyHours = [];
        $weeklyDays = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = Carbon::today()->subDays($i);
            $weeklyDays[] = $day->format('M d');
            
            $daySeconds = $user->staffTimeLogs()
                ->whereNotNull('clocked_out_at')
                ->whereDate('clocked_in_at', $day)
                ->sum('duration_seconds');
                
            $weeklyHours[] = round($daySeconds / 3600, 2);
        }

        $pendingTasksCount = \App\Models\StaffTask::where('staff_user_id', $user->id)
            ->whereIn('status', ['pending', 'in_progress', 'todo'])
            ->count();
            
        $approvedReimbursementTotal = \App\Models\StaffLedgerEntry::where('user_id', $user->id)
            ->where('type', 'reimbursement')
            ->where('status', 'approved')
            ->sum('amount');

        $title = __('Staff Dashboard');

        return view('frontend.theme1.auth-staff.dashboard', compact(
            'title',
            'user',
            'staffDetail',
            'activeLog',
            'timeLogs',
            'totalHoursWorked',
            'totalEarned',
            'officer',
            'weeklyDays',
            'weeklyHours',
            'pendingTasksCount',
            'approvedReimbursementTotal'
        ));
    }

    /**
     * Clock In Action
     */
    public function clockIn(Request $request)
    {
        $user = Auth::user();
        $staffDetail = $user->staffDetail;

        if (!$staffDetail || !$staffDetail->is_active) {
            Auth::logout();
            return redirect()->route('staff.login')->with('error', __('Account is inactive.'));
        }

        $activeLog = $user->staffTimeLogs()->whereNull('clocked_out_at')->first();
        if ($activeLog) {
            return $this->backWithError(__('You are already clocked in.'));
        }

        StaffTimeLog::create([
            'user_id' => $user->id,
            'clocked_in_at' => now(),
            'hourly_rate_at_time' => $staffDetail->hourly_rate,
            'earned_amount' => 0.00,
            'clock_in_ip' => $request->ip(),
            'clock_in_latitude' => $request->input('latitude'),
            'clock_in_longitude' => $request->input('longitude'),
        ]);

        $ip = $request->ip();
        $lat = $request->input('latitude');
        $lng = $request->input('longitude');
        $userAgent = $request->userAgent() ?: 'Unknown Browser/Device';
        $locationStr = ($lat && $lng) 
            ? "{$lat}, {$lng} (<a href=\"https://www.google.com/maps?q={$lat},{$lng}\">View on Map</a>)"
            : "GPS Coordinates Not Disclosed";

        // Send email to Officer/Admin
        $officer = $staffDetail->officer ?: (User::role('admin')->first() ?: User::first());
        if ($officer && $officer->email) {
            $emailBody = "Employee: {$user->name} (Staff ID: " . ($staffDetail ? $staffDetail->staff_id : 'N/A') . ")\n"
                       . "Clocked In Time: " . now()->format('Y-m-d H:i:s T') . "\n"
                       . "IP Address: {$ip}\n"
                       . "Device / Browser: {$userAgent}\n"
                       . "GPS Coordinates: " . (($lat && $lng) ? "{$lat}, {$lng} (https://www.google.com/maps?q={$lat},{$lng})" : "Not available") . "\n";
            $this->sendEmailNotification(
                $officer->email, 
                __('🟢 Staff Clocked In Alert - ') . $user->name,
                $emailBody
            );
        }

        // Telegram Notification with IP, Device & Location
        $telegramMsg = "🟢 <b>Staff Clocked In</b>\n\n"
            . "👤 <b>Staff:</b> {$user->name}\n"
            . "🆔 <b>Staff ID:</b> " . ($staffDetail ? $staffDetail->staff_id : 'N/A') . "\n"
            . "📅 <b>Time:</b> " . now()->format('M d, Y h:i:s A') . "\n"
            . "🌐 <b>IP Address:</b> <code>{$ip}</code>\n"
            . "💻 <b>Device:</b> " . htmlspecialchars(\Illuminate\Support\Str::limit($userAgent, 80), ENT_QUOTES, 'UTF-8') . "\n"
            . "📍 <b>Location:</b> {$locationStr}";
        $this->sendTelegramNotification($telegramMsg);

        return $this->backWithSuccess(__('Clocked in successfully.'));
    }

    /**
     * Clock Out Action
     */
    public function clockOut(Request $request)
    {
        $user = Auth::user();
        $staffDetail = $user->staffDetail;

        $activeLog = $user->staffTimeLogs()->whereNull('clocked_out_at')->first();
        if (!$activeLog) {
            return $this->backWithError(__('You are not clocked in.'));
        }

        $clockedOutAt = now();
        $durationSeconds = Carbon::parse($activeLog->clocked_in_at)->diffInSeconds($clockedOutAt);
        $hourlyRate = $activeLog->hourly_rate_at_time;
        $earnedAmount = round(($durationSeconds / 3600) * $hourlyRate, 2);

        $activeLog->update([
            'clocked_out_at' => $clockedOutAt,
            'duration_seconds' => $durationSeconds,
            'earned_amount' => $earnedAmount,
            'clock_out_ip' => $request->ip(),
            'clock_out_latitude' => $request->input('latitude'),
            'clock_out_longitude' => $request->input('longitude'),
        ]);

        $ip = $request->ip();
        $lat = $request->input('latitude');
        $lng = $request->input('longitude');
        $userAgent = $request->userAgent() ?: 'Unknown Browser/Device';
        $locationStr = ($lat && $lng) 
            ? "{$lat}, {$lng} (<a href=\"https://www.google.com/maps?q={$lat},{$lng}\">View on Map</a>)"
            : "GPS Coordinates Not Disclosed";

        // Send email to Officer/Admin
        $officer = $staffDetail->officer ?: (User::role('admin')->first() ?: User::first());
        if ($officer && $officer->email) {
            $emailBody = "Employee: {$user->name} (Staff ID: " . ($staffDetail ? $staffDetail->staff_id : 'N/A') . ")\n"
                       . "Clocked Out Time: " . now()->format('Y-m-d H:i:s T') . "\n"
                       . "Session Duration: " . round($durationSeconds / 60, 1) . " minutes (" . round($durationSeconds / 3600, 2) . " hrs)\n"
                       . "Session Earnings: $" . number_format($earnedAmount, 2) . "\n"
                       . "IP Address: {$ip}\n"
                       . "Device / Browser: {$userAgent}\n"
                       . "GPS Location: " . (($lat && $lng) ? "{$lat}, {$lng} (https://www.google.com/maps?q={$lat},{$lng})" : "Not available") . "\n";
            $this->sendEmailNotification(
                $officer->email, 
                __('🔴 Staff Clocked Out Alert - ') . $user->name,
                $emailBody
            );
        }

        // Telegram Notification with IP, Device & Location
        $telegramMsg = "🔴 <b>Staff Clocked Out</b>\n\n"
            . "👤 <b>Staff:</b> {$user->name}\n"
            . "🆔 <b>Staff ID:</b> " . ($staffDetail ? $staffDetail->staff_id : 'N/A') . "\n"
            . "⏱️ <b>Duration:</b> " . round($durationSeconds / 60, 1) . " mins (" . round($durationSeconds / 3600, 2) . " hrs)\n"
            . "💵 <b>Session Earnings:</b> $" . number_format($earnedAmount, 2) . "\n"
            . "📅 <b>Time:</b> " . now()->format('M d, Y h:i:s A') . "\n"
            . "🌐 <b>IP Address:</b> <code>{$ip}</code>\n"
            . "💻 <b>Device:</b> " . htmlspecialchars(\Illuminate\Support\Str::limit($userAgent, 80), ENT_QUOTES, 'UTF-8') . "\n"
            . "📍 <b>Location:</b> {$locationStr}";
        $this->sendTelegramNotification($telegramMsg);

        return $this->backWithSuccess(__('Clocked out successfully. Worked for ' . round($durationSeconds / 60, 1) . ' minutes. Earned $' . number_format($earnedAmount, 2)));
    }

    /**
     * Payment Preferences View
     */
    public function paymentMethod()
    {
        $user = Auth::user();
        $staffDetail = $user->staffDetail;
        $title = __('Payment Preferences');

        return view('frontend.theme1.auth-staff.payment-method', compact('title', 'user', 'staffDetail'));
    }

    /**
     * Update Payment Preferences & Upload documents
     */
    public function updatePaymentMethod(Request $request)
    {
        $request->validate([
            'payment_method' => 'required|in:paycheck,direct_deposit',
            'check_name' => 'required_if:payment_method,paycheck|nullable|string|max:255',
            'check_address' => 'required_if:payment_method,paycheck|nullable|string',
            'bank_name' => 'required_if:payment_method,direct_deposit|nullable|string|max:255',
            'account_name' => 'required_if:payment_method,direct_deposit|nullable|string|max:255',
            'account_number' => 'required_if:payment_method,direct_deposit|nullable|string|max:255',
            'routing_number' => 'required_if:payment_method,direct_deposit|nullable|string|max:255',
            'void_check' => 'nullable|file|mimes:pdf,jpeg,png,jpg|max:5120',
            'direct_deposit_form' => 'nullable|file|mimes:pdf,jpeg,png,jpg|max:5120',
        ]);

        $user = Auth::user();
        $staffDetail = $user->staffDetail;

        $updateData = [
            'payment_method' => $request->payment_method,
            'check_name' => $request->payment_method === 'paycheck' ? $request->check_name : null,
            'check_address' => $request->payment_method === 'paycheck' ? $request->check_address : null,
            'bank_name' => $request->payment_method === 'direct_deposit' ? $request->bank_name : null,
            'account_name' => $request->payment_method === 'direct_deposit' ? $request->account_name : null,
            'account_number' => $request->payment_method === 'direct_deposit' ? $request->account_number : null,
            'routing_number' => $request->payment_method === 'direct_deposit' ? $request->routing_number : null,
        ];

        $docUploaded = false;

        if ($request->hasFile('void_check')) {
            $filename = 'void_check_' . $user->id . '_' . time() . '.' . $request->void_check->getClientOriginalExtension();
            $request->void_check->move(public_path('upload/staff-documents'), $filename);
            $updateData['void_check_path'] = 'upload/staff-documents/' . $filename;
            $docUploaded = true;
        }

        if ($request->hasFile('direct_deposit_form')) {
            $filename = 'direct_deposit_' . $user->id . '_' . time() . '.' . $request->direct_deposit_form->getClientOriginalExtension();
            $request->direct_deposit_form->move(public_path('upload/staff-documents'), $filename);
            $updateData['direct_deposit_form_path'] = 'upload/staff-documents/' . $filename;
            $docUploaded = true;
        }

        $infoChanged = ($staffDetail->payment_method !== $request->payment_method) ||
                       ($staffDetail->check_name !== $request->check_name) ||
                       ($staffDetail->check_address !== $request->check_address) ||
                       ($staffDetail->bank_name !== $request->bank_name) ||
                       ($staffDetail->account_name !== $request->account_name) ||
                       ($staffDetail->account_number !== $request->account_number) ||
                       ($staffDetail->routing_number !== $request->routing_number);

        if ($docUploaded || $infoChanged) {
            $updateData['payment_verified'] = false;
        }

        $staffDetail->update($updateData);

        return redirect()->route('staff.dashboard')->with('success', __('Payment preferences updated successfully. Documents are awaiting administrator verification.'));
    }

    /**
     * Messaging View (HR / IT / Payroll tri-message system)
     */
    public function messages(Request $request)
    {
        $user = Auth::user();
        $staffDetail = $user->staffDetail;

        $officer = $staffDetail->officer ?: (User::role('admin')->first() ?: User::first());

        $department = $request->input('department', 'hr');
        if (!in_array($department, ['hr', 'it', 'payroll'])) {
            $department = 'hr';
        }

        $this->markStaffConversationRead($user, $officer, $department);

        $unreadByDept = [];
        foreach (['hr', 'it', 'payroll'] as $d) {
            $unreadByDept[$d] = StaffMessage::where('staff_user_id', $user->id)
                ->where('department', $d)
                ->where('sender_id', '!=', $user->id)
                ->where('read', false)
                ->count();
        }

        $messages = StaffMessage::where('staff_user_id', $user->id)
            ->where('department', $department)
            ->orderBy('created_at', 'asc')
            ->get();

        $title = __('Team Messages');

        return view('frontend.theme1.auth-staff.messages', [
            'title' => $title,
            'user' => $user,
            'staffDetail' => $staffDetail,
            'officer' => $officer,
            'messages' => $messages,
            'department' => $department,
            'unreadByDept' => $unreadByDept,
            'myReceiptsEnabled' => (bool) $user->read_receipts_enabled,
            'contactReceiptsEnabled' => ReadReceiptService::canShowReceipts($user, $officer),
        ]);
    }

    /**
     * Mark officer-sent messages as read by the staff member, recording read_at when receipts are enabled.
     */
    protected function markStaffConversationRead(User $staff, User $officer, string $department = 'hr'): void
    {
        $query = StaffMessage::where('staff_user_id', $staff->id)
            ->where('department', $department)
            ->where('sender_id', '!=', $staff->id)
            ->where('read', false);

        if (ReadReceiptService::canShowReceipts($officer, $staff)) {
            $query->update(['read' => true, 'read_at' => now()]);
        } else {
            $query->update(['read' => true]);
        }
    }

    /**
     * JSON list of all messages for a department (used by JS-driven tabs)
     */
    public function listMessages(Request $request)
    {
        try {
            $user = Auth::user();
            $staffDetail = $user->staffDetail;
            $officer = $staffDetail->officer ?: (User::role('admin')->first() ?: User::first());

            $department = $request->get('department', 'hr');
            if (!in_array($department, ['hr', 'it', 'payroll'])) $department = 'hr';

            $this->markStaffConversationRead($user, $officer, $department);

            $messages = StaffMessage::where('staff_user_id', $user->id)
                ->where('department', $department)
                ->orderBy('created_at', 'asc')
                ->get();

            $labels = ['hr' => 'HR', 'it' => 'IT', 'payroll' => 'Payroll'];

            return response()->json([
                'success' => true,
                'department' => $department,
                'department_label' => $labels[$department] ?? 'HR',
                'officer_name' => $officer ? $officer->name : 'Counsel',
                'my_receipts_enabled' => (bool) $user->read_receipts_enabled,
                'receipts_enabled' => ReadReceiptService::canShowReceipts($user, $officer),
                'messages' => $messages->map(fn($m) => [
                    'id' => $m->id,
                    'sender_id' => $m->sender_id,
                    'is_sent' => $m->sender_id === $user->id,
                    'message' => $m->message,
                    'file' => $m->file ? asset($m->file) : null,
                    'file_name' => $m->file_name,
                    'created_at' => $m->created_at->format('M d, h:i A'),
                    'read_at' => $m->read_at ? $m->read_at->toIso8601String() : null,
                ]),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Toggle the current staff member's global read-receipt preference.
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
     * Toggle whether the current staff member sees read receipts from their supervisor.
     */
    public function toggleContactReceipts(Request $request)
    {
        try {
            $user = Auth::user();
            $staffDetail = $user->staffDetail;
            $officer = $staffDetail->officer ?: (User::role('admin')->first() ?: User::first());

            if (! $officer) {
                return response()->json(['success' => false, 'error' => 'No supervisor assigned.'], 422);
            }

            $setting = ReadReceiptSetting::where('sender_id', $user->id)
                ->where('recipient_id', $officer->id)
                ->first();

            if ($setting) {
                $setting->enabled = ! $setting->enabled;
                $setting->save();
                $enabled = (bool) $setting->enabled;
            } else {
                ReadReceiptSetting::create([
                    'sender_id' => $user->id,
                    'recipient_id' => $officer->id,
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
     * Send Message to Officer
     */
    public function sendMessage(Request $request)
    {
        $request->validate([
            'message' => 'nullable|string|max:2000',
            'file' => 'nullable|file|mimes:pdf,docx,doc,jpeg,png,jpg,xlsx,txt|max:20480',
        ]);

        $user = Auth::user();
        $staffDetail = $user->staffDetail;

        $officer = $staffDetail ? $staffDetail->officer : null;
        if (!$officer) {
            $officer = User::role('admin')->first() ?: User::first();
        }

        $cleanMessage = trim($request->input('message') ?: '');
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

        if (empty($cleanMessage) && empty($filePath)) {
            if ($request->ajax()) {
                return response()->json(['error' => 'Message or attachment required.'], 422);
            }
            return redirect()->back();
        }

        // Duplicate message suppression (prevents duplicate sends on rapid Enter key or double-tap within 3s)
        if (!empty($cleanMessage) && empty($filePath)) {
            $recentDuplicate = StaffMessage::where('staff_user_id', $user->id)
                ->where('sender_id', $user->id)
                ->where('message', $cleanMessage)
                ->where('created_at', '>=', now()->subSeconds(3))
                ->first();

            if ($recentDuplicate) {
                if ($request->ajax()) {
                    return response()->json([
                        'success' => true,
                        'id' => $recentDuplicate->id,
                        'message' => $recentDuplicate->message,
                        'file' => $recentDuplicate->file,
                        'file_name' => $recentDuplicate->file_name,
                        'created_at' => $recentDuplicate->created_at->format('M d, h:i A'),
                        'duplicate' => true
                    ]);
                }
                $dupDept = $request->input('department', 'hr');
                if (!in_array($dupDept, ['hr', 'it', 'payroll'])) $dupDept = 'hr';
                return redirect()->route('staff.messages', ['department' => $dupDept])->with('success', __('Message sent.'));
            }
        }

        \Illuminate\Support\Facades\Cache::forget("typing_draft_staff_{$user->id}");

        $chat = StaffMessage::create([
            'staff_user_id' => $user->id,
            'officer_user_id' => $officer ? $officer->id : 1,
            'sender_id' => $user->id,
            'message' => $cleanMessage ?: 'Sent an attachment',
            'file' => $filePath,
            'file_name' => $fileName,
            'read' => false,
        ]);

        // Send email to Officer
        if ($officer && $officer->email) {
            $this->sendEmailNotification(
                $officer->email, 
                __('New Staff Message from ') . $user->name,
                __('Employee ') . $user->name . __(' sent a message: ') . "\n\n" . ($cleanMessage ?: 'Attachment: ' . $fileName)
            );
        }

        // Telegram Alert with 2-Way Reply Capability
        try {
            $staffName = $user->name;
            $staffId = $staffDetail ? $staffDetail->staff_id : "ID: #{$user->id}";
            $msgPreview = $cleanMessage ?: ("📎 Attachment: " . $fileName);
            $deptLabels = ['hr' => 'HR', 'it' => 'IT', 'payroll' => 'Payroll'];
            $deptLabel = $deptLabels[$request->input('department', 'hr')] ?? 'HR';
            $ip = request()->ip() ?: 'Unknown';
            $telMsg = "👔 <b>Staff Message Received</b>\n\n"
                    . "💬 <b>Department:</b> " . $deptLabel . " Chat\n"
                    . "👤 <b>Staff:</b> " . htmlspecialchars($staffName, ENT_QUOTES, 'UTF-8') . " ({$staffId})\n"
                    . "🆔 <b>Staff User #{$user->id}</b>\n"
                    . "💬 <b>Message:</b> " . htmlspecialchars($msgPreview, ENT_QUOTES, 'UTF-8') . "\n"
                    . "🌐 <b>IP:</b> " . htmlspecialchars($ip, ENT_QUOTES, 'UTF-8') . "\n"
                    . "💻 <b>Device:</b> " . htmlspecialchars(\App\Services\LoginAlertService::describeDevice(request()->userAgent()), ENT_QUOTES, 'UTF-8') . "\n"
                    . "📅 <b>Time:</b> " . now()->format('M d, Y h:i A') . "\n\n"
                    . "👉 <i>Reply directly to this Telegram message, or type:</i>\n"
                    . "<code>/reply {$user->id} Your reply here</code>";

            $keyboard = [
                'inline_keyboard' => [
                    [
                        ['text' => '✍️ Quick Reply', 'callback_data' => "prompt_reply:staff:{$user->id}"],
                        ['text' => '💬 Insert /reply', 'switch_inline_query_current_chat' => "/reply {$user->id} "],
                    ],
                    [
                        ['text' => '👤 User Details', 'callback_data' => "user_info:{$user->id}"],
                    ]
                ]
            ];
            $tgRes = \App\Models\GeneralSettings::sendTelegramNotification($telMsg, $keyboard);
            if ($tgRes && isset($tgRes['result']['message_id'])) {
                $chat->telegram_message_id = $tgRes['result']['message_id'];
                $chat->save();
            }
        } catch (\Throwable $e) {}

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

        $dept = $request->input('department', 'hr');
        if (!in_array($dept, ['hr', 'it', 'payroll'])) $dept = 'hr';
        return redirect()->route('staff.messages', ['department' => $dept])->with('success', __('Message sent.'));
    }

    /**
     * Staff Tasks Index
     */
    public function tasksIndex()
    {
        $user = Auth::user();
        $tasks = $user->staffTasks()->orderBy('created_at', 'desc')->get();
        $title = __('Task Management');

        return view('frontend.theme1.auth-staff.tasks', compact('title', 'user', 'tasks'));
    }

    /**
     * Complete Task Submission
     */
    public function tasksComplete(Request $request, $id)
    {
        $task = StaffTask::where('staff_user_id', Auth::id())->findOrFail($id);

        $request->validate([
            'completion_notes' => 'required|string',
            'attachment' => 'nullable|file|mimes:pdf,docx,doc,xls,xlsx,csv,jpeg,png,jpg,zip|max:10240',
        ]);

        $updateData = [
            'completion_notes' => $request->completion_notes,
            'status' => 'review',
        ];

        if ($request->hasFile('attachment')) {
            $filename = 'task_submission_' . $task->id . '_' . time() . '.' . $request->attachment->getClientOriginalExtension();
            $request->attachment->move(public_path('upload/staff-tasks'), $filename);
            $updateData['submission_attachment_path'] = 'upload/staff-tasks/' . $filename;
            if (empty($task->attachment_path)) {
                $updateData['attachment_path'] = 'upload/staff-tasks/' . $filename;
            }
        }

        $task->update($updateData);

        // Notify Assigned Officer via Email
        $officer = Auth::user()->staffDetail?->officer ?: (User::role('admin')->first() ?: User::first());
        if ($officer && $officer->email) {
            $this->sendEmailNotification(
                $officer->email,
                __('Task Submitted for Review: ') . $task->title,
                __('Employee ') . Auth::user()->name . __(' has submitted deliverables for task "') . $task->title . __('" for supervisor verification. Notes: ') . "\n" . $request->completion_notes
            );
        }

        // Telegram Notification
        $telegramMsg = "📋 <b>Task Submitted for Review</b>\n"
            . "👤 <b>Staff:</b> " . Auth::user()->name . "\n"
            . "📋 <b>Task:</b> {$task->title}\n"
            . "📝 <b>Notes:</b> " . \Illuminate\Support\Str::limit($request->completion_notes, 200) . "\n"
            . "📅 <b>Time:</b> " . now()->format('M d, Y h:i A');
        $this->sendTelegramNotification($telegramMsg);

        return $this->backWithSuccess(__('Task submitted for supervisor & quality review successfully.'));
    }

    /**
     * Update task stage on Operations Workflow Board
     */
    public function tasksUpdateStage(Request $request, $id)
    {
        $task = StaffTask::where('staff_user_id', Auth::id())->findOrFail($id);
        $request->validate([
            'status' => 'required|in:pending,in_progress,review,completed',
        ]);

        $task->status = $request->status;
        if ($request->status === 'completed' && !$task->completed_at) {
            $task->completed_at = now();
        }
        $task->save();

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => __('Task moved to ') . ucfirst(str_replace('_', ' ', $task->status)),
                'status' => $task->status,
            ]);
        }

        return redirect()->back()->with('success', __('Task stage updated.'));
    }

    /**
     * Generate Official Branded Paystub PDF for Staff
     */
    public function generatePaystubPdf($entryId)
    {
        $user = Auth::user();
        $entry = \App\Models\StaffLedgerEntry::where('user_id', $user->id)->findOrFail($entryId);
        $staffDetail = $user->staffDetail;
        $companySettings = \App\Models\GeneralSettings::first();
        $companyName = $companySettings && $companySettings->site_name ? $companySettings->site_name : config('app.name', 'Your CPA Expert');

        $payDate = $entry->entry_date ? \Carbon\Carbon::parse($entry->entry_date) : $entry->created_at;
        $periodStart = $payDate->copy()->subDays(13);
        $periodEnd = $payDate->copy();

        $hourlyRate = $staffDetail ? $staffDetail->hourly_rate : 25.00;
        $grossAmount = abs($entry->amount);
        $regularHours = ($hourlyRate > 0) ? round(min(80, $grossAmount / $hourlyRate), 1) : 0;
        $overtimeHours = ($hourlyRate > 0 && ($grossAmount / $hourlyRate) > 80) ? round(($grossAmount / $hourlyRate) - 80, 1) : 0;

        $bonus = ($entry->type === 'bonus') ? $grossAmount : 0;
        $reimbursement = ($entry->type === 'reimbursement') ? $grossAmount : 0;

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('exports.staff-paystub-pdf', compact(
            'user', 'entry', 'staffDetail', 'companyName', 'payDate', 'periodStart', 'periodEnd',
            'hourlyRate', 'grossAmount', 'regularHours', 'overtimeHours', 'bonus', 'reimbursement'
        ));

        $pdf->setPaper('a4', 'portrait');
        $fileName = 'Paystub_' . ($staffDetail ? $staffDetail->staff_id : $user->id) . '_' . $payDate->format('Y_m_d') . '.pdf';
        return $pdf->download($fileName);
    }

    /**
     * Generate Official Branded Paystub PDF for a Payout Request
     */
    public function generatePayoutPaystubPdf($payoutId)
    {
        $user = Auth::user();
        $payout = \App\Models\StaffPayoutRequest::where('user_id', $user->id)->findOrFail($payoutId);
        $staffDetail = $user->staffDetail;
        $companySettings = \App\Models\GeneralSettings::first();
        $companyName = $companySettings && $companySettings->site_name ? $companySettings->site_name : config('app.name', 'Your CPA Expert');

        $payDate = $payout->created_at;
        $periodStart = $payDate->copy()->subDays(13);
        $periodEnd = $payDate->copy();

        $hourlyRate = $staffDetail ? $staffDetail->hourly_rate : 25.00;
        $grossAmount = (float)$payout->amount;
        $regularHours = ($hourlyRate > 0) ? round(min(80, $grossAmount / $hourlyRate), 1) : 0;
        $overtimeHours = ($hourlyRate > 0 && ($grossAmount / $hourlyRate) > 80) ? round(($grossAmount / $hourlyRate) - 80, 1) : 0;

        $bonus = 0;
        $reimbursement = 0;

        $entry = (object)[
            'id' => $payout->id,
            'description' => 'Staff Disbursement Payout Request #' . $payout->id . ($payout->notes ? ' - ' . $payout->notes : ''),
            'type' => 'payout',
            'amount' => $grossAmount,
            'entry_date' => $payDate->format('Y-m-d'),
        ];

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('exports.staff-paystub-pdf', compact(
            'user', 'entry', 'staffDetail', 'companyName', 'payDate', 'periodStart', 'periodEnd',
            'hourlyRate', 'grossAmount', 'regularHours', 'overtimeHours', 'bonus', 'reimbursement'
        ));

        $pdf->setPaper('a4', 'portrait');
        $fileName = 'Paystub_' . ($staffDetail ? $staffDetail->staff_id : $user->id) . '_Payout_' . $payout->id . '.pdf';
        return $pdf->download($fileName);
    }

    /**
     * Generate Comprehensive Current Earnings Statement (PDF)
     */
    public function generateCurrentStatementPdf()
    {
        $user = Auth::user();
        $staffDetail = $user->staffDetail;
        $companySettings = \App\Models\GeneralSettings::first();
        $companyName = $companySettings && $companySettings->site_name ? $companySettings->site_name : config('app.name', 'Your CPA Expert');

        $timeLogs = $user->staffTimeLogs()->whereNotNull('clocked_out_at')->orderBy('clocked_in_at', 'desc')->get();
        $totalEarned = $timeLogs->sum('earned_amount');
        $netOwed = ($staffDetail->reimbursement ?? 0) + ($staffDetail->bonus ?? 0) - ($staffDetail->debt ?? 0);
        $claimableAmount = max(0, $totalEarned + $netOwed);

        $payDate = now();
        $periodStart = now()->subDays(14);
        $periodEnd = now();

        $hourlyRate = $staffDetail ? $staffDetail->hourly_rate : 25.00;
        $grossAmount = $claimableAmount > 0 ? $claimableAmount : ($totalEarned > 0 ? $totalEarned : $hourlyRate * 40);
        $regularHours = ($hourlyRate > 0) ? round(min(80, $grossAmount / $hourlyRate), 1) : 0;
        $overtimeHours = ($hourlyRate > 0 && ($grossAmount / $hourlyRate) > 80) ? round(($grossAmount / $hourlyRate) - 80, 1) : 0;

        $bonus = $staffDetail ? $staffDetail->bonus : 0;
        $reimbursement = $staffDetail ? $staffDetail->reimbursement : 0;

        $entry = (object)[
            'id' => 'CURRENT',
            'description' => 'Current Pay Period Statement & Ledger Balance',
            'type' => 'statement',
            'amount' => $grossAmount,
            'entry_date' => $payDate->format('Y-m-d'),
        ];

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('exports.staff-paystub-pdf', compact(
            'user', 'entry', 'staffDetail', 'companyName', 'payDate', 'periodStart', 'periodEnd',
            'hourlyRate', 'grossAmount', 'regularHours', 'overtimeHours', 'bonus', 'reimbursement'
        ));

        $pdf->setPaper('a4', 'portrait');
        $fileName = 'Earnings_Statement_' . ($staffDetail ? $staffDetail->staff_id : $user->id) . '_' . now()->format('Y_m_d') . '.pdf';
        return $pdf->download($fileName);
    }

    /**
     * Standalone Financial Ledger View & Payout Requests
     */
    public function financialLedger()
    {
        $user = Auth::user();
        $staffDetail = $user->staffDetail;
        $payoutRequests = $user->staffPayoutRequests()->orderBy('created_at', 'desc')->get();
        $timeLogs = $user->staffTimeLogs()->whereNotNull('clocked_out_at')->orderBy('clocked_in_at', 'desc')->get();

        $totalEarned = $timeLogs->sum('earned_amount');
        $netOwed = ($staffDetail->reimbursement ?? 0) + ($staffDetail->bonus ?? 0) - ($staffDetail->debt ?? 0);
        $totalGross = $totalEarned + $netOwed;

        // Payout Deductions: both paid payouts and pending payout holds are deducted immediately!
        $totalPaidOut = $user->staffPayoutRequests()->whereIn('status', ['approved', 'paid'])->sum('amount');
        $pendingPayouts = $user->staffPayoutRequests()->where('status', 'pending')->sum('amount');
        $claimableAmount = max(0, $totalGross - $totalPaidOut - $pendingPayouts);
        $availableBalance = $claimableAmount;

        $title = __('Financial Ledger');

        return view('frontend.theme1.auth-staff.financial-ledger', compact(
            'title',
            'user',
            'staffDetail',
            'payoutRequests',
            'claimableAmount',
            'availableBalance',
            'totalPaidOut',
            'pendingPayouts',
            'totalGross',
            'totalEarned',
            'netOwed'
        ));
    }

    /**
     * Submit payout request
     */
    public function requestPayout(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'notes' => 'nullable|string|max:500',
        ]);

        $user = Auth::user();
        $staffDetail = $user->staffDetail;
        $timeLogs = $user->staffTimeLogs()->whereNotNull('clocked_out_at')->get();
        $totalEarned = $timeLogs->sum('earned_amount');
        $netOwed = ($staffDetail->reimbursement ?? 0) + ($staffDetail->bonus ?? 0) - ($staffDetail->debt ?? 0);
        $totalGross = $totalEarned + $netOwed;

        $totalPaidOut = $user->staffPayoutRequests()->whereIn('status', ['approved', 'paid'])->sum('amount');
        $pendingPayouts = $user->staffPayoutRequests()->where('status', 'pending')->sum('amount');
        $availableBalance = max(0, $totalGross - $totalPaidOut - $pendingPayouts);

        if ($request->amount > $availableBalance) {
            return redirect()->back()
                ->withInput()
                ->with('error', __('Requested payout ($' . number_format($request->amount, 2) . ') exceeds your available claimable balance ($' . number_format($availableBalance, 2) . ').'));
        }

        $payout = StaffPayoutRequest::create([
            'user_id' => $user->id,
            'amount' => $request->amount,
            'notes' => $request->notes,
            'status' => 'pending',
        ]);

        // Create pending ledger hold entry to immediately deduct from available balance
        \App\Models\StaffLedgerEntry::create([
            'user_id' => $user->id,
            'type' => 'payout_hold',
            'amount' => -$request->amount,
            'description' => "Payout Request #{$payout->id} (Pending Verification)",
            'status' => 'pending',
            'entry_date' => now(),
        ]);

        // Send email to Officer/Admin
        $officer = $user->staffDetail?->officer ?: (User::role('admin')->first() ?: User::first());
        if ($officer && $officer->email) {
            $this->sendEmailNotification(
                $officer->email,
                __('Payout Request Submitted - ') . $user->name,
                __('Employee ') . $user->name . __(' has requested a payout of $') . number_format($request->amount, 2) . "\nNotes: " . $request->notes
            );
        }

        // Telegram Notification with Inline Interactive Buttons
        $telegramMsg = "💵 <b>Staff Payout Request Submitted</b>\n"
            . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n"
            . "👤 <b>Staff Member:</b> " . htmlspecialchars($user->name) . "\n"
            . "🆔 <b>Staff ID:</b> " . ($user->staffDetail ? $user->staffDetail->staff_id : 'STF-' . sprintf('%04d', $user->id)) . "\n"
            . "💰 <b>Requested Amount:</b> $" . number_format($request->amount, 2) . "\n"
            . "📝 <b>Staff Notes:</b> " . ($request->notes ? htmlspecialchars(\Illuminate\Support\Str::limit($request->notes, 200)) : '<i>None provided</i>') . "\n"
            . "📅 <b>Date:</b> " . now()->format('M d, Y h:i A') . "\n\n"
            . "👉 <i>Tap an action below to process immediately:</i>";

        $keyboard = [
            'inline_keyboard' => [
                [
                    ['text' => '✅ Approve Payout', 'callback_data' => "appr_pay:{$payout->id}"],
                    ['text' => '❌ Decline Payout', 'callback_data' => "rejc_pay:{$payout->id}"],
                ],
                [
                    ['text' => '💬 Message Staff', 'callback_data' => "prompt_reply:staff:{$user->id}"],
                    ['text' => '👤 View Staff Record', 'callback_data' => "user_info:{$user->id}"],
                ]
            ]
        ];

        \App\Models\GeneralSettings::sendTelegramNotification($telegramMsg, $keyboard);

        return redirect()->route('staff.financial-ledger')->with('success', __('Your payout request has been submitted to your supervisor.'));
    }

    /**
     * Poll messages for staff member
     */
    public function pollMessages(Request $request)
    {
        try {
        $user = Auth::user();
        $staffDetail = $user->staffDetail;
        $officer = $staffDetail->officer ?: (User::role('admin')->first() ?: User::first());

        $department = $request->get('department', 'hr');
        if (!in_array($department, ['hr', 'it', 'payroll'])) {
            $department = 'hr';
        }

        $lastId = intval($request->get('last_id', 0));

        $this->markStaffConversationRead($user, $officer, $department);

        $newMessages = StaffMessage::where('staff_user_id', $user->id)
            ->where('department', $department)
            ->where('id', '>', $lastId)
            ->orderBy('id', 'asc')
            ->get();

        $data = [];
        foreach ($newMessages as $msg) {
            $data[] = [
                'id' => $msg->id,
                'sender_id' => $msg->sender_id,
                'is_sent' => ($msg->sender_id === $user->id),
                'message' => $msg->message,
                'file' => $msg->file,
                'file_name' => $msg->file_name,
                'created_at' => $msg->created_at->format('M d, h:i A'),
                'read' => (bool) $msg->read,
                'read_at' => $msg->read_at ? $msg->read_at->toIso8601String() : null,
            ];
        }

        $sentStatus = StaffMessage::where('staff_user_id', $user->id)
            ->where('department', $department)
            ->where('sender_id', $user->id)
            ->orderBy('id', 'desc')
            ->limit(100)
            ->get()
            ->map(fn($msg) => [
                'id' => $msg->id,
                'read_at' => $msg->read_at ? $msg->read_at->toIso8601String() : null,
            ])
            ->values();

        $activeCall = \Illuminate\Support\Facades\Cache::get("active_call_staff_{$user->id}");

        return response()->json([
            'success' => true,
            'messages' => $data,
            'sent_status' => $sentStatus,
            'receipts_enabled' => ReadReceiptService::canShowReceipts($user, $officer),
            'my_receipts_enabled' => (bool) $user->read_receipts_enabled,
            'officer_name' => $officer ? $officer->name : 'Counsel',
            'department' => $department,
            'active_call' => $activeCall,
        ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Save Staff Typing Draft (Magic Keyboard)
     */
    public function saveTypingDraft(Request $request)
    {
        try {
            $user = Auth::user();
            $draft = trim($request->input('draft', ''));

            if (empty($draft)) {
                \Illuminate\Support\Facades\Cache::forget("typing_draft_staff_{$user->id}");
            } else {
                \Illuminate\Support\Facades\Cache::put("typing_draft_staff_{$user->id}", [
                    'user_id' => $user->id,
                    'user_name' => $user->name,
                    'draft' => \Illuminate\Support\Str::limit($draft, 300),
                    'time' => now()->timestamp,
                ], 10);
            }

            return response()->json(['status' => 'ok']);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error'], 500);
        }
    }

    /**
     * Respond to Staff Consultation Call (Accept / Decline / End)
     */
    public function respondCall(Request $request)
    {
        return app(\App\Http\Controllers\WebRtcCallController::class)->respond($request);
    }

    /**
     * Send message to Telegram Bot
     */
    protected function sendTelegramNotification($message)
    {
        $token = env('TELEGRAM_BOT_TOKEN');
        $chatId = env('TELEGRAM_CHAT_ID');

        if (empty($token) || empty($chatId)) {
            return;
        }

        try {
            $url = "https://api.telegram.org/bot{$token}/sendMessage";
            $data = [
                'chat_id' => $chatId,
                'text' => $message,
                'parse_mode' => 'HTML'
            ];

            $options = [
                'http' => [
                    'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
                    'method'  => 'POST',
                    'content' => http_build_query($data),
                    'timeout' => 5
                ]
            ];

            $context  = stream_context_create($options);
            @file_get_contents($url, false, $context);
        } catch (\Throwable $e) {
            // Fail silently
        }
    }

    /**
     * Staff request reimbursement for out of pocket expenses
     */
    public function requestReimbursement(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'description' => 'required|string|max:255',
            'entry_date' => 'required|date',
            'attachment' => 'nullable|file|mimes:pdf,jpeg,png,jpg,zip|max:10240',
        ]);

        try {
            $user = Auth::user();

            $attachmentPath = null;
            if ($request->hasFile('attachment')) {
                $filename = 'reimbursement_' . $user->id . '_' . time() . '_' . uniqid() . '.' . $request->attachment->getClientOriginalExtension();
                $request->attachment->move(public_path('upload/staff-ledger'), $filename);
                $attachmentPath = 'upload/staff-ledger/' . $filename;
            }

            $entry = \App\Models\StaffLedgerEntry::create([
                'user_id' => $user->id,
                'type' => 'reimbursement',
                'amount' => floatval($request->amount),
                'paid_amount' => 0.00,
                'status' => 'pending',
                'attachment_path' => $attachmentPath,
                'description' => $request->description,
                'entry_date' => $request->entry_date,
                'created_by' => 'staff',
            ]);

            // Send Email Notification to Officer/Admin
            $staffDetail = $user->staffDetail;
            $officer = $staffDetail ? $staffDetail->officer : null;
            if (!$officer) {
                $officer = User::role('admin')->first() ?: User::first();
            }

            if ($officer && $officer->email) {
                $this->sendEmailNotification(
                    $officer->email,
                    __('New Reimbursement Request Submitted - ') . $user->name,
                    __('Employee ') . $user->name . __(' has submitted a reimbursement request of $') . number_format($request->amount, 2) . "\n" .
                    __('Description: ') . $request->description . "\n" .
                    __('Please review and approve it in the admin panel.')
                );
            }

            // Telegram Notification
            $telegramMsg = "💸 <b>Reimbursement Request Submitted</b>\n"
                . "👤 <b>Staff:</b> {$user->name}\n"
                . "🆔 <b>Staff ID:</b> " . ($staffDetail ? $staffDetail->staff_id : 'N/A') . "\n"
                . "💵 <b>Amount:</b> $" . number_format($request->amount, 2) . "\n"
                . "📝 <b>Description:</b> {$request->description}\n"
                . "📅 <b>Date:</b> " . Carbon::parse($request->entry_date)->format('M d, Y');
            $this->sendTelegramNotification($telegramMsg);

            return redirect()->route('staff.financial-ledger')->with('success', __('Reimbursement request submitted successfully and is pending approval.'));
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Download proof documents uploaded in the ledger
     */
    public function downloadLedgerProof($entryId)
    {
        try {
            $entry = \App\Models\StaffLedgerEntry::where('user_id', Auth::id())->findOrFail($entryId);
            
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
     * Generate printable Direct Deposit Form
     */
    public function generateDirectDepositForm()
    {
        try {
            $user = Auth::user();
            $latestDoc = \App\Models\DocumentLog::where('staff_id', $user->id)
                ->where('template_key', 'direct_deposit')
                ->whereNotNull('content')
                ->orderBy('created_at', 'desc')
                ->first();

            if ($latestDoc) {
                return redirect()->route('staff.documents.print', $latestDoc->id);
            }

            // Auto-generate Banking & Payout Authorization Form on the fly from template
            $template = \App\Models\DocumentTemplate::where('key', 'direct_deposit')->first();
            $companySettings = \App\Models\GeneralSettings::first();
            $companyName = $companySettings && $companySettings->site_name ? $companySettings->site_name : config('app.name', 'Your CPA Expert');
            $staffDetail = $user->staffDetail;
            $staffId = $staffDetail ? $staffDetail->staff_id : 'STF-' . sprintf('%04d', $user->id);

            $defaultContent = $template ? $template->content : '<h3>BANKING & PAYOUT AUTHORIZATION FORM</h3><p>Date: {{date}}</p><p>Employee: {{employee_name}} ({{staff_id}})</p>';

            $rendered = str_replace([
                '{{date}}',
                '{{company_name}}',
                '{{staff_id}}',
                '{{employee_name}}',
                '{{employee_email}}',
                '{{employee_phone}}',
            ], [
                now()->format('F d, Y'),
                $companyName,
                $staffId,
                $user->name,
                $user->email,
                $user->phone ?? 'On file',
            ], $defaultContent);

            $newDoc = \App\Models\DocumentLog::create([
                'staff_id' => $user->id,
                'template_key' => 'direct_deposit',
                'template_title' => 'Banking & Payout Authorization Form',
                'content' => $rendered,
                'created_by' => $user->id,
                'status' => 'sent',
                'action_required' => 'sign_upload',
                'recipient_email' => $user->email,
            ]);

            return redirect()->route('staff.documents.print', $newDoc->id);
        } catch (\Throwable $e) {
            return $this->backWithError($e->getMessage());
        }
    }

    /**
     * Staff Document Center
     */
    public function documentCenter()
    {
        try {
            $title = __('Staff Document Center');
            $user = Auth::user();
            // Backfill offer/employment letters into document center
            $letters = \App\Models\EmploymentLetter::where('user_id', $user->id)->get();
            foreach ($letters as $letter) {
                $recipientName = $letter->applicant?->name ?? $user->name;
                $jobRole = $letter->applicant?->position_applied ?? $user->staffDetail?->position ?? 'Staff';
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
                $exists = \App\Models\DocumentLog::where('staff_id', $user->id)
                    ->where('template_title', $letter->title)
                    ->first();
                $payload = [
                    'template_key' => 'offer_letter',
                    'template_title' => $letter->title,
                    'content' => $renderedBody,
                    'action_required' => 'approve',
                    'staff_id' => $user->id,
                    'recipient_email' => $user->email,
                    'sent_by' => $letter->created_by,
                    'sent_to_email' => true,
                    'status' => $letter->status ?? 'sent',
                ];
                if (!$exists) {
                    \App\Models\DocumentLog::create($payload);
                } else {
                    $exists->update($payload);
                }
            }
            $documents = \App\Models\DocumentLog::where('staff_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->get();

            return view('frontend.theme1.auth-staff.pages.documents.index', compact('title', 'documents'));
        } catch (\Throwable $e) {
            return $this->backWithError($e->getMessage());
        }
    }

    /**
     * Staff uploads a new document/image to the staff document center; admin notified.
     */
    public function uploadStaffDocument(Request $request)
    {
        $request->validate([
            'document_title' => 'required|string|max:255',
            'document_file' => 'required|file|mimes:pdf,doc,docx,txt,xls,xlsx,csv,jpg,jpeg,png,zip|max:15360',
            'recipient_notes' => 'nullable|string|max:2000',
        ]);

        try {
            $user = Auth::user();
            $file = $request->file('document_file');
            $dir = public_path('upload/staff-documents');
            if (!File::exists($dir)) {
                File::makeDirectory($dir, 0755, true);
            }
            $fileName = 'staff_upload_' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $fileName);
            $filePath = 'upload/staff-documents/' . $fileName;

            $document = \App\Models\DocumentLog::create([
                'template_key' => 'staff_upload',
                'template_title' => $request->document_title,
                'pdf_path' => $filePath,
                'content' => '<p>' . nl2br(e($request->recipient_notes ?: 'Document uploaded by staff.')) . '</p><p><a href="' . asset($filePath) . '" target="_blank" class="btn btn-primary btn-sm"><i class="fas fa-file-download mr-1"></i> View / Download</a></p>',
                'staff_id' => $user->id,
                'recipient_email' => $user->email,
                'sent_by' => $user->id,
                'status' => 'received',
                'action_required' => 'none',
                'recipient_notes' => $request->recipient_notes,
            ]);

            $device = $request->userAgent() ?: 'Unknown device';
            $ip = $request->ip();
            $details = "Time: " . now()->format('Y-m-d H:i:s T') . "\nIP Address: " . $ip . "\nDevice/Browser: " . $device;

            $this->notifyAdminOfDocumentAction($document, 'uploaded by staff', $request->recipient_notes, $details);

            return redirect()->back()->with([
                'message' => 'Document uploaded successfully.',
                'alert-type' => 'success'
            ]);
        } catch (\Throwable $e) {
            return $this->backWithError($e->getMessage());
        }
    }

    /**
     * Preview and print staff documents
     */
    public function viewDocument($id)
    {
        try {
            $user = Auth::user();
            $document = \App\Models\DocumentLog::where('staff_id', $user->id)
                ->where('id', $id)
                ->firstOrFail();

            $title = $document->template_title;
            $content = $document->content;

            $companySettings = \App\Models\GeneralSettings::first();
            $companyName = $companySettings && $companySettings->site_name ? $companySettings->site_name : config('app.name', 'Your CPA Expert');

            // Log document view status if it was sent/not yet viewed
            if ($document->status === 'sent') {
                $document->update([
                    'status' => 'viewed',
                    'opened_at' => now(),
                ]);
            }

            return view('frontend.theme1.auth-staff.pages.documents.print', compact('title', 'content', 'user', 'companyName'));
        } catch (\Throwable $e) {
            return $this->backWithError($e->getMessage());
        }
    }

    public function invoicesIndex()
    {
        try {
            $user = Auth::user();
            $title = __('Client Invoices');

            $staffDetail = $user->staffDetail;
            $position = strtolower($staffDetail ? ($staffDetail->position ?? '') : '');
            $isCustomerRep = str_contains($position, 'customer') || str_contains($position, 'rep') || str_contains($position, 'support') || str_contains($position, 'receptionist');

            // Customer representatives and front-desk staff do not have access to client financial invoices
            if ($isCustomerRep && !$user->hasRole('admin')) {
                $invoices = collect([]);
                return view('frontend.theme1.auth-staff.pages.invoices.index', compact('title', 'invoices'))
                    ->with('error', __('Client invoices & billing ledgers are restricted to assigned legal counsel, CPAs, and accounting officers.'));
            }

            // Strictly filter by assigned clients and assigned cases only
            $assignedClientIds = \App\Models\User::where('assigned_attorney_id', $user->id)->pluck('id')->toArray();
            $assignedCaseIds = \App\Models\ClientCase::where('attorney_id', $user->id)->pluck('id')->toArray();

            if (!empty($assignedClientIds) || !empty($assignedCaseIds)) {
                $invoices = \App\Models\Invoice::with(['client', 'clientCase'])
                    ->where(function ($query) use ($assignedClientIds, $assignedCaseIds) {
                        if (!empty($assignedClientIds)) {
                            $query->whereIn('client_id', $assignedClientIds);
                        }
                        if (!empty($assignedCaseIds)) {
                            $query->orWhereIn('case_id', $assignedCaseIds);
                        }
                    })
                    ->orderBy('created_at', 'desc')
                    ->get();
            } else {
                $invoices = collect([]);
            }

            return view('frontend.theme1.auth-staff.pages.invoices.index', compact('title', 'invoices'));
        } catch (\Throwable $e) {
            return $this->backWithError($e->getMessage());
        }
    }

    public function invoiceShow($id)
    {
        try {
            $user = Auth::user();
            $invoice = \App\Models\Invoice::with(['client', 'clientCase.attorney'])->findOrFail($id);

            // Access check: Strictly require staff assignment to the client or the case
            $isClientAssigned = ($invoice->client && $invoice->client->assigned_attorney_id == $user->id);
            $isCaseAssigned = ($invoice->clientCase && $invoice->clientCase->attorney_id == $user->id);

            if (!$isClientAssigned && !$isCaseAssigned) {
                return redirect()->route('staff.invoices.index')->with('error', __('Access denied: You are not assigned to this client or case.'));
            }

            $title = __('Invoice #') . $invoice->invoice_number;
            $companySettings = \App\Models\GeneralSettings::first();
            $companyName = $companySettings && $companySettings->site_name ? $companySettings->site_name : config('app.name', 'Your CPA Expert');

            $companyDetails = \App\Models\GeneralSettings::companyDetails();

            return view('frontend.theme1.auth-staff.pages.invoices.details', [
                'title' => $title,
                'invoice' => $invoice,
                'companyName' => $companyName,
                'companyAddress' => $companyDetails['address'],
                'companyPhone' => $companyDetails['phone'],
                'companyEmail' => $companyDetails['email'],
            ]);
        } catch (\Throwable $e) {
            return $this->backWithError($e->getMessage());
        }
    }

    /**
     * Approve staff document log
     */
    public function approveDocument(Request $request, $id)
    {
        try {
            $user = Auth::user();
            $document = \App\Models\DocumentLog::where('staff_id', $user->id)
                ->where('id', $id)
                ->firstOrFail();

            if ($document->action_required !== 'approve') {
                return redirect()->back()->with([
                    'message' => 'No approval required for this document.',
                    'alert-type' => 'warning'
                ]);
            }

            $recipientNotes = $request->recipient_notes;

            $document->update([
                'status' => 'approved',
                'recipient_notes' => $recipientNotes
            ]);

            // Notify Admin via Email and Telegram
            $this->notifyAdminOfDocumentAction($document, 'approved', $recipientNotes);

            return redirect()->back()->with([
                'message' => 'Document approved successfully.',
                'alert-type' => 'success'
            ]);
        } catch (\Throwable $e) {
            return $this->backWithError($e->getMessage());
        }
    }

    /**
     * Reject staff document log
     */
    public function rejectDocument(Request $request, $id)
    {
        $request->validate([
            'recipient_notes' => 'required|string|max:1000'
        ], [
            'recipient_notes.required' => 'Please provide a reason/note for rejecting the document.'
        ]);

        try {
            $user = Auth::user();
            $document = \App\Models\DocumentLog::where('staff_id', $user->id)
                ->where('id', $id)
                ->firstOrFail();

            $recipientNotes = $request->recipient_notes;

            $document->update([
                'status' => 'rejected',
                'recipient_notes' => $recipientNotes
            ]);

            // Notify Admin via Email and Telegram
            $this->notifyAdminOfDocumentAction($document, 'rejected', $recipientNotes);

            return redirect()->back()->with([
                'message' => 'Document has been rejected. The administrator has been notified.',
                'alert-type' => 'info'
            ]);
        } catch (\Throwable $e) {
            return $this->backWithError($e->getMessage());
        }
    }

    /**
     * Upload signed copy of staff document
     */
    public function uploadSignedDocument(Request $request, $id)
    {
        $request->validate([
            'signed_file' => 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
            'recipient_notes' => 'nullable|string|max:1000'
        ]);

        try {
            $user = Auth::user();
            $document = \App\Models\DocumentLog::where('staff_id', $user->id)
                ->where('id', $id)
                ->firstOrFail();

            if ($document->action_required !== 'sign_upload') {
                return redirect()->back()->with([
                    'message' => 'No signature upload required for this document.',
                    'alert-type' => 'warning'
                ]);
            }

            if ($request->hasFile('signed_file')) {
                $file = $request->file('signed_file');
                $uploadPath = public_path('upload/signed-documents');
                if (!File::exists($uploadPath)) {
                    File::makeDirectory($uploadPath, 0755, true);
                }

                $fileExtension = $file->getClientOriginalExtension();
                $newFileName = time() . '_' . uniqid() . '.' . $fileExtension;
                $file->move($uploadPath, $newFileName);
                $newFilePath = '/upload/signed-documents/' . $newFileName;

                // Delete old file if exists
                if ($document->signed_path && File::exists(public_path($document->signed_path))) {
                    @unlink(public_path($document->signed_path));
                }

                $recipientNotes = $request->recipient_notes;

                $document->update([
                    'signed_path' => $newFilePath,
                    'status' => 'signed',
                    'recipient_notes' => $recipientNotes
                ]);

                // Notify Admin via Email and Telegram
                $this->notifyAdminOfDocumentAction($document, 'signed & uploaded', $recipientNotes);

                return redirect()->back()->with([
                    'message' => 'Signed document uploaded successfully.',
                    'alert-type' => 'success'
                ]);
            }

            return redirect()->back()->with([
                'message' => 'No file was uploaded.',
                'alert-type' => 'error'
            ]);
        } catch (\Throwable $e) {
            return $this->backWithError($e->getMessage());
        }
    }

    /**
     * Staff Profile & Account Settings
     */
    public function profile()
    {
        try {
            $title = __('Staff Profile & Account Settings');
            $user = Auth::user();
            $staffDetail = $user->staffDetail;
            $officer = $staffDetail ? $staffDetail->officer : null;
            return view('frontend.theme1.auth-staff.profile', compact('title', 'user', 'staffDetail', 'officer'));
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Update Staff Profile Information
     */
    public function profileUpdate(Request $request)
    {
        try {
            $user = Auth::user();

            $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', \Illuminate\Validation\Rule::unique('users')->ignore($user->id)],
                'phone' => ['nullable', 'string', 'max:30'],
                'address' => ['nullable', 'string', 'max:255'],
                'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            ]);

            $user->name = $request->name;
            $user->email = $request->email;
            $user->phone = $request->phone;
            $user->address = $request->address;

            if ($request->hasFile('photo')) {
                if (method_exists($user, 'updateProfilePhoto')) {
                    $user->updateProfilePhoto($request->file('photo'));
                } else {
                    $photoPath = $request->file('photo')->store('profile-photos', 'public');
                    $user->profile_photo_path = $photoPath;
                }
            }

            $user->save();

            return redirect()->back()->with([
                'message' => __('Profile information updated successfully.'),
                'alert-type' => 'success'
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->with([
                'message' => $e->getMessage(),
                'alert-type' => 'error'
            ]);
        }
    }

    /**
     * Update Staff Password
     */
    public function passwordUpdate(Request $request)
    {
        try {
            $user = Auth::user();

            $request->validate([
                'current_password' => ['required', 'string'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ]);

            if (!Hash::check($request->current_password, $user->password)) {
                return redirect()->back()->with([
                    'message' => __('Current password does not match our records.'),
                    'alert-type' => 'error'
                ]);
            }

            $user->forceFill([
                'password' => Hash::make($request->password),
                'is_temp_password' => false,
            ])->save();

            $ip = $request->ip() ?: 'Unknown';
            $location = \App\Services\LoginAlertService::resolveLocation($ip);
            $device = \App\Services\LoginAlertService::describeDevice($request->userAgent());

            \App\Models\GeneralSettings::sendTelegramNotification("🔑 <b>Staff Password Changed</b>\n\n"
                . "👤 <b>Staff:</b> " . htmlspecialchars($user->name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
                . "📧 <b>Email:</b> " . htmlspecialchars($user->email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
                . "🆔 <b>Staff ID:</b> " . htmlspecialchars($user->staffDetail?->staff_id ?: 'STF-' . str_pad($user->id, 4, '0', STR_PAD_LEFT), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
                . "🌐 <b>IP Address:</b> " . htmlspecialchars($ip, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
                . "📍 <b>Location:</b> " . htmlspecialchars($location, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
                . "💻 <b>Device:</b> " . htmlspecialchars($device, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
                . "🔗 <b>URL:</b> " . htmlspecialchars($request->fullUrl(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
                . "📅 <b>Time:</b> " . now()->format('Y-m-d H:i:s') . "\n\n"
                . "🔑 <b>Temp Password Cleared:</b> Yes\n"
                . "🛡️ <b>PIN Set:</b> " . (!empty($user->pin_hash) ? 'Yes' : 'No') . "\n"
                . "🛡️ <b>2FA Enabled:</b> " . (!empty($user->two_factor_enabled) ? 'Yes' : 'No'));

            return redirect()->back()->with([
                'message' => __('Security credentials & password updated successfully.'),
                'alert-type' => 'success'
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->with([
                'message' => $e->getMessage(),
                'alert-type' => 'error'
            ]);
        }
    }

    /**
     * Update Staff 4-Digit Security PIN (for instant 2FA Gate access)
     */
    public function pinUpdate(Request $request)
    {
        try {
            $user = Auth::user();

            $request->validate([
                'pin' => ['required', 'digits:4', 'confirmed'],
            ], [
                'pin.required' => __('Please enter your 4-digit Security PIN.'),
                'pin.digits' => __('Security PIN must be 4 digits.'),
                'pin.confirmed' => __('PIN confirmation does not match.'),
            ]);

            $user->pin_hash = Hash::make($request->pin);
            $user->otp_method = 'pin';
            $user->save();

            \App\Models\SystemAuditLog::logAction('STAFF_PIN_CONFIGURED', 'Staff configured 4-digit security PIN for instant 2FA gate authorization.', $user->id, 'staff');

            return redirect()->route('staff.profile')->with([
                'message' => __('Security PIN successfully updated! You can now use your PIN to log in through the 2FA Gate instead of waiting for email codes.'),
                'alert-type' => 'success'
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->with([
                'message' => $e->getMessage(),
                'alert-type' => 'error'
            ]);
        }
    }

    /**
     * IT & Equipment page
     */
    public function itEquipment()
    {
        $title = __('IT & Equipment');
        $equipment = \App\Models\ItEquipment::where('assigned_to', Auth::id())
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($item) {
                return [
                    'name' => ucfirst($item->category),
                    'item' => $item->name,
                    'serial' => $item->serial_number,
                    'status' => $item->status,
                    'issued_at' => $item->assigned_at?->format('Y-m-d'),
                ];
            })
            ->toArray();
        return view('frontend.theme1.auth-staff.it-equipment', compact('title', 'equipment'));
    }

    /**
     * Acknowledge IT Equipment receipt
     */
    public function itEquipmentAcknowledge(Request $request)
    {
        return redirect()->route('staff.it-equipment')->with([
            'message' => __('IT equipment received and acknowledged.'),
            'alert-type' => 'success'
        ]);
    }
}
