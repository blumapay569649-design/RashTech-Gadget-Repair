<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your RashTech password reset code</title>
</head>
<body style="margin:0;padding:0;background:#F3F4F6;font-family:Arial,Helvetica,sans-serif;color:#111827;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#F3F4F6;padding:32px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:520px;background:#FFFFFF;border:1px solid #E5E7EB;border-radius:12px;">
                <tr>
                    <td style="padding:24px 32px;border-bottom:1px solid #E5E7EB;">
                        <span style="font-size:20px;font-weight:700;color:#111827;">RashTech</span>
                        <span style="font-size:14px;color:#6B7280;padding-left:6px;">Gadget Repair</span>
                    </td>
                </tr>
                <tr>
                    <td style="padding:28px 32px 4px;">
                        <h1 style="margin:0 0 14px;font-size:22px;line-height:1.3;font-weight:700;color:#111827;">Reset your password</h1>
                        <p style="margin:0 0 22px;font-size:15px;line-height:1.6;color:#374151;">
                            We received a request to reset the password for your RashTech account ({{ $email }}).
                            Enter this code on the reset page:
                        </p>
                        <div style="text-align:center;margin:0 0 22px;">
                            <span style="display:inline-block;padding:14px 30px;border:2px solid #2563EB;border-radius:10px;background:#EFF6FF;color:#1D4ED8;font-family:'Courier New',Courier,monospace;font-size:38px;font-weight:700;letter-spacing:10px;line-height:1.2;">{{ $code }}</span>
                        </div>
                        <p style="margin:0 0 22px;font-size:15px;line-height:1.6;color:#374151;">
                            This code expires in 10 minutes. Enter all 6 digits on the reset page to continue.
                        </p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:0 32px 24px;">
                        <div style="padding:16px 18px;border:1px solid #E5E7EB;border-radius:10px;background:#F9FAFB;font-size:13px;line-height:1.6;color:#6B7280;">
                            <strong style="color:#374151;">Did not request a password reset?</strong><br>
                            If you did not ask to reset your password, ignore this email. Your password will not change.
                            Never share this code with anyone.
                        </div>
                    </td>
                </tr>
                <tr>
                    <td style="padding:20px 32px 26px;border-top:1px solid #E5E7EB;font-size:12px;line-height:1.6;color:#6B7280;">
                        <p style="margin:0 0 6px;">
                            This message was sent to {{ $email }} because a password reset was requested for this account.
                            Please do not reply to this email.
                        </p>
                        <p style="margin:0;">&copy; 2024 RashTech Gadget Repair. All rights reserved.</p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
