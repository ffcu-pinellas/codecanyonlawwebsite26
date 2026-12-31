@php
    $portalUrl = url('/apply/status/' . $applicant->token);
    $appName = config('app.name', 'Your CPA Expert');
    $position = $applicant->position_applied ?? 'Open Role';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Interview &amp; Portal Invitation | {{ $appName }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f6f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#111827;">
    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background:#f4f6f9;padding:32px 16px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="max-width:600px;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px;padding:36px 32px;">
                    <tr>
                        <td>
                            <div style="font-size:12px;font-weight:800;letter-spacing:1.2px;text-transform:uppercase;color:#111827;margin-bottom:20px;">
                                {{ strtoupper($appName) }} &nbsp;|&nbsp; PEOPLE &amp; CULTURE
                            </div>

                            <h1 style="margin:0 0 18px;font-size:24px;font-weight:700;color:#111827;">
                                {{ $applicant->interview_id ? 'Interview Invitation' : 'Application Portal Access' }}
                            </h1>

                            <p style="margin:0 0 14px;font-size:15px;line-height:1.6;color:#374151;">
                                Hello {{ strtoupper($applicant->name) }},
                            </p>

                            <p style="margin:0 0 18px;font-size:15px;line-height:1.6;color:#374151;">
                                {{ $appName }} is pleased to invite you to the next stage of our recruitment process for the <strong>{{ $position }}</strong> position.
                            </p>

                            <p style="margin:0 0 8px;font-size:14px;font-weight:600;color:#111827;">Your portal access details:</p>
                            <p style="margin:0 0 4px;font-size:14px;color:#374151;">Name: <strong>{{ strtoupper($applicant->name) }}</strong></p>
                            <p style="margin:0 0 22px;font-size:14px;color:#374151;">Email: <a href="mailto:{{ $applicant->email }}" style="color:#2563eb;text-decoration:none;">{{ $applicant->email }}</a></p>

                            <div style="margin:24px 0;">
                                <a href="{{ $portalUrl }}"
                                   style="display:block;width:100%;box-sizing:border-box;text-align:center;background:#1e3a8a;color:#ffffff;text-decoration:none;font-size:15px;font-weight:700;padding:14px 20px;border-radius:8px;">
                                    Open Your Portal
                                </a>
                            </div>

                            <p style="margin:0 0 14px;font-size:14px;line-height:1.6;color:#374151;">
                                Once you access your portal, you can check your application status and click <strong>Start assessment</strong> to begin your timed interview.
                            </p>

                            <p style="margin:0 0 18px;font-size:13px;line-height:1.5;color:#6b7280;">
                                @if($applicant->token_expires_at)
                                    This private link is valid until <strong>{{ \Carbon\Carbon::parse($applicant->token_expires_at)->format('F j, Y \a\t g:i A') }}</strong>.
                                @endif
                            </p>

                            <hr style="border:none;border-top:1px solid #e5e7eb;margin:22px 0;">
                            <p style="margin:0;font-size:12px;color:#9ca3af;">
                                &copy; {{ date('Y') }} {{ $appName }}. If you have questions about this position or process, reply to this email.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
