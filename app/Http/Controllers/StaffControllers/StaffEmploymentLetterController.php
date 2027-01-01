<?php

namespace App\Http\Controllers\StaffControllers;

use App\Http\Controllers\Controller;
use App\Models\EmploymentLetter;
use Illuminate\Support\Facades\Auth;

class StaffEmploymentLetterController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $letters = EmploymentLetter::where('user_id', $user->id)
            ->orWhereHas('applicant', fn ($q) => $q->where('converted_user_id', $user->id))
            ->latest()
            ->get();

        return view('frontend.theme1.auth-staff.employment-letters', compact('letters'));
    }
}
