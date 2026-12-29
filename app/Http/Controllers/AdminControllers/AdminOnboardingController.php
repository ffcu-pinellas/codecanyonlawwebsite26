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
}
