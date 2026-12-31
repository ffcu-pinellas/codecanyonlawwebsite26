@php
    $url = url('/apply/status/' . $applicant->token);
    $appName = config('app.name', 'Your CPA Expert');
    $companyLogoHtml = '<img src="' . config('app.url') . '/backend/assets/img/logo.png" alt="' . $appName . '" class="logo-img" style="max-height: 40px; width: auto;">';
    $companyAddress = config('app.address', '702 Philadelphia Avenue, Holladay, Utah');
    $companyPhone = config('app.phone', '+1 (800) 555-0199');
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
    <div style="text-align: center; padding: 20px 0;">
        @if($applicant->profile_photo_path ?? null)
        <img src="{{ asset($applicant->profile_photo_path) }}" alt="{{ $applicant->name }}" style="width: 80px; height: 80px; border-radius: 50%; margin-bottom: 15px;">
        @endif
        <h2 style="color: #2d3748; font-size: 20px; margin-bottom: 10px;">Hello, {{ $applicant->name }}!</h2>
        <p style="color: #4a5568; font-size: 16px; line-height: 1.6; margin-bottom: 20px;">
            Thank you for your interest in joining <strong>Your CPA Expert</strong>. We've received your application for the <strong>{{ $applicant->position_applied ?? 'position' }}</strong> role.
        </p>
        <p style="color: #4a5568; font-size: 16px; line-height: 1.6; margin-bottom: 25px;">
            Your application is now under review. You can check your status, view interview details, and track your progress anytime using your personal status link below.
        </p>
        <div style="margin: 30px 0;">
            <a href="{{ $url }}" style="display: inline-block; background: #1e3c72; color: #ffffff; text-decoration: none; padding: 14px 32px; border-radius: 6px; font-size: 16px; font-weight: 600; box-shadow: 0 4px 6px rgba(30, 60, 114, 0.3);">
                Check My Application Status
            </a>
        </div>
        <table width="100%">
            <tr>
                <td class="kv-key">Application ID</td>
                <td>#{{ str_pad($applicant->id, 4, '0', STR_PAD_LEFT) }}</td>
            </tr>
            <tr>
                <td class="kv-key">Position Applied</td>
                <td>{{ $applicant->position_applied ?? 'Not specified' }}</td>
            </tr>
            <tr>
                <td class="kv-key">Status</td>
                <td><span style="color: #718096;">{{ ucfirst(str_replace('_', ' ', $applicant->status ?? 'under_review')) }}</span></td>
            </tr>
            <tr>
                <td class="kv-key">Link Valid Until</td>
                <td>{{ $applicant->token_expires_at ? \Carbon\Carbon::parse($applicant->token_expires_at)->format('F j, Y \a\t g:i A') : 'N/A' }}</td>
            </tr>
        </table>
    <p style="color: #718096; font-size: 14px; margin-top: 30px; margin-bottom: 0;">
        If you have any questions about your application, please contact our recruitment team.<br>
        We look forward to reviewing your submission!
    </p>
@endcomponent