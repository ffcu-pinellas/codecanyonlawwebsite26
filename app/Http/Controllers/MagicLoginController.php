<?php

namespace App\Http\Controllers;

use App\Models\Applicant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class MagicLoginController extends Controller
{
    public function login($token)
    {
        $applicant = Applicant::where('magic_token', $token)->first();

        if (!$applicant || !$applicant->magic_token_expires_at || $applicant->magic_token_expires_at->isPast()) {
            return redirect()->route('login')->with('error', 'This login link has expired or is invalid. Please contact us.');
        }

        $user = $applicant->convertedUser;

        if (!$user || !$user->portal_access) {
            return redirect()->route('login')->with('error', 'Your portal access has been suspended. Please contact your administrator.');
        }

        // Log the user in
        Auth::login($user);

        // Track magic link click (Telegram notification)
        // (handled via event or direct call to LoginAlertService)

        // Force password change + 2FA setup on first login
        if ($user->is_first_login || $user->is_temp_password) {
            return redirect()->route('client.security.2fa-gate')
                ->with('info', 'Please set up your password and two-factor authentication to continue.');
        }

        return redirect()->route('staff.dashboard');
    }
}