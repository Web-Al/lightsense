<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your LightSense Verification Code</title>
</head>
<body style="margin:0;padding:0;background-color:#f6f5f0;font-family:Inter,-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#1c1917;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f6f5f0;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:480px;background-color:#ffffff;border:1px solid #e8e6dc;border-radius:12px;overflow:hidden;">
                    <tr>
                        <td style="background-color:#000000;padding:24px 32px;">
                            <span style="font-size:18px;font-weight:800;letter-spacing:-0.02em;color:#ffffff;">Light<span style="color:#f5a524;">Sense</span></span>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <h1 style="margin:0 0 8px;font-size:20px;font-weight:700;color:#1c1917;">Verify your email address</h1>
                            <p style="margin:0 0 24px;font-size:14px;line-height:1.5;color:#57534e;">
                                Use the verification code below to finish creating your LightSense account.
                            </p>

                            <div style="margin:0 0 24px;padding:18px 24px;background-color:#fafaf9;border:1px solid #e7e5e4;border-radius:8px;text-align:center;">
                                <span style="font-family:'JetBrains Mono',ui-monospace,SFMono-Regular,Menlo,monospace;font-size:32px;font-weight:700;letter-spacing:0.28em;color:#1c1917;">{{ $otp }}</span>
                            </div>

                            <p style="margin:0 0 8px;font-size:13px;line-height:1.5;color:#57534e;">
                                This code expires in <strong>{{ $expiresInMinutes }} minutes</strong>.
                            </p>
                            <p style="margin:0;font-size:12px;line-height:1.5;color:#78716c;">
                                If you did not request this code, you can safely ignore this email.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 32px;background-color:#fafaf9;border-top:1px solid #e8e6dc;font-size:11px;color:#78716c;">
                            &copy; {{ date('Y') }} LightSense. All rights reserved.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
