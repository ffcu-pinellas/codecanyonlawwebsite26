<?php

namespace App\Http\Controllers\AdminControllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WorkGroup;
use App\Models\WorkGroupMember;
use App\Models\WorkGroupMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminWorkGroupController extends Controller
{
    public function index()
    {
        $groups = WorkGroup::with(['supervisor', 'users'])->withCount('messages')->orderBy('name')->get();
        $supervisors = User::role('admin')->orderBy('name')->get();
        $staff = User::role('staff')->orderBy('name')->get();

        return view('backend.pages.work-groups.index', compact('groups', 'supervisors', 'staff'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'supervisor_user_id' => 'nullable|exists:users,id',
            'status' => 'nullable|in:active,archived',
        ]);

        WorkGroup::create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'supervisor_user_id' => $data['supervisor_user_id'] ?? Auth::id(),
            'status' => $data['status'] ?? 'active',
        ]);

        return redirect()->back()->with('success', 'Work group created.');
    }

    public function show($id)
    {
        $group = WorkGroup::with(['supervisor', 'users', 'messages.user'])->findOrFail($id);
        $supervisors = User::role('admin')->orderBy('name')->get();
        $staff = User::role('staff')->orderBy('name')->get();

        return view('backend.pages.work-groups.show', compact('group', 'supervisors', 'staff'));
    }

    public function update(Request $request, $id)
    {
        $group = WorkGroup::findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'supervisor_user_id' => 'nullable|exists:users,id',
            'status' => 'nullable|in:active,archived',
        ]);
        $group->update($data);

        return redirect()->back()->with('success', 'Work group updated.');
    }

    public function destroy($id)
    {
        WorkGroup::findOrFail($id)->delete();
        return redirect()->route('admin.work-groups.index')->with('success', 'Work group deleted.');
    }

    public function syncMembers(Request $request, $id)
    {
        $group = WorkGroup::findOrFail($id);
        $memberIds = array_map('intval', (array) $request->input('member_ids', []));

        WorkGroupMember::where('work_group_id', $group->id)
            ->whereNotIn('user_id', $memberIds)
            ->delete();

        foreach ($memberIds as $uid) {
            WorkGroupMember::firstOrCreate(
                ['work_group_id' => $group->id, 'user_id' => $uid],
                ['role' => 'member']
            );
        }

        return redirect()->back()->with('success', 'Group members updated.');
    }

    public function sendMessage(Request $request, $id)
    {
        $group = WorkGroup::findOrFail($id);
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
            'user_id' => Auth::id(),
            'message' => $request->input('message'),
            'file' => $filePath,
            'file_name' => $fileName,
        ]);

        return redirect()->back()->with('success', 'Message posted.');
    }
}
