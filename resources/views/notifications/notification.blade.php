<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:Arial, Helvetica, sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="480" style="width:480px;max-width:100%;background-color:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;" cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="background-color:#2563eb;padding:16px 24px;">
                            <span style="color:#ffffff;font-size:15px;font-weight:bold;">Mega Komposit Indonesia &mdash; {{ config('app.name') }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px;">
                            <h2 style="margin:0 0 12px;font-size:17px;color:#0f172a;">{{ $title }}</h2>
                            <p style="margin:0 0 20px;font-size:14px;line-height:1.5;color:#334155;">{{ $body }}</p>

                            @if($url)
                                <a href="{{ $url }}"
                                   style="display:inline-block;background-color:#2563eb;color:#ffffff;text-decoration:none;font-size:13px;font-weight:bold;padding:10px 18px;border-radius:8px;">
                                    Lihat Detail
                                </a>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 24px;background-color:#f8fafc;border-top:1px solid #e2e8f0;">
                            <p style="margin:0;font-size:11px;color:#94a3b8;">
                                Email ini dikirim otomatis oleh sistem {{ config('app.name') }}. Mohon tidak membalas email ini.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>