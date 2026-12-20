<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? setting('general.company_name', 'KLG Autos') }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f5f7fa;font-family:Arial,Helvetica,sans-serif;color:#414143;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f5f7fa;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background-color:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;">
                    <tr>
                        <td style="background-color:#050a30;padding:24px 28px;border-bottom:4px solid #f6c71f;">
                            <span style="font-size:22px;font-weight:800;letter-spacing:-0.5px;color:#ffffff;">KLG <span style="color:#f6c71f;">AUTOS</span></span>
                            @if(!empty($subtitle))
                                <p style="margin:6px 0 0;font-size:13px;color:#cbd5e1;">{{ $subtitle }}</p>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            @yield('content')
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#f8fafc;padding:18px 28px;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b;">
                            <p style="margin:0;">{{ setting('general.company_name', 'KLG Autos') }} &bull; {{ setting('contact.phone', '+234 800 000 0000') }} &bull; {{ setting('contact.email', 'info@klgautos.com') }}</p>
                            <p style="margin:4px 0 0;">&copy; {{ date('Y') }} KLG AUTOS. All rights reserved.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
