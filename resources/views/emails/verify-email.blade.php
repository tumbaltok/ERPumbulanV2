<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Alamat Email - PT. Meta Adhya Tirta Umbulan</title>
</head>
<body style="margin: 0; padding: 0; background-color: #eef4f9; font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b; -webkit-font-smoothing: antialiased;">
    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background-color: #eef4f9; padding: 36px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px; background-color: #ffffff; border-radius: 20px; overflow: hidden; border: 1px solid #dbe6f0; box-shadow: 0 14px 36px rgba(8, 47, 73, 0.08);">
                    {{-- Header Korporat Center --}}
                    <tr>
                        <td align="center" style="background-color: #075985; background: linear-gradient(145deg, #0284c7 0%, #075985 50%, #082f49 100%); padding: 34px 32px 28px 32px; text-align: center; color: #ffffff;">
                            @if (!empty($logoUrl))
                                <table role="presentation" align="center" cellpadding="0" cellspacing="0" style="margin: 0 auto 16px auto;">
                                    <tr>
                                        <td width="72" height="72" align="center" valign="middle" style="width: 72px; height: 72px; border-radius: 9999px; background-color: #ffffff; border: 3px solid #7dd3fc; text-align: center; vertical-align: middle; line-height: 0; box-shadow: 0 8px 20px rgba(8, 47, 73, 0.35);">
                                            <img src="{{ $logoUrl }}" alt="Logo PT. Meta Adhya Tirta Umbulan" width="52" height="52" style="display: block; margin: 0 auto; width: 52px; height: 52px; border-radius: 9999px; object-fit: contain;">
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            <div style="font-size: 12px; font-weight: 800; letter-spacing: 0.1em; color: #bae6fd; text-transform: uppercase; margin-bottom: 6px;">
                                PT. META ADHYA TIRTA UMBULAN
                            </div>
                            <div style="font-size: 22px; font-weight: 800; line-height: 1.3; color: #ffffff; margin-bottom: 10px;">
                                Verifikasi Akun Portal ERP
                            </div>
                            <table role="presentation" align="center" cellpadding="0" cellspacing="0" style="margin: 0 auto;">
                                <tr>
                                    <td style="background-color: rgba(255, 255, 255, 0.14); border: 1px solid rgba(186, 230, 253, 0.35); border-radius: 9999px; padding: 5px 14px; font-size: 11px; font-weight: 600; letter-spacing: 0.04em; color: #e0f2fe;">
                                        Portal Layanan Karyawan Terpadu
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Garis Aksen --}}
                    <tr>
                        <td style="height: 4px; background-color: #0ea5e9; background: linear-gradient(90deg, #0ea5e9 0%, #38bdf8 50%, #0284c7 100%); font-size: 0; line-height: 0;">&nbsp;</td>
                    </tr>

                    {{-- Isi Pesan --}}
                    <tr>
                        <td style="padding: 34px 32px 28px 32px;">
                            <p style="margin: 0 0 12px 0; font-size: 18px; font-weight: 700; color: #0f172a;">
                                Halo, {{ $user->name }} &#x1F44B;
                            </p>
                            <p style="margin: 0 0 22px 0; font-size: 14px; line-height: 1.7; color: #475569;">
                                Pendaftaran akun kepegawaian Anda di <strong>Portal Layanan Karyawan ERP PT. Meta Adhya Tirta Umbulan</strong> telah kami terima. Silakan verifikasi alamat email Anda untuk mengaktifkan akun agar dapat mengakses pengajuan <strong>Cuti/Ijin</strong>, <strong>CAR</strong>, dan <strong>MPR</strong>.
                            </p>

                            {{-- Kartu Ringkasan Akun --}}
                            <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden; margin-bottom: 26px;">
                                <tr>
                                    <td colspan="2" style="background-color: #f1f5f9; padding: 10px 18px; border-bottom: 1px solid #e2e8f0; font-size: 11px; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: #475569;">
                                        Ringkasan Akun Terdaftar
                                    </td>
                                </tr>
                                <tr>
                                    <td width="135" style="padding: 11px 18px; border-bottom: 1px solid #eef2f7; font-size: 13px; color: #64748b; vertical-align: top;">
                                        Nama Lengkap
                                    </td>
                                    <td style="padding: 11px 18px; border-bottom: 1px solid #eef2f7; font-size: 13px; font-weight: 700; color: #0f172a; vertical-align: top;">
                                        {{ $user->name }}
                                    </td>
                                </tr>
                                @if (!empty($user->nip))
                                    <tr>
                                        <td width="135" style="padding: 11px 18px; border-bottom: 1px solid #eef2f7; font-size: 13px; color: #64748b; vertical-align: top;">
                                            NIP / ID
                                        </td>
                                        <td style="padding: 11px 18px; border-bottom: 1px solid #eef2f7; font-size: 13px; font-weight: 700; color: #0f172a; vertical-align: top;">
                                            {{ $user->nip }}
                                        </td>
                                    </tr>
                                @endif
                                @if (!empty($user->job_title))
                                    <tr>
                                        <td width="135" style="padding: 11px 18px; border-bottom: 1px solid #eef2f7; font-size: 13px; color: #64748b; vertical-align: top;">
                                            Jabatan
                                        </td>
                                        <td style="padding: 11px 18px; border-bottom: 1px solid #eef2f7; font-size: 13px; font-weight: 600; color: #334155; vertical-align: top;">
                                            {{ $user->job_title }}
                                        </td>
                                    </tr>
                                @endif
                                <tr>
                                    <td width="135" style="padding: 11px 18px; font-size: 13px; color: #64748b; vertical-align: top;">
                                        Email Terdaftar
                                    </td>
                                    <td style="padding: 11px 18px; font-size: 13px; font-weight: 700; color: #0369a1; vertical-align: top; word-break: break-word;">
                                        {{ $user->email }}
                                    </td>
                                </tr>
                            </table>

                            {{-- Tombol CTA --}}
                            <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin-bottom: 26px;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $verificationUrl }}" target="_blank" rel="noopener noreferrer" style="display: inline-block; background-color: #0284c7; background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%); color: #ffffff; text-decoration: none; font-size: 14px; font-weight: 700; letter-spacing: 0.02em; padding: 14px 34px; border-radius: 12px; box-shadow: 0 6px 18px rgba(2, 132, 199, 0.28);">
                                            Verifikasi Alamat Email
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            {{-- Kotak Informasi Masa Berlaku --}}
                            <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background-color: #f0f9ff; border: 1px solid #bae6fd; border-radius: 10px; margin-bottom: 22px;">
                                <tr>
                                    <td style="padding: 12px 16px; font-size: 12px; line-height: 1.6; color: #0c4a6e;">
                                        <strong>Masa Berlaku Tautan:</strong> Tautan ini bersifat rahasia dan berlaku selama <strong>{{ (int) config('auth.verification.expire', 60) }} menit</strong>. Jika Anda tidak merasa melakukan pendaftaran, abaikan email ini.
                                    </td>
                                </tr>
                            </table>

                            {{-- Tautan Alternatif --}}
                            <div style="background-color: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 10px; padding: 12px 14px; font-size: 11px; line-height: 1.6; color: #64748b;">
                                <div style="font-weight: 600; color: #475569; margin-bottom: 4px;">
                                    Jika tombol di atas tidak berfungsi, salin tautan berikut ke browser Anda:
                                </div>
                                <a href="{{ $verificationUrl }}" style="color: #0284c7; word-break: break-all; text-decoration: none;">{{ $verificationUrl }}</a>
                            </div>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="background-color: #f8fafc; padding: 18px 32px; border-top: 1px solid #e2e8f0; font-size: 11px; line-height: 1.6; color: #94a3b8; text-align: center;">
                            Email ini dikirim otomatis oleh <strong>Portal ERP PT. Meta Adhya Tirta Umbulan</strong>.<br>
                            Mohon tidak membalas email ini secara langsung.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
