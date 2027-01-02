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
        return redirect()->route('admin.recruitment.message-hub.index');
    }

    public function send(Request $request)
    {
        $request->validate([
            'recipient_id' => 'required|exists:users,id',
            'department' => 'required|in:hr,it,payroll',
            'message' => 'nullable|string',
            'file' => 'nullable|file|max:10240',
            'thread_id' => 'nullable|exists:staff_messages,id',
        ]);

        if (!$request->filled('message') && !$request->hasFile('file')) {
            return redirect()->back()->with('error', 'Please enter a message or attach a file.');
        }

        $filePath = null;
        $fileName = null;
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $fileName = $file->getClientOriginalName();
            $stored = $file->store('staff-messages', 'public');
            $filePath = 'storage/' . $stored;
        }

        StaffMessage::create([
            'staff_user_id' => $request->recipient_id,
            'officer_user_id' => auth()->id(),
            'sender_id' => auth()->id(),
            'message' => $request->input('message'),
            'subject' => $request->input('subject', 'New ' . ucfirst($request->department) . ' Message'),
            'department' => $request->department,
            'file' => $filePath,
            'file_name' => $fileName,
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
