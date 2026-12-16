<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Alamat Email - PT. Meta Adhya Tirta Umbulan</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color: #1e293b;">
    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background-color: #f1f5f9; padding: 32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px; background-color: #ffffff; border-radius: 16px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 10px 25px rgba(15, 23, 42, 0.06);">
                    {{-- Header Korporat --}}
                    <tr>
                        <td style="background: linear-gradient(135deg, #0369a1 0%, #075985 55%, #082f49 100%); padding: 28px 32px; color: #ffffff;">
                            <table role="presentation" cellpadding="0" cellspacing="0" width="100%">
                                <tr>
                                    @if (!empty($logoUrl))
                                        <td width="56" valign="middle" style="padding-right: 14px;">
                                            <div style="width: 48px; height: 48px; border-radius: 9999px; background-color: #ffffff; padding: 4px; text-align: center;">
                                                <img src="{{ $logoUrl }}" alt="Logo PT META" width="40" height="40" style="display: block; width: 40px; height: 40px; object-fit: contain; border-radius: 9999px;">
                                            </div>
                                        </td>
                                    @endif
                                    <td valign="middle">
                                        <div style="font-size: 13px; font-weight: 800; letter-spacing: 0.04em; color: #a5f3fc; text-transform: uppercase;">
                                            PT. META ADHYA TIRTA UMBULAN
                                        </div>
                                        <div style="font-size: 18px; font-weight: 700; color: #ffffff; margin-top: 2px;">
                                            Verifikasi Akun Portal ERP
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Isi Pesan --}}
                    <tr>
                        <td style="padding: 32px;">
                            <p style="margin: 0 0 14px 0; font-size: 16px; font-weight: 700; color: #0f172a;">
                                Halo, {{ $user->name }}
                            </p>
                            <p style="margin: 0 0 18px 0; font-size: 14px; line-height: 1.65; color: #475569;">
                                Pendaftaran akun kepegawaian Anda di <strong>Portal Layanan Karyawan ERP PT. Meta Adhya Tirta Umbulan</strong> telah diterima. Untuk mengaktifkan akun dan mengakses menu pengajuan Cuti/Ijin, CAR, serta MPR, silakan konfirmasi alamat email Anda terlebih dahulu.
                            </p>

                            {{-- Ringkasan Akun --}}
                            <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; margin-bottom: 24px;">
                                <tr>
                                    <td style="padding: 14px 18px; font-size: 13px; color: #334155;">
                                        <div style="margin-bottom: 6px;">
                                            <span style="color: #64748b;">Nama:</span>
                                            <strong style="color: #0f172a;">{{ $user->name }}</strong>
                                        </div>
                                        @if (!empty($user->nip))
                                            <div style="margin-bottom: 6px;">
                                                <span style="color: #64748b;">NIP / ID:</span>
                                                <strong style="color: #0f172a;">{{ $user->nip }}</strong>
                                            </div>
                                        @endif
                                        <div>
                                            <span style="color: #64748b;">Email Terdaftar:</span>
                                            <strong style="color: #0369a1;">{{ $user->email }}</strong>
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            {{-- Tombol CTA --}}
                            <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin-bottom: 24px;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $verificationUrl }}" target="_blank" rel="noopener noreferrer" style="display: inline-block; background-color: #0284c7; color: #ffffff; text-decoration: none; font-size: 14px; font-weight: 700; padding: 14px 28px; border-radius: 10px;">
                                            Verifikasi Alamat Email
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 0 0 16px 0; font-size: 12px; line-height: 1.6; color: #64748b;">
                                Tautan verifikasi ini bersifat rahasia dan berlaku selama <strong>{{ (int) config('auth.verification.expire', 60) }} menit</strong>. Jika Anda tidak merasa mendaftar pada portal ini, silakan abaikan email ini.
                            </p>

                            <div style="border-top: 1px solid #e2e8f0; padding-top: 16px; font-size: 12px; line-height: 1.6; color: #64748b;">
                                Jika tombol di atas tidak dapat diklik, salin dan tempel tautan berikut ke browser Anda:<br>
                                <a href="{{ $verificationUrl }}" style="color: #0284c7; word-break: break-all;">{{ $verificationUrl }}</a>
                            </div>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="background-color: #f8fafc; padding: 18px 32px; border-top: 1px solid #e2e8f0; font-size: 11px; color: #94a3b8; text-align: center;">
                            Email ini dikirim otomatis oleh Portal ERP PT. Meta Adhya Tirta Umbulan. Mohon tidak membalas email ini secara langsung.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
