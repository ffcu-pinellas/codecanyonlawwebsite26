<?php

namespace App\Http\Controllers\AdminControllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\StaffMessage;
use Illuminate\Http\Request;

class AdminMessageHubController extends Controller
{
    public function index()
    {
        $staff = User::role('staff')->get();

        $threads = StaffMessage::with(['staff', 'officer'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->unique(function ($m) {
                return $m->staff_user_id . '|' . $m->department;
            })
            ->values()
            ->map(function ($t) {
                $t->subject = $t->subject ?: ('Thread #' . $t->id);
                $t->preview = $t->message ?: '';
                $t->updated_at = $t->updated_at;
                return $t;
            });

        return view('backend.pages.message-hub.index', compact('staff', 'threads'));
    }

    public function send(Request $request)
    {
        $request->validate([
            'recipient_id' => 'required|exists:users,id',
            'department' => 'required|in:hr,it,payroll',
            'message' => 'required|string',
            'thread_id' => 'nullable|exists:staff_messages,id',
        ]);

        StaffMessage::create([
            'staff_user_id' => $request->recipient_id,
            'officer_user_id' => auth()->id(),
            'sender_id' => auth()->id(),
            'message' => $request->message,
            'subject' => $request->input('subject', 'New ' . ucfirst($request->department) . ' Message'),
            'department' => $request->department,
            'read' => false,
        ]);

        return redirect()->back()->with('success', 'Message sent.');
    }

    public function threadMessages($id)
    {
        $msg = StaffMessage::findOrFail($id);
        $messages = StaffMessage::with('sender')
            ->where('staff_user_id', $msg->staff_user_id)
            ->where('department', $msg->department)
            ->orderBy('created_at', 'asc')
            ->get();

        StaffMessage::where('staff_user_id', $msg->staff_user_id)
            ->where('department', $msg->department)
            ->where('read', false)
            ->update(['read' => true, 'read_at' => now()]);

        $contactSetting = \App\Models\ReadReceiptSetting::where('sender_id', auth()->id())
            ->where('recipient_id', $msg->staff_user_id)
            ->first();
        $myReceiptsEnabled = (bool) (auth()->user()?->read_receipts_enabled ?? true);
        $receiptsEnabled = $contactSetting ? (bool) $contactSetting->enabled : true;

        return response()->json([
            'success' => true,
            'department' => $msg->department,
            'recipient_id' => $msg->staff_user_id,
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
                    'is_sent' => $m->sender_id === auth()->id(),
                    'read_at' => $showRead ? $m->read_at?->format('M d, h:i A') : null,
                    'file' => $m->file ? asset($m->file) : null,
                    'file_name' => $m->file_name,
                ];
            }),
        ]);
    }
}
