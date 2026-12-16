<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Procurement extends Model
{
    use HasFactory;

    public const TYPE_CAR = 'CAR';
    public const TYPE_MPR = 'MPR';

    public const PRIORITY_NORMAL = 'Normal';
    public const PRIORITY_URGENT = 'Urgent';
    public const PRIORITY_EMERGENCY = 'Emergency';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_MENUNGGU_UPLOAD_TTD = 'menunggu_upload_ttd';
    public const STATUS_MENUNGGU_APPROVAL_HRD = 'menunggu_approval_hrd';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $table = 'procurements';

    protected $fillable = [
        'tipe',
        'nomor_pengajuan',
        'user_id',
        'tanggal_pengajuan',
        'priority',
        'alasan_pembelian',
        'note_explanation',
        'receiving_account',
        'department',
        'delivery_point',
        'latest_mpr_date',
        'keperluan_urgensi',
        'dokumen_pendukung_path',
        'dokumen_pendukung_original_name',
        'status',
        'scan_dokumen_path',
        'scan_dokumen_original_name',
        'scan_uploaded_at',
        'submitted_to_hrd_at',
        'ttd_pimpinan_verified',
        'hrd_validator_id',
        'hrd_approved_at',
        'hrd_rejected_at',
        'catatan_hrd',
        'catatan_penolakan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pengajuan' => 'date',
            'latest_mpr_date' => 'date',
            'scan_uploaded_at' => 'datetime',
            'submitted_to_hrd_at' => 'datetime',
            'ttd_pimpinan_verified' => 'boolean',
            'hrd_approved_at' => 'datetime',
            'hrd_rejected_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function hrdValidator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hrd_validator_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(ProcurementDetail::class, 'procurement_id')->orderBy('id');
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
     * Atribut berkas scan lama yang dibersihkan saat formulir ditolak direvisi ulang.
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

    public function canBeReviewedByHrd(): bool
    {
        return $this->status === self::STATUS_MENUNGGU_APPROVAL_HRD;
    }

    public function getIsCarAttribute(): bool
    {
        return $this->tipe === self::TYPE_CAR;
    }

    public function getGrandTotalAttribute(): float
    {
        return (float) $this->details->sum('total_harga');
    }

    public function getTotalOngkirAttribute(): float
    {
        return (float) $this->details->sum('ongkir');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_MENUNGGU_UPLOAD_TTD => 'Menunggu Upload TTD Pimpinan',
            self::STATUS_MENUNGGU_APPROVAL_HRD => 'Menunggu Approval HRD',
            self::STATUS_APPROVED => 'Disetujui HRD',
            self::STATUS_REJECTED => 'Ditolak HRD',
            default => ucfirst(str_replace('_', ' ', (string) $this->status)),
        };
    }

    public function getTypeDisplayNameAttribute(): string
    {
        return $this->tipe === self::TYPE_CAR
            ? 'CAR (Cash Advance Request)'
            : 'MPR (Material/Service Procurement Request)';
    }
}
