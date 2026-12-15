<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Formulir Permohonan Cuti/Ijin - {{ $pengajuan->nomor_pengajuan }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/iconfav.png') }}">
    <style>
        @page {
            size: a4 portrait;
            margin: 20px 30px;
        }
        body {
            font-family: Arial, sans-serif;
            font-size: 11pt;
            line-height: 1.25;
            color: #000;
            margin: 0;
            padding: 0;
            background: {{ !empty($isPdf) ? '#ffffff' : '#f1f5f9' }};
        }

        /* Print Toolbar (hanya tampil di browser, tersembunyi saat print & PDF) */
        .no-print-toolbar {
            max-width: 794px;
            margin: 16px auto 0 auto;
            padding: 12px 18px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-family: 'Segoe UI', Arial, sans-serif;
            font-size: 13px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.06);
        }
        .toolbar-btn {
            display: inline-block;
            padding: 8px 14px;
            border-radius: 8px;
            font-weight: bold;
            font-size: 12px;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
        }
        .btn-primary {
            background: #0284c7;
            color: #ffffff;
        }
        .btn-dark {
            background: #0f172a;
            color: #ffffff;
        }
        .btn-light {
            background: #f8fafc;
            color: #334155;
            border-color: #cbd5e1;
        }

        .paper-sheet {
            @if(empty($isPdf))
            max-width: 794px;
            margin: 14px auto 28px auto;
            background: #ffffff;
            padding: 28px 34px;
            box-shadow: 0 8px 28px rgba(15, 23, 42, 0.1);
            @endif
        }

        @media print {
            body {
                background: #ffffff !important;
            }
            .no-print-toolbar {
                display: none !important;
            }
            .paper-sheet {
                max-width: none !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
            }
        }

        /* Header Kop Surat */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .header-table td {
            vertical-align: middle;
        }
        .company-name {
            font-weight: bold;
            font-size: 13pt;
            letter-spacing: 0.5px;
        }
        .logo-container {
            text-align: right;
        }
        .logo-container img {
            height: 55px;
        }

        /* Main Border Box */
        .main-box {
            border: 1.5px solid #000;
            width: 100%;
            border-collapse: collapse;
        }

        .title-row {
            text-align: center;
            font-weight: bold;
            font-size: 13pt;
            padding: 15px 0 20px 0;
            letter-spacing: 0.5px;
        }

        /* Form Input Styles */
        .form-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .form-table td {
            padding: 3.5px 15px;
            vertical-align: top;
        }
        .dots-line {
            border-bottom: 1px solid #000;
            display: inline-block;
            min-height: 18px;
        }

        /* Checklist Box */
        .checkbox-rect {
            width: 16px;
            height: 16px;
            border: 1.5px solid #000;
            display: inline-block;
            margin-right: 8px;
            vertical-align: middle;
            text-align: center;
            line-height: 14px;
            font-weight: bold;
            font-size: 10pt;
        }

        /* Section Catatan SDM */
        .sdm-section {
            border-top: 1.5px solid #000;
            border-bottom: 1.5px solid #000;
        }
        .sdm-table {
            width: 100%;
            border-collapse: collapse;
        }
        .sdm-table td {
            padding: 8px 15px;
            vertical-align: top;
        }
        .sdm-left {
            width: 25%;
            font-style: italic;
            font-size: 9.5pt;
        }
        .sdm-center {
            width: 45%;
        }
        .sdm-right {
            width: 30%;
            border-left: 1.5px solid #000;
            text-align: center;
            font-size: 10pt;
            position: relative;
        }
        .sdm-line {
            width: 75%;
            margin: 85px auto 0 auto;
            border-bottom: 1px solid #000;
            padding-bottom: 2px;
            font-weight: bold;
            font-size: 9.5pt;
        }

        /* Tanda Tangan Section */
        .ttd-table {
            width: 100%;
            border-collapse: collapse;
        }
        .ttd-table th {
            font-weight: normal;
            font-size: 10.5pt;
            padding: 8px 0;
            text-align: center;
            width: 33.33%;
        }
        .ttd-table td {
            text-align: center;
            padding-top: 5px;
            padding-bottom: 8px;
            font-weight: bold;
        }
        .ttd-border-right {
            border-right: 1.5px solid #000;
        }
        .ttd-line {
            display: inline-block;
            width: 78%;
            border-bottom: 1px solid #000;
            padding-bottom: 2px;
        }
    </style>
</head>
<body>
    @php
        $usePdfPaths = !empty($isPdf);
        $logoSrc = $usePdfPaths ? public_path('images/iconfav.png') : asset('images/iconfav.png');

        $resolveSignature = function ($userModel) use ($usePdfPaths) {
            if (! $userModel || empty($userModel->signature)) {
                return null;
            }
            $storageFile = public_path('storage/' . $userModel->signature);
            if (! file_exists($storageFile)) {
                return null;
            }
            return $usePdfPaths ? $storageFile : asset('storage/' . $userModel->signature);
        };

        $applicantSigSrc = $resolveSignature($pengajuan->user);
        $approver1SigSrc = $resolveSignature($approverLevel1);
        $approver2SigSrc = $resolveSignature($approverLevel2);

        $jenisNama = strtolower($pengajuan->jenisCuti->name_cuti ?? '');
        $isIjinMeninggalkan = str_contains($jenisNama, 'meninggalkan pekerjaan');
        $isFamilyVisit = str_contains($jenisNama, 'family visit');
        $isMelahirkan = str_contains($jenisNama, 'melahirkan');
        $isCutiUmum = ! $isIjinMeninggalkan && ! $isFamilyVisit && ! $isMelahirkan;

        $sisaTahunLalu = $ringkasanSaldo['sisa_tahun_lalu'] ?? (int) ($pengajuan->user->sisa_cuti_tahun_lalu ?? 0);
        $sisaTahunBerjalan = $ringkasanSaldo['sisa_tahun_berjalan'] ?? (int) ($pengajuan->user->sisa_cuti_tahun_berjalan ?? 0);
        $totalSisaCuti = $ringkasanSaldo['total_sisa_cuti'] ?? ($sisaTahunLalu + $sisaTahunBerjalan);
        $cutiAkanDiambil = $ringkasanSaldo['cuti_akan_diambil'] ?? (int) $pengajuan->total_hari;
        $outstanding = $ringkasanSaldo['outstanding'] ?? max(0, $totalSisaCuti - $cutiAkanDiambil);
    @endphp

    @if(empty($isPdf))
        <div class="no-print-toolbar">
            <div>
                <strong>Formulir Cuti {{ $pengajuan->nomor_pengajuan }}</strong>
                <div style="font-size: 11px; color: #64748b;">
                    Silakan cetak formulir ini untuk ditandatangani atasan, lalu unggah hasil scan pada halaman detail.
                </div>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <a href="{{ route('cuti.show', $pengajuan) }}" class="toolbar-btn btn-light">Kembali</a>
                <a href="{{ route('cuti.pdf', $pengajuan) }}" target="_blank" class="toolbar-btn btn-dark">Export PDF</a>
                <button type="button" onclick="window.print()" class="toolbar-btn btn-primary">Cetak Form</button>
            </div>
        </div>
    @endif

    <div class="paper-sheet">
        <table class="header-table">
            <tr>
                <td class="company-name">PT.META ADHYA TIRTA UMBULAN</td>
                <td class="logo-container">
                    <img src="{{ $logoSrc }}" alt="META LOGO">
                </td>
            </tr>
        </table>

        <table class="main-box">
            <tr>
                <td colspan="3" class="title-row">FORMULIR PERMOHONAN CUTI/IJIN</td>
            </tr>

            <tr>
                <td colspan="3" style="padding: 0;">
                    <table class="form-table" style="width: 78%;">
                        <tr>
                            <td style="width: 26%;">Nama</td>
                            <td style="width: 3%;">:</td>
                            <td><span class="dots-line" style="width: 100%;">{{ $pengajuan->user->name }}</span></td>
                        </tr>
                        <tr>
                            <td>Bagian</td>
                            <td>:</td>
                            <td><span class="dots-line" style="width: 100%;">{{ $pengajuan->user->job_title ?? '-' }}</span></td>
                        </tr>
                        <tr>
                            <td>TMT Bekerja</td>
                            <td>:</td>
                            <td><span class="dots-line" style="width: 100%;">{{ $pengajuan->user->station->name ?? '-' }}</span></td>
                        </tr>
                    </table>
                </td>
            </tr>

            <tr>
                <td colspan="3" style="padding: 0 15px 15px 15px;">

                    {{-- 1. Ijin Meninggalkan Pekerjaan --}}
                    <div style="margin-bottom: 12px;">
                        <div>
                            <span class="checkbox-rect">@if($isIjinMeninggalkan) v @endif</span>
                            <span style="font-weight: bold;"><strong>Ijin Meninggalkan Pekerjaan</strong></span>
                        </div>
                        <table style="width: 100%; margin-left: 28px; font-size: 10.5pt;">
                            <tr>
                                <td style="width: 18%; padding: 2px 0;">Tanggal</td>
                                <td style="width: 2%;">:</td>
                                <td style="width: 30%;"><span class="dots-line" style="width: 90%;">@if($isIjinMeninggalkan) {{ \Carbon\Carbon::parse($pengajuan->tanggal_mulai)->format('d-m-Y') }} @endif</span></td>
                                <td style="width: 12%;">s.d tanggal</td>
                                <td><span class="dots-line" style="width: 90%;">@if($isIjinMeninggalkan) {{ \Carbon\Carbon::parse($pengajuan->tanggal_selesai)->format('d-m-Y') }} @endif</span></td>
                            </tr>
                            <tr>
                                <td style="padding: 2px 0;">Keperluan</td>
                                <td>:</td>
                                <td colspan="3">
                                    <span class="dots-line" style="width: 96%;">
                                        @if($isIjinMeninggalkan)
                                            @if($pengajuan->subCuti?->nama_sub_cuti)
                                                {{ $pengajuan->subCuti->nama_sub_cuti }} -
                                            @endif
                                            {{ $pengajuan->alasan_cuti ?: '-' }}
                                        @endif
                                    </span>
                                </td>
                            </tr>
                        </table>
                    </div>

                    {{-- 2. Cuti Family Visit --}}
                    <div style="margin-bottom: 12px;">
                        <div>
                            <span class="checkbox-rect">@if($isFamilyVisit) v @endif</span>
                            <span style="font-weight: bold;"><strong>Cuti Family Visit/ Penugasan Sementara per 3 bulan</strong></span>
                        </div>
                        <table style="width: 100%; margin-left: 28px; font-size: 10.5pt;">
                            <tr>
                                <td style="width: 18%; padding: 2px 0;">Mulai tanggal</td>
                                <td style="width: 2%;">:</td>
                                <td style="width: 30%;"><span class="dots-line" style="width: 90%;">@if($isFamilyVisit) {{ \Carbon\Carbon::parse($pengajuan->tanggal_mulai)->format('d-m-Y') }} @endif</span></td>
                                <td style="width: 12%;">s.d tanggal</td>
                                <td><span class="dots-line" style="width: 90%;">@if($isFamilyVisit) {{ \Carbon\Carbon::parse($pengajuan->tanggal_selesai)->format('d-m-Y') }} @endif</span></td>
                            </tr>
                        </table>
                    </div>

                    {{-- 3. Cuti Melahirkan --}}
                    <div style="margin-bottom: 12px;">
                        <div>
                            <span class="checkbox-rect">@if($isMelahirkan) v @endif</span>
                            <span style="font-weight: bold;"><strong>Cuti Melahirkan</strong></span>
                        </div>
                        <table style="width: 100%; margin-left: 28px; font-size: 10.5pt;">
                            <tr>
                                <td style="width: 18%; padding: 2px 0;">Mulai tanggal</td>
                                <td style="width: 2%;">:</td>
                                <td style="width: 30%;"><span class="dots-line" style="width: 90%;">@if($isMelahirkan) {{ \Carbon\Carbon::parse($pengajuan->tanggal_mulai)->format('d-m-Y') }} @endif</span></td>
                                <td style="width: 12%;">s.d tanggal</td>
                                <td><span class="dots-line" style="width: 90%;">@if($isMelahirkan) {{ \Carbon\Carbon::parse($pengajuan->tanggal_selesai)->format('d-m-Y') }} @endif</span></td>
                            </tr>
                        </table>
                    </div>

                    {{-- 4. Cuti --}}
                    <div>
                        <div>
                            <span class="checkbox-rect">@if($isCutiUmum) v @endif</span>
                            <span style="font-weight: bold;"><strong>Cuti</strong></span>
                        </div>
                        <table style="width: 100%; margin-left: 28px; font-size: 10.5pt;">
                            <tr>
                                <td style="width: 18%; padding: 2px 0;">Jatah cuti tahun</td>
                                <td style="width: 2%;">:</td>
                                <td colspan="3"><span class="dots-line" style="width: 35%;">@if($isCutiUmum) {{ \Carbon\Carbon::parse($pengajuan->tanggal_mulai)->format('Y') }} @endif</span></td>
                            </tr>
                            <tr>
                                <td style="padding: 2px 0;">Tunjangan Cuti</td>
                                <td>:</td>
                                <td colspan="3">
                                    <span class="checkbox-rect">@if($isCutiUmum && $pengajuan->tunjangan_cuti === true) v @endif</span> Ya &nbsp;&nbsp;&nbsp;&nbsp;
                                    <span class="checkbox-rect">@if($isCutiUmum && $pengajuan->tunjangan_cuti === false) v @endif</span> Tidak
                                </td>
                            </tr>
                            <tr>
                                <td style="padding: 2px 0;">Mulai cuti</td>
                                <td>:</td>
                                <td style="width: 30%;"><span class="dots-line" style="width: 90%;">@if($isCutiUmum) {{ \Carbon\Carbon::parse($pengajuan->tanggal_mulai)->format('d-m-Y') }} @endif</span></td>
                                <td style="width: 12%;">s.d tanggal</td>
                                <td><span class="dots-line" style="width: 90%;">@if($isCutiUmum) {{ \Carbon\Carbon::parse($pengajuan->tanggal_selesai)->format('d-m-Y') }} @endif</span></td>
                            </tr>
                            <tr>
                                <td style="padding: 2px 0;">Keperluan</td>
                                <td>:</td>
                                <td colspan="3">
                                    <span class="dots-line" style="width: 96%;">
                                        @if($isCutiUmum)
                                            @if($pengajuan->subCuti?->nama_sub_cuti)
                                                ({{ $pengajuan->subCuti->nama_sub_cuti }})
                                            @endif
                                            {{ $pengajuan->alasan_cuti }}
                                        @endif
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="5" style="padding-top: 14px; text-align: right; padding-right: 25px;">
                                    Email yang bisa dihubungi : <span class="dots-line" style="width: 45%; display: inline-block; text-align: left;">{{ $pengajuan->user->email }}</span>
                                </td>
                            </tr>
                        </table>
                    </div>

                </td>
            </tr>

            {{-- Bagian (diisi oleh bagian SDM) Catatan --}}
            <tr class="sdm-section">
                <td colspan="3" style="padding: 0;">
                    <table class="sdm-table">
                        <tr>
                            <td class="sdm-left">
                                (diisi oleh bagian SDM)<br><strong>Catatan</strong>
                            </td>
                            <td class="sdm-center">
                                <table style="width: 100%; font-size: 10pt; border-collapse: collapse;">
                                    <tr>
                                        <td style="padding: 2px 0; width: 55%;">Sisa Cuti Tahun Lalu</td>
                                        <td style="width: 5%;">:</td>
                                        <td><span class="dots-line" style="width: 60px; text-align:center; font-weight:bold;">{{ $sisaTahunLalu }}</span> hari</td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 2px 0;">Sisa Cuti Tahun Berjalan</td>
                                        <td>:</td>
                                        <td><span class="dots-line" style="width: 60px; text-align:center; font-weight:bold;">{{ $sisaTahunBerjalan }}</span> hari</td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 2px 0;">Total Sisa Cuti</td>
                                        <td>:</td>
                                        <td><span class="dots-line" style="width: 60px; text-align:center; font-weight:bold;">{{ $totalSisaCuti }}</span> hari</td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 2px 0;">Cuti yang Akan Diambil</td>
                                        <td>:</td>
                                        <td><span class="dots-line" style="width: 60px; text-align:center; font-weight:bold;">{{ $cutiAkanDiambil }}</span> hari</td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 2px 0;">Outstanding</td>
                                        <td>:</td>
                                        <td><span class="dots-line" style="width: 60px; text-align:center; font-weight:bold;">{{ $outstanding }}</span> hari</td>
                                    </tr>
                                </table>
                            </td>
                            <td class="sdm-right">
                                Bag. SDM
                                <div class="sdm-line">
                                    {{ $pengajuan->hrdValidator->name ?? '' }}
                                </div>
                                @if($pengajuan->hrd_approved_at)
                                    <div style="font-size: 8.5pt; margin-top: 3px;">
                                        Tgl: {{ $pengajuan->hrd_approved_at->format('d-m-Y') }}
                                    </div>
                                @endif
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>

            {{-- Blok Tanda Tangan --}}
            <tr class="ttd-section">
                <td colspan="3" style="padding: 0;">
                    <table class="ttd-table">
                        <thead>
                            <tr style="border-bottom: 1.5px solid #000;">
                                <th class="ttd-border-right">Diajukan oleh :</th>
                                <th class="ttd-border-right">Menyetujui :</th>
                                <th>Mengetahui :</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                {{-- 1. Pemohon --}}
                                <td class="ttd-border-right">
                                    <div style="height: 58px; text-align: center; vertical-align: middle;">
                                        @if($applicantSigSrc)
                                            <img src="{{ $applicantSigSrc }}" style="max-height: 52px; max-width: 110px; object-fit: contain;" alt="TTD Pemohon">
                                        @endif
                                    </div>
                                    <span class="ttd-line">{{ $pengajuan->user->name }}</span>
                                    <div style="font-weight: normal; font-size: 9.5pt; margin-top: 4px;">
                                        {{ $pengajuan->user->job_title ?? ($pengajuan->user->role->role_name ?? 'Karyawan') }}
                                    </div>
                                </td>

                                {{-- 2. Menyetujui (Atasan Level 1) --}}
                                <td class="ttd-border-right">
                                    <div style="height: 58px; text-align: center; vertical-align: middle;">
                                        @if($approver1SigSrc)
                                            <img src="{{ $approver1SigSrc }}" style="max-height: 52px; max-width: 110px; object-fit: contain;" alt="TTD Atasan">
                                        @endif
                                    </div>
                                    <span class="ttd-line">{{ $approverLevel1->name ?? 'Atasan Langsung' }}</span>
                                    <div style="font-weight: normal; font-size: 9.5pt; margin-top: 4px;">
                                        {{ $approverLevel1?->job_title ?? ($approverLevel1?->role?->role_name ?? 'Atasan Langsung') }}
                                    </div>
                                </td>

                                {{-- 3. Mengetahui (Atasan Level 2) --}}
                                <td>
                                    <div style="height: 58px; text-align: center; vertical-align: middle;">
                                        @if($approver2SigSrc)
                                            <img src="{{ $approver2SigSrc }}" style="max-height: 52px; max-width: 110px; object-fit: contain;" alt="TTD Manager">
                                        @endif
                                    </div>
                                    <span class="ttd-line">{{ $approverLevel2->name ?? 'Manager / Pimpinan' }}</span>
                                    <div style="font-weight: normal; font-size: 9.5pt; margin-top: 4px;">
                                        {{ $approverLevel2?->job_title ?? ($approverLevel2?->role?->role_name ?? 'Manager') }}
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
