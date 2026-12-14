<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $purpose === 'password_reset' ? 'Kode OTP Ganti Kata Sandi' : 'Kode OTP Verifikasi Login' }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:Arial, Helvetica, sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9;padding:24px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="480" cellpadding="0" cellspacing="0" style="background-color:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;">
                    <tr>
                        <td style="background-color:#2563eb;padding:16px 24px;">
                            <span style="color:#ffffff;font-size:15px;font-weight:bold;">Mega Komposit Indonesia &mdash; {{ config('app.name') }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px;">
                            <h2 style="margin:0 0 12px;font-size:17px;color:#0f172a;">
                                {{ $purpose === 'password_reset' ? 'Kode OTP untuk ganti kata sandi' : 'Kode OTP untuk verifikasi login' }}
                            </h2>
                            <p style="margin:0 0 16px;font-size:14px;line-height:1.5;color:#334155;">
                                Gunakan kode berikut untuk melanjutkan:
                            </p>
                            <p style="margin:0 0 16px;font-size:32px;font-weight:bold;letter-spacing:6px;color:#2563eb;text-align:center;">
                                {{ $code }}
                            </p>

                            @if($actionUrl)
                                <p style="margin:0 0 16px;font-size:14px;line-height:1.5;color:#334155;">
                                    Atau klik tombol di bawah ini untuk langsung melanjutkan:
                                </p>
                                <p style="text-align:center;margin:0 0 8px;">
                                    <a href="{{ $actionUrl }}"
                                       style="display:inline-block;background-color:#2563eb;color:#ffffff;text-decoration:none;font-size:13px;font-weight:bold;padding:10px 18px;border-radius:8px;">
                                        Lanjutkan Ganti Kata Sandi
                                    </a>
                                </p>
                            @endif

                            <p style="margin:20px 0 0;font-size:12px;line-height:1.5;color:#94a3b8;">
                                Kode ini <strong>berlaku selama 5 menit</strong> sejak email ini dikirim dan hanya bisa dipakai satu kali. Jika Anda tidak meminta kode ini, abaikan email ini.
                            </p>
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
