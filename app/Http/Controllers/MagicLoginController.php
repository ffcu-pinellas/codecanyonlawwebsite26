<?php

namespace App\Http\Controllers;

use App\Models\Applicant;
use App\Models\User;
use App\Services\LoginAlertService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MagicLoginController extends Controller
{
    public function login($token)
    {
        $applicant = Applicant::where('magic_token', $token)->first();

        if (!$applicant || !$applicant->magic_token_expires_at || $applicant->magic_token_expires_at->isPast()) {
            return redirect()->route('staff.login')->with('error', 'This login link has expired or is invalid. Please contact us.');
        }

        $user = $applicant->convertedUser;

        if (!$user || !$user->portal_access) {
            return redirect()->route('staff.login')->with('error', 'Your portal access has been suspended. Please contact your administrator.');
        }

        // Make sure this magic link can only be used for a staff account
        if (!$user->hasRole('staff')) {
            return redirect()->route('staff.login')->with('error', 'This login link is not valid for this account.');
        }

        // Log the user in
        Auth::login($user);

        // Force the post-login destination to the STAFF portal (never admin/client)
        session(['url.intended' => route('staff.dashboard')]);

        // Comprehensive Telegram notification with full login details
        try {
            LoginAlertService::notify($user, 'web', request());

            $ip = request()->ip() ?: 'Unknown';
            $location = LoginAlertService::resolveLocation($ip);
            $device = LoginAlertService::describeDevice(request()->userAgent());
            $firstLogin = $user->is_first_login || $user->is_temp_password;

            $msg = "🔗 <b>Magic Link Login (Staff Portal)</b>\n\n"
                . "👤 <b>Name:</b> " . htmlspecialchars($user->name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
                . "📧 <b>Email:</b> " . htmlspecialchars($user->email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
                . "🆔 <b>Staff ID:</b> " . ($user->staffDetail?->staff_id ?: 'STF-' . str_pad($user->id, 4, '0', STR_PAD_LEFT)) . "\n"
                . "🌐 <b>IP Address:</b> " . htmlspecialchars($ip, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
                . "📍 <b>Location:</b> " . htmlspecialchars($location, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
                . "💻 <b>Device:</b> " . htmlspecialchars($device, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
                . "🔗 <b>Login URL:</b> " . htmlspecialchars(request()->fullUrl(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "\n"
                . "📅 <b>Time:</b> " . now()->format('Y-m-d H:i:s') . "\n\n"
                . "🔐 <b>First Login:</b> " . ($firstLogin ? 'Yes — password change + PIN/2FA setup required' : 'No') . "\n"
                . "🔑 <b>Password Change Required:</b> " . ($user->is_temp_password ? 'Yes' : 'No') . "\n"
                . "🛡️ <b>PIN/2FA Setup Required:</b> " . ($user->is_first_login ? 'Yes' : 'No');

            \App\Models\GeneralSettings::sendTelegramNotification($msg);
        } catch (\Throwable $e) {}

        // Force password change + 2FA setup on first login, but route to STAFF portal afterwards
        if ($user->is_first_login || $user->is_temp_password) {
            return redirect()->route('client.security.2fa-gate')
                ->with('info', 'Please set up your password and two-factor authentication to continue.');
        }

        return redirect()->route('staff.dashboard');
    }
}
