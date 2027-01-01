<?php

namespace App\Http\Controllers\AdminControllers;

use App\Http\Controllers\Controller;
use App\Models\Applicant;
use App\Models\ReadReceiptSetting;
use App\Models\StaffMessage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminRecruitmentMessageHubController extends Controller
{
    public function index()
    {
        $staff = User::role('staff')->orderBy('name')->get();
        $applicants = Applicant::orderBy('name')->get();

        $threads = StaffMessage::with(['staff', 'officer', 'sender'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->unique(function ($m) {
                return $m->staff_user_id . '|' . ($m->department ?: 'hr');
            })
            ->values()
            ->map(function ($t) {
                $t->department = $t->department ?: 'hr';
                $t->subject = $t->subject ?: (($t->staff?->name ?? 'User') . ' — ' . strtoupper($t->department));
                $t->preview = \Illuminate\Support\Str::limit($t->message ?: 'Sent an attachment', 80);
                return $t;
            });

        $unreadCounts = [
            'hr' => StaffMessage::where('sender_id', '!=', Auth::id())->where('read', false)->where(function ($q) {
                $q->where('department', 'hr')->orWhereNull('department');
            })->count(),
            'it' => StaffMessage::where('sender_id', '!=', Auth::id())->where('read', false)->where('department', 'it')->count(),
            'payroll' => StaffMessage::where('sender_id', '!=', Auth::id())->where('read', false)->where('department', 'payroll')->count(),
        ];

        $myReceiptsEnabled = (bool) (Auth::user()?->read_receipts_enabled ?? true);

        return view('backend.pages.recruitment.message-hub.index', compact(
            'staff',
            'applicants',
            'threads',
            'unreadCounts',
            'myReceiptsEnabled'
        ));
    }

    public function send(Request $request)
    {
        $request->validate([
            'recipient_id' => 'required|exists:users,id',
            'department' => 'required|in:hr,it,payroll',
            'message' => 'required|string',
            'thread_id' => 'nullable|exists:staff_messages,id',
            'subject' => 'nullable|string|max:255',
        ]);

        $subject = $request->input('subject');
        if (empty($subject) && $request->filled('thread_id')) {
            $parent = StaffMessage::find($request->thread_id);
            $subject = $parent?->subject;
        }
        if (empty($subject)) {
            $subject = 'New ' . strtoupper($request->department) . ' Recruitment Thread';
        }

        $payload = [
            'staff_user_id' => $request->recipient_id,
            'officer_user_id' => Auth::id(),
            'sender_id' => Auth::id(),
            'message' => $request->message,
            'read' => false,
        ];

        if (\Illuminate\Support\Facades\Schema::hasColumn('staff_messages', 'department')) {
            $payload['department'] = $request->department;
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('staff_messages', 'subject')) {
            $payload['subject'] = $subject;
        }

        StaffMessage::create($payload);

        return redirect()->back()->with('success', 'Recruitment message sent.');
    }

    public function threadMessages($threadId)
    {
        $anchor = StaffMessage::findOrFail($threadId);
        $dept = $anchor->department ?: 'hr';

        $messages = StaffMessage::with('sender')
            ->where('staff_user_id', $anchor->staff_user_id)
            ->where('department', $dept)
            ->orderBy('created_at', 'asc')
            ->get();

        // Mark incoming unread messages as read
        StaffMessage::where('staff_user_id', $anchor->staff_user_id)
            ->where('department', $dept)
            ->where('sender_id', '!=', Auth::id())
            ->where('read', false)
            ->update(['read' => true, 'read_at' => now()]);

        $contactSetting = ReadReceiptSetting::where('sender_id', Auth::id())
            ->where('recipient_id', $anchor->staff_user_id)
            ->first();

        $myReceiptsEnabled = (bool) (Auth::user()?->read_receipts_enabled ?? true);
        $receiptsEnabled = $contactSetting ? (bool) $contactSetting->enabled : true;

        return response()->json([
            'success' => true,
            'department' => $dept,
            'recipient_id' => $anchor->staff_user_id,
            'my_receipts_enabled' => $myReceiptsEnabled,
            'receipts_enabled' => $receiptsEnabled,
            'messages' => $messages->map(function ($m) use ($myReceiptsEnabled, $receiptsEnabled) {
                $showRead = $myReceiptsEnabled && $receiptsEnabled;
                return [
                    'id' => $m->id,
                    'message' => $m->message,
                    'sender_id' => $m->sender_id,
                    'sender_name' => $m->sender?->name ?? 'Unknown',
                    'created_at' => $m->created_at->format('M d, h:i A'),
                    'is_sent' => $m->sender_id === Auth::id(),
                    'read_at' => $showRead ? $m->read_at?->format('M d, h:i A') : null,
                    'file' => $m->file ? asset($m->file) : null,
                    'file_name' => $m->file_name,
                ];
            }),
        ]);
    }

    public function markRead($threadId)
    {
        $anchor = StaffMessage::findOrFail($threadId);
        $dept = $anchor->department ?: 'hr';

        StaffMessage::where('staff_user_id', $anchor->staff_user_id)
            ->where('department', $dept)
            ->where('sender_id', '!=', Auth::id())
            ->where('read', false)
            ->update(['read' => true, 'read_at' => now()]);

        return response()->json(['success' => true]);
    }
}
