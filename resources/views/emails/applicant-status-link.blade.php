@php
    $url = url('/apply/status/' . $applicant->token);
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
            {{ $applicant->interview_id ? 'Interview Invitation' : 'Application Portal Access' }}
        </h2>
        <p style="color: #374151; font-size: 15px; line-height: 1.6; margin: 0 0 14px;">
            Hello <strong>{{ strtoupper($applicant->name) }}</strong>,
        </p>
        <p style="color: #374151; font-size: 15px; line-height: 1.6; margin: 0 0 18px;">
            {{ $appName }} is pleased to invite you to the next stage of our recruitment process for the <strong>{{ $applicant->position_applied ?? 'Open Role' }}</strong> position.
        </p>
        <p style="color:#111827;font-size:14px;font-weight:600;margin:0 0 6px;">Your portal sign-in details:</p>
        <p style="color:#374151;font-size:14px;margin:0 0 4px;">Name: <strong>{{ strtoupper($applicant->name) }}</strong></p>
        <p style="color:#374151;font-size:14px;margin:0 0 20px;">Email: <strong>{{ $applicant->email }}</strong></p>

        <div style="margin: 24px 0; text-align: center;">
            <a href="{{ $url }}" style="display: block; background: #1e3a8a; color: #ffffff; text-decoration: none; padding: 14px 28px; border-radius: 8px; font-size: 15px; font-weight: 700;">
                Open Your Portal
            </a>
        </div>

        <p style="color: #374151; font-size: 14px; line-height: 1.6; margin: 0 0 16px;">
            Sign in with your first name, last name, and invited email address to begin your timed assessment and track your application status.
        </p>

        <table width="100%" style="border-collapse:collapse;font-size:13px;margin-top:16px;">
            <tr>
                <td style="padding:8px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Application ID</td>
                <td style="padding:8px 0;border-bottom:1px solid #e5e7eb;color:#111827;font-weight:600;">#{{ str_pad($applicant->id, 4, '0', STR_PAD_LEFT) }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Position</td>
                <td style="padding:8px 0;border-bottom:1px solid #e5e7eb;color:#111827;font-weight:600;">{{ $applicant->position_applied ?? 'Not specified' }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0;color:#6b7280;">Link Valid Until</td>
                <td style="padding:8px 0;color:#111827;font-weight:600;">{{ $applicant->token_expires_at ? \Carbon\Carbon::parse($applicant->token_expires_at)->format('F j, Y \a\t g:i A') : 'N/A' }}</td>
            </tr>
        </table>
    </div>
@endcomponent
