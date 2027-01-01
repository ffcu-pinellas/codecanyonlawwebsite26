@php
    $appName = config('app.name', 'Your CPA Expert');
    $logoUrl = config('app.url') . '/backend/assets/img/logo.png';
    try {
        $logoRow = \App\Models\LogoSettings::first();
        if ($logoRow && !empty($logoRow->logo)) {
            $logoUrl = str_starts_with($logoRow->logo, 'http') ? $logoRow->logo : asset($logoRow->logo);
        }
        $gen = \App\Models\GeneralSettings::first();
        if ($gen && !empty($gen->site_name)) {
            $appName = $gen->site_name;
        }
    } catch (\Throwable $e) {}
    $companyLogoHtml = '<img src="' . e($logoUrl) . '" alt="' . e($appName) . '" style="max-height:42px;width:auto;">';
    $companyAddress = config('app.address', '702 Philadelphia Avenue, Holladay, Utah');
    $companyPhone = config('app.phone', '');
    $companyEmail = config('app.email', 'info@yourcpaexpert.store');
@endphp
@component('emails.layouts.base', [
    'subject' => 'Welcome - Set Up Your Account',
    'appName' => $appName,
    'app_url' => config('app.url'),
    'companyLogoHtml' => $companyLogoHtml,
    'companyAddress' => $companyAddress,
    'companyPhone' => $companyPhone,
    'companyEmail' => $companyEmail,
])
    <div style="padding: 16px 0;">
        <div style="font-size:11px;font-weight:800;letter-spacing:1.2px;text-transform:uppercase;color:#1e3a8a;margin-bottom:8px;">
            {{ strtoupper($appName) }} | PEOPLE &amp; CULTURE
        </div>
        <h2 style="color: #111827; font-size: 22px; margin: 0 0 14px;">
            Welcome — Set Up Your Account
        </h2>
        <p style="color: #374151; font-size: 15px; line-height: 1.6; margin: 0 0 14px;">
            Hello <strong>{{ strtoupper($applicant->name) }}</strong>,
        </p>
        <p style="color: #374151; font-size: 15px; line-height: 1.6; margin: 0 0 18px;">
            You have been added as a staff member and your account is ready to use. Click the button below to securely log in with your magic link. Your first login will require you to set a new password and complete two-factor authentication.
        </p>

        <div style="margin: 24px 0; text-align: center;">
            <a href="{{ $url }}" style="display: inline-block; background: #1e3c72; color: #ffffff; text-decoration: none; padding: 14px 30px; border-radius: 8px; font-size: 15px; font-weight: 700;">
                Log In to Your Account
            </a>
        </div>

        <p style="color:#374151;font-size:14px;line-height:1.6;margin:0 0 6px;">This magic link will log you in directly. If it expires, please request a new link from your administrator.</p>

        <table width="100%" style="border-collapse:collapse;font-size:13px;margin-top:16px;">
            <tr>
                <td style="padding:8px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;width:35%;">Staff Member</td>
                <td style="padding:8px 0;border-bottom:1px solid #e5e7eb;color:#111827;font-weight:600;">{{ $applicant->name }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Email</td>
                <td style="padding:8px 0;border-bottom:1px solid #e5e7eb;color:#111827;font-weight:600;">{{ $applicant->email }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0;color:#6b7280;">Access Ends</td>
                <td style="padding:8px 0;color:#111827;font-weight:600;">
                    {{ $applicant->magic_token_expires_at ? \Carbon\Carbon::parse($applicant->magic_token_expires_at)->format('F j, Y \a\t g:i A') : 'N/A' }}
                </td>
            </tr>
        </table>
    </div>
@endcomponent
