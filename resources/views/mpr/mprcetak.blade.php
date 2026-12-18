<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Material/Service Procurement Request - {{ $mpr->nomor_pengajuan }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/iconfav.png') }}">
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 15mm;
        }
        body {
            font-family: 'Helvetica', Arial, sans-serif;
            font-size: 9.5pt;
            line-height: 1.3;
            color: #000;
            margin: 0;
            padding: 0;
            background: {{ !empty($isPdf) ? '#ffffff' : '#f1f5f9' }};
        }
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
        .btn-primary { background: #4f46e5; color: #ffffff; }
        .btn-dark { background: #0f172a; color: #ffffff; }
        .btn-light { background: #f8fafc; color: #334155; border-color: #cbd5e1; }
        .paper-sheet {
            @if(empty($isPdf))
            max-width: 794px;
            margin: 14px auto 28px auto;
            background: #ffffff;
            padding: 26px 32px;
            box-shadow: 0 8px 28px rgba(15, 23, 42, 0.1);
            @endif
        }
        @media print {
            body { background: #ffffff !important; }
            .no-print-toolbar { display: none !important; }
            .paper-sheet { max-width: none !important; margin: 0 !important; padding: 0 !important; box-shadow: none !important; }
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .header-table td {
            vertical-align: middle;
            border: none;
            padding: 0;
        }
        .doc-title {
            font-size: 13.5pt;
            font-weight: bold;
            text-align: center;
            letter-spacing: 0.3px;
        }
        .doc-sub {
            font-size: 8.5pt;
            text-align: center;
            margin-top: 2px;
            letter-spacing: 0.4px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 9.5pt;
        }
        .meta-table td {
            border: none;
            padding: 2.5px 0;
            vertical-align: top;
        }
        .section-title {
            text-align: center;
            font-weight: bold;
            font-size: 10.5pt;
            margin-bottom: 6px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #000;
        }
        .items-table th {
            border: 1px solid #000;
            font-size: 9.5pt;
            font-weight: bold;
            text-align: center;
            padding: 6px 4px;
            background: #f8fafc;
        }
        .items-table td {
            border: 1px solid #000;
            padding: 6px 8px;
            vertical-align: top;
            font-size: 9.5pt;
        }
        .delivery-point {
            margin-top: 10px;
            margin-bottom: 8px;
            font-size: 9.5pt;
        }
        .note-box {
            border: 1px solid #000;
            padding: 6px 10px;
            font-size: 9pt;
            margin-bottom: 14px;
            line-height: 1.35;
        }
        .signature-table {
            width: 100%;
            border: 1px solid #000;
            border-collapse: collapse;
        }
        .signature-table td { vertical-align: top; }
        .sub-header {
            font-size: 8.5pt;
            font-weight: bold;
            margin-bottom: 4px;
        }
        .role-title {
            font-size: 8.5pt;
            margin-bottom: 2px;
        }
        .signer-name {
            font-size: 8.5pt;
            white-space: nowrap;
        }
        .sig-space {
            height: 48px;
        }
        .hrd-note {
            margin-top: 10px;
            border: 1px solid #000;
            padding: 5px 8px;
            font-size: 8.5pt;
            background: #f8fafc;
        }
    </style>
</head>
<body>
@php
    $usePdfPaths = !empty($isPdf);
    $logoFile = file_exists(public_path('images/logo.png')) ? 'images/logo.png' : 'images/iconfav.png';
    $logoSrc = $usePdfPaths ? public_path($logoFile) : asset($logoFile);
    $requesterTitle = $mpr->user->display_job_title ?: ($mpr->user->role->role_name ?? 'Karyawan');
    $lines = preg_split('/\r\n|\r|\n/', trim((string) $mpr->keperluan_urgensi)) ?: [];
    $fillerHeight = max(0, 180 - ($mpr->details->count() * 40));
@endphp

@if(empty($isPdf))
    <div class="no-print-toolbar">
        <div>
            <strong>Formulir MPR {{ $mpr->nomor_pengajuan }}</strong>
            <div style="font-size: 11px; color: #64748b;">
                Cetak formulir ini untuk ditandatangani pimpinan terkait, lalu unggah hasil scan pada halaman detail.
            </div>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="{{ route('mpr.show', $mpr) }}" class="toolbar-btn btn-light">Kembali</a>
            <a href="{{ route('mpr.pdf', $mpr) }}" target="_blank" class="toolbar-btn btn-dark">Export PDF</a>
            <button type="button" onclick="window.print()" class="toolbar-btn btn-primary">Cetak Form</button>
        </div>
    </div>
@endif

<div class="paper-sheet">
    <table class="header-table">
        <tr>
            <td style="width: 82%; text-align: center; padding-left: 18%;">
                <div class="doc-title">Material/Service Procurement Request</div>
                <div class="doc-sub">PT. META ADHYA TIRTA UMBULAN</div>
            </td>
            <td style="width: 18%; text-align: right;">
                <img src="{{ $logoSrc }}" style="height: 52px; width: auto;" alt="PT META">
            </td>
        </tr>
    </table>

    <table class="meta-table">
        <tr>
            <td style="width: 17%;">Number</td>
            <td style="width: 3%;">:</td>
            <td style="width: 44%;">{{ $mpr->nomor_pengajuan }}</td>
            <td style="width: 12%;">Priority</td>
            <td style="width: 3%;">:</td>
            <td style="width: 21%; font-weight: bold;">{{ $mpr->priority ?? 'Normal' }}</td>
        </tr>
        <tr>
            <td>Date</td>
            <td>:</td>
            <td>{{ $mpr->tanggal_pengajuan->format('d-M-y') }}</td>
            <td></td>
            <td></td>
            <td></td>
        </tr>
        <tr>
            <td>Requester Name</td>
            <td>:</td>
            <td>{{ $mpr->user->name ?? '-' }}</td>
            <td>Title</td>
            <td>:</td>
            <td>{{ $requesterTitle }}</td>
        </tr>
        <tr>
            <td>Department</td>
            <td>:</td>
            <td>{{ $departmentName }}</td>
            <td></td>
            <td></td>
            <td></td>
        </tr>
    </table>

    <div class="section-title">Requested Material/Service</div>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 6%;">No</th>
                <th style="width: 32%;">Item</th>
                <th style="width: 44%;">Description/Specification/Part<br>number</th>
                <th style="width: 18%;">Quantity</th>
            </tr>
        </thead>
        <tbody>
            @foreach($mpr->details as $index => $item)
                <tr>
                    <td style="text-align: center;">{{ $index + 1 }}</td>
                    <td>{{ $item->nama_barang }}</td>
                    <td>{{ $item->keterangan_item ?: '-' }}</td>
                    <td style="text-align: center;">{{ $item->jumlah }} {{ $item->satuan }}</td>
                </tr>
            @endforeach

            @if($fillerHeight > 0)
                <tr>
                    <td style="height: {{ $fillerHeight }}px;"></td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="delivery-point">
        <strong>Delivery Point</strong> &nbsp;&nbsp;&nbsp; : &nbsp;&nbsp; {{ $deliveryPoint }}
    </div>

    <div class="note-box">
        <div style="font-weight: bold; margin-bottom: 2px;">Note &amp; Explanation :</div>
        @foreach($lines as $line)
            @if(trim($line) !== '')
                <div>{{ str_starts_with(trim($line), '-') ? trim($line) : '- ' . trim($line) }}</div>
            @endif
        @endforeach
        @if(!empty($latestMprDate))
            <div>- latest MPR Issued date : {{ $latestMprDate }}</div>
        @endif
    </div>

    <table class="signature-table">
        <tr>
            <td style="width: 55%; border-right: 1px solid #000; border-bottom: 1px solid #000; padding: 4px 8px 6px 8px;">
                <div class="sub-header">Requested By</div>
                <table style="width: 100%; border: none; border-collapse: collapse;">
                    <tr>
                        <td style="width: 48%; text-align: center; border: none; padding: 0;">
                            <div class="role-title">Requester</div>
                            <div class="sig-space"></div>
                            <div class="signer-name">( {{ $mpr->user->name ?? 'Requester' }} )</div>
                        </td>
                        <td style="width: 4%; border: none;"></td>
                        <td style="width: 48%; text-align: center; border: none; padding: 0;">
                            <div class="role-title">Operation Manager / Pimpinan Unit</div>
                            <div class="sig-space"></div>
                            <div class="signer-name">( ........................... )</div>
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width: 45%; border-bottom: 1px solid #000; padding: 4px 8px 6px 8px;">
                <div class="sub-header">Checked &amp; Proceed By</div>
                <div style="text-align: center;">
                    <div class="role-title">Procurement</div>
                    <div class="sig-space"></div>
                    <div class="signer-name">( ........................... )</div>
                </div>
            </td>
        </tr>
        <tr>
            <td colspan="2" style="padding: 4px 8px 6px 8px;">
                <div class="sub-header">Approved By</div>
                <table style="width: 100%; border: none; border-collapse: collapse;">
                    <tr>
                        <td style="width: 48%; text-align: center; border: none; padding: 0;">
                            <div class="role-title">Director</div>
                            <div class="sig-space"></div>
                            <div class="signer-name">( ........................... )</div>
                        </td>
                        <td style="width: 4%; border: none;"></td>
                        <td style="width: 48%; text-align: center; border: none; padding: 0;">
                            <div class="role-title">Director / President Director</div>
                            <div class="sig-space"></div>
                            <div class="signer-name">( ........................... )</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @if($mpr->hrd_approved_at)
        <div class="hrd-note">
            <strong>Verifikasi Staff HRD / SDM:</strong>
            Disetujui oleh {{ $mpr->hrdValidator->name ?? 'Staff HRD' }} pada {{ $mpr->hrd_approved_at->format('d-m-Y H:i') }} WIB.
            @if($mpr->catatan_hrd)
                Catatan: {{ $mpr->catatan_hrd }}
            @endif
        </div>
    @endif

    @if($mpr->dokumen_pendukung_path)
        @php
            $disk = \Illuminate\Support\Facades\Storage::disk('public');
            $exists = $disk->exists($mpr->dokumen_pendukung_path);
            $ext = strtolower(pathinfo((string) $mpr->dokumen_pendukung_path, PATHINFO_EXTENSION));
            $imgSrc = $exists
                ? ($usePdfPaths ? $disk->path($mpr->dokumen_pendukung_path) : route('mpr.download-doc', $mpr))
                : null;
        @endphp
        @if($exists)
            <div style="page-break-before: always; margin-top: 15px;">
                <div style="font-size: 10pt; font-weight: bold; border-bottom: 2px solid #000; padding-bottom: 5px; margin-bottom: 12px;">
                    LAMPIRAN DOKUMEN PENDUKUNG MPR ({{ $mpr->nomor_pengajuan }})
                </div>
                @if(in_array($ext, ['jpg', 'jpeg', 'png'], true) && $imgSrc)
                    <div style="text-align: center; padding: 8px;">
                        <img src="{{ $imgSrc }}" style="max-width: 100%; max-height: 500px; object-fit: contain;" alt="Lampiran MPR">
                    </div>
                @else
                    <div style="text-align: center; padding: 14px; background: #f8fafc; border: 1px solid #cbd5e1;">
                        Berkas dokumen pendukung PDF: <strong>{{ $mpr->dokumen_pendukung_original_name ?? basename($mpr->dokumen_pendukung_path) }}</strong>
                    </div>
                @endif
            </div>
        @endif
    @endif
</div>
</body>
</html>
