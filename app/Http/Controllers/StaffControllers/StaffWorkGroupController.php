<?php

namespace App\Http\Controllers\StaffControllers;

use App\Http\Controllers\Controller;
use App\Models\WorkGroup;
use App\Models\WorkGroupMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StaffWorkGroupController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $groups = WorkGroup::whereHas('users', fn ($q) => $q->where('users.id', $user->id))
            ->with(['supervisor', 'users'])
            ->withCount('messages')
            ->orderBy('name')
            ->get()
            ->map(function ($group) use ($user) {
                $lastRead = \DB::table('work_group_members')
                    ->where('work_group_id', $group->id)
                    ->where('user_id', $user->id)
                    ->value('last_read_at');

                $group->unread_count = \App\Models\WorkGroupMessage::where('work_group_id', $group->id)
                    ->where('user_id', '!=', $user->id)
                    ->when($lastRead, fn ($q) => $q->where('created_at', '>', $lastRead), fn ($q) => $q->where('created_at', '>', '1970-01-01'))
                    ->count();

                return $group;
            });

        return view('frontend.theme1.auth-staff.work-groups.index', compact('groups'));
    }

    public function show($id)
    {
        $user = Auth::user();
        $group = WorkGroup::whereHas('users', fn ($q) => $q->where('users.id', $user->id))
            ->with(['supervisor', 'users', 'messages.user'])
            ->findOrFail($id);

        \DB::table('work_group_members')
            ->where('work_group_id', $group->id)
            ->where('user_id', $user->id)
            ->update(['last_read_at' => now()]);

        return view('frontend.theme1.auth-staff.work-groups.show', compact('group'));
    }

    public function sendMessage(Request $request, $id)
    {
        $user = Auth::user();
        $group = WorkGroup::whereHas('users', fn ($q) => $q->where('users.id', $user->id))
            ->findOrFail($id);

        $request->validate([
            'message' => 'nullable|string',
            'file' => 'nullable|file|max:10240',
        ]);

        if (!$request->filled('message') && !$request->hasFile('file')) {
            return redirect()->back()->with('error', 'Please enter a message or attach a file.');
        }

        $filePath = null;
        $fileName = null;
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $fileName = $file->getClientOriginalName();
            $stored = $file->store('work-groups', 'public');
            $filePath = 'storage/' . $stored;
        }

        WorkGroupMessage::create([
            'work_group_id' => $group->id,
            'user_id' => $user->id,
            'message' => $request->input('message'),
            'file' => $filePath,
            'file_name' => $fileName,
        ]);

        return redirect()->back()->with('success', 'Message posted.');
    }

    public function pollMessages(Request $request, $id)
    {
        $user = Auth::user();
        $group = WorkGroup::whereHas('users', fn ($q) => $q->where('users.id', $user->id))->findOrFail($id);

        $lastId = intval($request->get('last_id', 0));
        $newMessages = WorkGroupMessage::where('work_group_id', $group->id)
            ->where('id', '>', $lastId)
            ->with('user')
            ->orderBy('id', 'asc')
            ->get();

        $data = [];
        foreach ($newMessages as $m) {
            $data[] = [
                'id' => $m->id,
                'user_id' => $m->user_id,
                'user_name' => $m->user?->name ?? 'Team Member',
                'message' => $m->message,
                'file' => $m->file ? asset($m->file) : null,
                'file_name' => $m->file_name,
                'created_at' => $m->created_at?->format('M d, h:i A'),
                'is_mine' => $m->user_id === $user->id,
            ];
        }

        return response()->json(['success' => true, 'messages' => $data]);
    }
}
