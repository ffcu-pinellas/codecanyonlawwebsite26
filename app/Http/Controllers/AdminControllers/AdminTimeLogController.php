<?php

namespace App\Http\Controllers\AdminControllers;

use App\Http\Controllers\Controller;
use App\Models\StaffTimeLog;
use App\Models\User;
use Illuminate\Http\Request;

class AdminTimeLogController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $staffId = $request->input('user_id');

        $query = StaffTimeLog::with('user')->latest('clocked_in_at');
        if ($staffId) {
            $query->where('user_id', $staffId);
        }
        if ($q !== '') {
            $query->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"));
        }

        if ($request->input('export') === 'csv') {
            $rows = $query->get();
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="time-logs-' . date('Y-m-d') . '.csv"',
            ];
            return response()->stream(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Staff Name', 'Email', 'Clocked In', 'Clocked Out', 'Total Minutes', 'Status']);
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->user?->name ?? 'Unknown',
                        $r->user?->email ?? '',
                        $r->clocked_in_at?->format('Y-m-d H:i:s'),
                        $r->clocked_out_at?->format('Y-m-d H:i:s') ?? '',
                        $r->total_minutes ?? '',
                        $r->clocked_out_at ? 'Completed' : 'Active Shift',
                    ]);
                }
                fclose($out);
            }, 200, $headers);
        }

        $logs = $query->paginate(40);
        $activeCount = StaffTimeLog::whereNull('clocked_out_at')->count();
        $staff = User::role('staff')->orderBy('name')->get();

        return view('backend.pages.time-logs.index', compact('logs', 'activeCount', 'staff', 'q', 'staffId'));
    }
}
