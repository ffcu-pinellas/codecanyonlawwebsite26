<?php

namespace App\Http\Controllers\AdminControllers;

use App\Http\Controllers\Controller;
use App\Models\Applicant;
use App\Models\User;
use Illuminate\Http\Request;

class AdminPeopleController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $type = $request->input('type', 'all'); // all, applicant, staff

        $applicants = collect();
        $staff = collect();

        if (in_array($type, ['all', 'applicant'], true)) {
            $appQuery = Applicant::with('interview')->latest();
            if ($q !== '') {
                $appQuery->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('position_applied', 'like', "%{$q}%");
                });
            }
            $applicants = $appQuery->get();
        }

        if (in_array($type, ['all', 'staff'], true)) {
            $stQuery = User::role('staff')->with('staffDetail')->orderBy('name');
            if ($q !== '') {
                $stQuery->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");
                });
            }
            $staff = $stQuery->get();
        }

        return view('backend.pages.people.index', compact('applicants', 'staff', 'q', 'type'));
    }
}
