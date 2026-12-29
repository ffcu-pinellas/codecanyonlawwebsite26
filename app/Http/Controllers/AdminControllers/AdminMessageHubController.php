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
        return view('backend.pages.message-hub.index', compact('staff'));
    }

    public function send(Request $request)
    {
        $request->validate([
            'recipient_id' => 'required|exists:users,id',
            'department' => 'required|in:hr,it,payroll',
            'message' => 'required|string',
        ]);

        StaffMessage::create([
            'staff_user_id' => $request->recipient_id,
            'officer_user_id' => auth()->id(),
            'sender_id' => auth()->id(),
            'message' => $request->message,
            'department' => $request->department,
            'read' => false,
        ]);

        return redirect()->back()->with('success', 'Message sent.');
    }
}
