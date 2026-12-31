<?php

namespace App\Http\Controllers\AdminControllers;

use App\Http\Controllers\Controller;
use App\Models\Applicant;
use Illuminate\Http\Request;

class AdminOnboardingController extends Controller
{
    public function index()
    {
        $applicants = Applicant::where('status', 'approved')->with('convertedUser')->get();
        return view('backend.pages.recruitment.onboarding', compact('applicants'));
    }

    public function update(Request $request, $id)
    {
        $applicant = Applicant::findOrFail($id);
        if (!$applicant->converted_user_id) {
            return redirect()->back()->with('error', 'Applicant not converted to staff.');
        }
        $user = \App\Models\User::findOrFail($applicant->converted_user_id);
        $modules = $request->input('modules', []);
        $user->enabled_modules = array_values(array_unique($modules));
        $user->save();
        return redirect()->back()->with('success', 'Modules updated.');
    }
}
