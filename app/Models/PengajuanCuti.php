<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengajuanCuti extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_MENUNGGU_UPLOAD_TTD = 'menunggu_upload_ttd';
    public const STATUS_MENUNGGU_APPROVAL_HRD = 'menunggu_approval_hrd';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $table = 'pengajuan_cutis';

    protected $fillable = [
        'nomor_pengajuan',
        'user_id',
        'jenis_cuti_id',
        'sub_cuti_id',
        'tanggal_mulai',
        'tanggal_selesai',
        'total_hari',
        'tunjangan_cuti',
        'alasan_cuti',
        'no_telp',
        'status',
        'scan_dokumen_path',
        'scan_dokumen_original_name',
        'scan_uploaded_at',
        'submitted_to_hrd_at',
        'ttd_atasan_verified',
        'hrd_validator_id',
        'hrd_approved_at',
        'hrd_rejected_at',
        'catatan_hrd',
        'catatan_penolakan',
        'is_saldo_deducted',
        'saldo_tahun_lalu_snapshot',
        'saldo_tahun_berjalan_snapshot',
        'outstanding_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'total_hari' => 'integer',
            'tunjangan_cuti' => 'boolean',
            'scan_uploaded_at' => 'datetime',
            'submitted_to_hrd_at' => 'datetime',
            'ttd_atasan_verified' => 'boolean',
            'hrd_approved_at' => 'datetime',
            'hrd_rejected_at' => 'datetime',
            'is_saldo_deducted' => 'boolean',
            'saldo_tahun_lalu_snapshot' => 'integer',
            'saldo_tahun_berjalan_snapshot' => 'integer',
            'outstanding_snapshot' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function jenisCuti(): BelongsTo
    {
        return $this->belongsTo(JenisCuti::class, 'jenis_cuti_id');
    }

    public function subCuti(): BelongsTo
    {
        return $this->belongsTo(SubCuti::class, 'sub_cuti_id');
    }

    public function hrdValidator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hrd_validator_id');
    }

    public function apakahMemotongSaldo(): bool
    {
        if ($this->subCuti && ! is_null($this->subCuti->memotong_saldo)) {
            return (bool) $this->subCuti->memotong_saldo;
        }

        return (bool) ($this->jenisCuti?->memotong_saldo ?? false);
    }

    public function canEdit(): bool
    {
        return in_array($this->status, [
            self::STATUS_DRAFT,
            self::STATUS_MENUNGGU_UPLOAD_TTD,
            self::STATUS_REJECTED,
        ], true);
    }

    /**
     * Atribut berkas scan lama yang dibersihkan saat pengajuan cuti ditolak direvisi ulang.
     *
     * @return array<string, mixed>
     */
    public function scanResetAttributes(): array
    {
        return [
            'scan_dokumen_path' => null,
            'scan_dokumen_original_name' => null,
            'scan_uploaded_at' => null,
        ];
    }

    public function canUploadScan(): bool
    {
        return in_array($this->status, [
            self::STATUS_DRAFT,
            self::STATUS_MENUNGGU_UPLOAD_TTD,
            self::STATUS_REJECTED,
        ], true);
    }

    public function canPrint(): bool
    {
        return true;
    }

    public function canBeReviewedByHrd(): bool
    {
        return $this->status === self::STATUS_MENUNGGU_APPROVAL_HRD;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_MENUNGGU_UPLOAD_TTD => 'Menunggu Upload TTD Atasan',
            self::STATUS_MENUNGGU_APPROVAL_HRD => 'Menunggu Approval HRD',
            self::STATUS_APPROVED => 'Disetujui HRD',
            self::STATUS_REJECTED => 'Ditolak HRD',
            default => ucfirst(str_replace('_', ' ', (string) $this->status)),
        };
    }

    public static function generateNomorPengajuan(): string
    {
        $prefix = 'CUTI-' . now()->format('Ym') . '-';
        $latest = static::where('nomor_pengajuan', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('nomor_pengajuan');

        $nextNumber = 1;
        if ($latest) {
            $suffix = (int) substr($latest, strlen($prefix));
            $nextNumber = $suffix + 1;
        }

        return $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
