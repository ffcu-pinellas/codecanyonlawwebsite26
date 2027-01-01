<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subject ?? $appName ?? 'Your CPA Expert' }}</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            background-color: #f4f6f9;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #333333;
            -webkit-font-smoothing: antialiased;
        }
        table {
            border-collapse: collapse;
        }
        .wrapper {
            width: 100%;
            table-layout: fixed;
            background-color: #f4f6f9;
            padding-bottom: 40px;
        }
        .main-table {
            width: 100%;
            max-width: 600px;
            margin: 30px auto;
            background-color: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            border: 1px solid #e1e8ed;
        }
        .brand-bar {
            height: 4px;
            background: linear-gradient(90deg, #1e3c72 0%, #2a5298 100%);
        }
        .header {
            padding: 30px 40px;
            text-align: center;
            border-bottom: 1px solid #f0f3f6;
        }
        .logo-img {
            max-height: 50px;
            width: auto;
            margin-bottom: 10px;
            display: inline-block;
        }
        .company-title {
            font-size: 22px;
            font-weight: 700;
            color: #1e3c72;
            margin: 0;
            letter-spacing: 0.5px;
        }
        .company-subtitle {
            font-size: 13px;
            color: #666666;
            margin-top: 8px;
            line-height: 1.4;
        }
        .content-td {
            padding: 40px;
            line-height: 1.6;
            font-size: 15px;
            color: #333333;
        }
        .content-td p {
            margin: 0 0 18px 0;
        }
        .content-td table {
            width: 100%;
            margin: 15px 0;
            border: 1px solid #e2e8f0;
            border-collapse: separate;
            border-spacing: 0;
            border-radius: 6px;
            overflow: hidden;
            background-color: #fafbfc;
        }
        .content-td table td {
            padding: 12px 16px;
            border-bottom: 1px solid #eef2f5;
            font-size: 14px;
        }
        .content-td table td:last-child {
            border-bottom: none;
        }
        .content-td table td.kv-key {
            font-weight: 600;
            color: #1e3c72;
            width: 35%;
            background-color: #f4f6f9;
        }
        .footer-td {
            background-color: #f8f9fa;
            padding: 30px 40px;
            text-align: center;
            font-size: 13px;
            color: #777777;
            border-top: 1px solid #f0f3f6;
        }
        .footer-td p {
            margin: 6px 0;
        }
        .btn {
            display: inline-block;
            background: #1e3c72;
            color: #ffffff !important;
            text-decoration: none;
            padding: 12px 24px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 14px;
            margin: 8px 8px 8px 0;
        }
        .btn.secondary {
            background: #6c757d;
        }
    </style>
</head>
<body>
    <center class="wrapper">
        <table class="main-table" align="center" cellpadding="0" cellspacing="0" width="100%">
            <tr>
                <td class="brand-bar"></td>
            </tr>
            <tr>
                <td class="header">
                    {!! $companyLogoHtml !!}
                    <div class="company-title">{{ $appName }}</div>
                    <div class="company-subtitle">
                        <strong>Corporate Office</strong><br>
                        Address: {{ $companyAddress }}<br>
                        Phone: {{ $companyPhone }} | Email: {{ $companyEmail }}
                    </div>
                </td>
            </tr>
            <tr>
                <td class="content-td">
                    {!! $body ?? $slot ?? '' !!}
                </td>
            </tr>
            <tr>
                <td class="footer-td">
                    <p><strong>&copy; {{ date('Y') }} {{ $appName }}</strong>. All Rights Reserved.</p>
                    <p style="font-style: italic; font-size: 11px; margin-bottom: 15px;">This is an automated notification. Please do not reply directly to this email.</p>
                </td>
            </tr>
        </table>
    </center>
</body>
</html>
