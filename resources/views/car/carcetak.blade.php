<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cash Advance Request - {{ $car->nomor_pengajuan }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/iconfav.png') }}">
    <style>
        @page {
            size: a4 portrait;
            margin: 15mm 14mm;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10.5px;
            color: #1e293b;
            line-height: 1.4;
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
        .btn-primary { background: #0d9488; color: #ffffff; }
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
            margin-bottom: 12px;
        }
        .header-table td {
            vertical-align: top;
            border: 1px solid #000;
            padding: 5px 7px;
        }
        .title-main {
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
            margin: 0;
        }
        .title-sub {
            font-size: 9px;
            text-align: center;
            letter-spacing: 0.4px;
            margin-top: 2px;
        }
        .info-label {
            font-weight: bold;
            width: 22%;
            background-color: #f8fafc;
        }
        .info-value {
            width: 28%;
        }
        .content-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .content-table th {
            background-color: #f1f5f9;
            border: 1px solid #000;
            font-weight: bold;
            text-align: center;
            padding: 6px 5px;
        }
        .content-table td {
            border: 1px solid #000;
            padding: 5px 6px;
            vertical-align: middle;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .approval-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
        }
        .approval-table td {
            border: 1px solid #000;
            width: 25%;
            text-align: center;
            vertical-align: top;
            padding: 4px;
            font-size: 9.5px;
        }
        .approval-title {
            font-weight: bold;
            background-color: #f8fafc;
            border-bottom: 1px solid #000;
            padding: 4px 0;
        }
        .signature-space {
            height: 60px;
        }
        .signer-name {
            font-weight: bold;
            text-decoration: underline;
        }
        .footer-terms {
            margin-top: 14px;
            font-size: 9px;
            color: #334155;
            border-top: 1px dashed #64748b;
            padding-top: 6px;
        }
        .footer-terms h4 {
            margin: 0 0 3px 0;
            font-size: 9.5px;
            text-transform: uppercase;
        }
        .footer-terms ol {
            margin: 0;
            padding-left: 15px;
        }
        .footer-terms li { margin-bottom: 1.5px; }
        .hrd-note {
            margin-top: 10px;
            border: 1px solid #000;
            padding: 5px 8px;
            font-size: 9.5px;
            background: #f8fafc;
        }
    </style>
</head>
<body>
@php
    $usePdfPaths = !empty($isPdf);
    $logoFile = file_exists(public_path('images/logo.png')) ? 'images/logo.png' : 'images/iconfav.png';
    $logoSrc = $usePdfPaths ? public_path($logoFile) : asset($logoFile);
    $priorityLower = strtolower((string) ($car->priority ?? ''));
    $priorityColor = match (true) {
        str_contains($priorityLower, 'emergency'), str_contains($priorityLower, 'critical') => '#dc2626',
        str_contains($priorityLower, 'urgent'), str_contains($priorityLower, 'high') => '#d97706',
        default => '#0f172a',
    };
    $totalRows = max(1, $car->details->count());
@endphp

@if(empty($isPdf))
    <div class="no-print-toolbar">
        <div>
            <strong>Formulir CAR {{ $car->nomor_pengajuan }}</strong>
            <div style="font-size: 11px; color: #64748b;">
                Cetak formulir ini untuk ditandatangani pimpinan terkait, lalu unggah hasil scan pada halaman detail.
            </div>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="{{ route('car.show', $car) }}" class="toolbar-btn btn-light">Kembali</a>
            <a href="{{ route('car.pdf', $car) }}" target="_blank" class="toolbar-btn btn-dark">Export PDF</a>
            <button type="button" onclick="window.print()" class="toolbar-btn btn-primary">Cetak Form</button>
        </div>
    </div>
@endif

<div class="paper-sheet">
    <table class="header-table">
        <tr>
            <td rowspan="2" style="width: 22%; vertical-align: middle; text-align: center;">
                <img src="{{ $logoSrc }}" alt="Logo PT META" style="max-width: 100%; max-height: 48px; object-fit: contain;">
            </td>
            <td rowspan="2" style="width: 43%; vertical-align: middle;">
                <h1 class="title-main">Cash Advance Request</h1>
                <div class="title-sub">PT. META ADHYA TIRTA UMBULAN</div>
            </td>
            <td style="width: 35%;">
                <strong>Priority:</strong>
                <span style="color: {{ $priorityColor }}; font-weight: bold;">{{ $car->priority ?? 'Normal' }}</span>
            </td>
        </tr>
        <tr>
            <td>
                <strong>Number:</strong> {{ $car->nomor_pengajuan }}
            </td>
        </tr>
    </table>

    <table class="header-table" style="margin-top: -8px;">
        <tr>
            <td class="info-label">Date</td>
            <td class="info-value">{{ $car->tanggal_pengajuan->format('d-M-y') }}</td>
            <td class="info-label">Requester Name</td>
            <td class="info-value">{{ $car->user->name ?? '-' }}</td>
        </tr>
        <tr>
            <td class="info-label">Unit / Station</td>
            <td class="info-value">{{ $car->user->station->name ?? 'PT META Umbulan' }}</td>
            <td class="info-label">Title / Jabatan</td>
            <td class="info-value">{{ $car->user->display_job_title ?: ($car->user->role->role_name ?? 'Karyawan') }}</td>
        </tr>
    </table>

    <p class="font-bold" style="margin: 6px 0 4px 0;">Requested Cash Advance:</p>

    <table class="content-table">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 34%;">Description of Purchase</th>
                <th style="width: 12%;">Quantity</th>
                <th style="width: 14%;">Price</th>
                <th style="width: 11%;">Ongkir</th>
                <th style="width: 14%;">Total Price</th>
                <th style="width: 10%;">Note</th>
            </tr>
        </thead>
        <tbody>
            @foreach($car->details as $index => $detail)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $detail->nama_barang }}</td>
                    <td class="text-center">{{ $detail->jumlah }} {{ $detail->satuan }}</td>
                    <td class="text-right">Rp{{ number_format((float) $detail->estimasi_harga, 0, ',', '.') }}</td>
                    <td class="text-right">
                        @if((float) $detail->ongkir > 0)
                            Rp{{ number_format((float) $detail->ongkir, 0, ',', '.') }}
                        @else
                            -
                        @endif
                    </td>
                    <td class="text-right font-bold">Rp{{ number_format((float) $detail->total_harga, 0, ',', '.') }}</td>
                    @if($loop->first)
                        <td rowspan="{{ $totalRows }}" style="vertical-align: top; font-size: 9px;">
                            {{ $car->alasan_pembelian }}
                        </td>
                    @endif
                </tr>
            @endforeach

            <tr>
                <td colspan="5" class="text-right font-bold" style="background-color: #f1f5f9;">Grand Total</td>
                <td class="text-right font-bold" style="background-color: #f1f5f9; color: #000;">
                    Rp{{ number_format($car->grand_total, 0, ',', '.') }}
                </td>
                <td style="background-color: #f1f5f9;"></td>
            </tr>
        </tbody>
    </table>

    <table class="header-table" style="margin-top: 4px;">
        <tr>
            <td style="width: 22%; font-weight: bold;">Receiving Account</td>
            <td style="font-weight: 600;">{{ $car->receiving_account ?? '-' }}</td>
        </tr>
        <tr>
            <td style="font-weight: bold;">Note &amp; Explanation</td>
            <td>{{ $car->note_explanation ?: ($car->alasan_pembelian ?: '-') }}</td>
        </tr>
    </table>

    <table class="approval-table">
        <tr>
            <td>
                <div class="approval-title">Requested By</div>
                <div style="font-size: 8.5px; margin-top: 2px; color: #64748b;">Pemohon</div>
                <div class="signature-space"></div>
                <div class="signer-name">{{ $car->user->name ?? '-' }}</div>
                <div>{{ $car->user->display_job_title ?: 'Karyawan' }}</div>
            </td>
            <td>
                <div class="approval-title">Checked By</div>
                <div style="font-size: 8.5px; margin-top: 2px; color: #64748b;">Atasan / Pimpinan Unit</div>
                <div class="signature-space"></div>
                <div class="signer-name">...........................</div>
                <div>Pimpinan Unit</div>
            </td>
            <td>
                <div class="approval-title">Checked &amp; Proceed By</div>
                <div style="font-size: 8.5px; margin-top: 2px; color: #64748b;">Manager / Finance</div>
                <div class="signature-space"></div>
                <div class="signer-name">...........................</div>
                <div>Manager Terkait</div>
            </td>
            <td>
                <div class="approval-title">Approved By</div>
                <div style="font-size: 8.5px; margin-top: 2px; color: #64748b;">Director / Pimpinan</div>
                <div class="signature-space"></div>
                <div class="signer-name">...........................</div>
                <div>Pimpinan Berwenang</div>
            </td>
        </tr>
    </table>

    @if($car->hrd_approved_at)
        <div class="hrd-note">
            <strong>Verifikasi Staff HRD / SDM:</strong>
            Disetujui oleh {{ $car->hrdValidator->name ?? 'Staff HRD' }} pada {{ $car->hrd_approved_at->format('d-m-Y H:i') }} WIB.
            @if($car->catatan_hrd)
                Catatan: {{ $car->catatan_hrd }}
            @endif
        </div>
    @endif

    <div class="footer-terms">
        <h4>Syarat &amp; Ketentuan:</h4>
        <ol>
            <li>Requester wajib mempertanggungjawabkan penggunaan C.A.R dengan menyerahkan Laporan penggunaan C.A.R dilengkapi bukti pembayaran/penyerahan dana.</li>
            <li>Requester wajib mengembalikan ke Perusahaan jika realisasi penggunaan dana lebih kecil dari dana C.A.R yang telah diterima.</li>
            <li>Requester harus mengajukan C.A.R tambahan jika realisasi penggunaan dana lebih besar dari dana C.A.R yang telah diterima.</li>
        </ol>
    </div>

    @php
        $attachments = $car->details->filter(fn ($d) => !empty($d->dokumen_nota_path));
    @endphp
    @if($attachments->isNotEmpty())
        <div style="page-break-before: always; margin-top: 18px;">
            <h3 style="font-size: 12px; font-weight: bold; border-bottom: 2px solid #334155; padding-bottom: 4px; margin-bottom: 12px;">
                LAMPIRAN DOKUMEN PENDUKUNG / NOTA ({{ $car->nomor_pengajuan }})
            </h3>
            @foreach($attachments as $idx => $detail)
                @php
                    $ext = strtolower(pathinfo((string) $detail->dokumen_nota_path, PATHINFO_EXTENSION));
                    $disk = \Illuminate\Support\Facades\Storage::disk('public');
                    $exists = $disk->exists($detail->dokumen_nota_path);
                    $imgSrc = $exists
                        ? ($usePdfPaths ? $disk->path($detail->dokumen_nota_path) : route('car.download-item-doc', ['car' => $car, 'detail' => $detail]))
                        : null;
                @endphp
                @if($exists)
                    <div style="page-break-inside: avoid; margin-bottom: 14px; padding: 10px; border: 1px solid #cbd5e1;">
                        <div style="font-size: 10.5px; font-weight: bold; margin-bottom: 6px;">
                            {{ $idx + 1 }}. {{ $detail->nama_barang }} ({{ $detail->jumlah }} {{ $detail->satuan }} | Rp{{ number_format((float) $detail->total_harga, 0, ',', '.') }})
                        </div>
                        @if(in_array($ext, ['jpg', 'jpeg', 'png'], true) && $imgSrc)
                            <div class="text-center">
                                <img src="{{ $imgSrc }}" style="max-width: 100%; max-height: 360px; object-fit: contain;" alt="Lampiran Item">
                            </div>
                        @else
                            <div style="padding: 10px; background: #f8fafc; font-size: 10px;">
                                Dokumen PDF terlampir pada sistem: {{ $detail->dokumen_nota_original_name ?? basename($detail->dokumen_nota_path) }}
                            </div>
                        @endif
                    </div>
                @endif
            @endforeach
        </div>
    @endif
</div>
</body>
</html>
