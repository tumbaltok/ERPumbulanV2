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

    public const STATUS_MENUNGGU_PENCAIRAN_FINANCE = 'menunggu_pencairan_finance';

    public const STATUS_DICAIRKAN = 'dicairkan';

    public const STATUS_MENUNGGU_APPROVAL_PROCUREMENT = 'menunggu_approval_procurement';

    public const STATUS_DIPROSES_PROCUREMENT = 'diproses_procurement';

    public const STATUS_SUDAH_PO = 'sudah_po';

    public const STATUS_SELESAI = 'selesai';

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
        'known_by_id',
        'known_at',
        'known_note',
        'assigned_finance_id',
        'finance_validator_id',
        'finance_disbursed_at',
        'finance_note',
        'bukti_transfer_path',
        'bukti_transfer_original_name',
        'procurement_validator_id',
        'procurement_processed_at',
        'po_number',
        'po_issued_at',
        'mpr_completed_at',
        'procurement_note',
    ];

    /**
     * @return array<string, string>
     */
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
            'known_at' => 'datetime',
            'finance_disbursed_at' => 'datetime',
            'procurement_processed_at' => 'datetime',
            'po_issued_at' => 'datetime',
            'mpr_completed_at' => 'datetime',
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

    public function knownBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'known_by_id');
    }

    public function assignedFinance(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_finance_id');
    }

    public function financeValidator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finance_validator_id');
    }

    public function procurementValidator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'procurement_validator_id');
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

    public function canBeValidatedStage1(): bool
    {
        return $this->isCar && $this->status === self::STATUS_MENUNGGU_APPROVAL_HRD;
    }

    public function canBeDisbursedByFinance(): bool
    {
        return $this->isCar && $this->status === self::STATUS_MENUNGGU_PENCAIRAN_FINANCE;
    }

    public function canBeReviewedByProcurement(): bool
    {
        return ! $this->isCar && in_array($this->status, [
            self::STATUS_MENUNGGU_APPROVAL_PROCUREMENT,
            self::STATUS_MENUNGGU_APPROVAL_HRD,
        ], true);
    }

    public function canUpdateMprProgress(): bool
    {
        return ! $this->isCar && in_array($this->status, [
            self::STATUS_MENUNGGU_APPROVAL_PROCUREMENT,
            self::STATUS_MENUNGGU_APPROVAL_HRD,
            self::STATUS_DIPROSES_PROCUREMENT,
            self::STATUS_APPROVED,
            self::STATUS_SUDAH_PO,
        ], true);
    }

    public function canBeReviewedByHrd(): bool
    {
        if ($this->isCar) {
            return $this->canBeValidatedStage1() || $this->canBeDisbursedByFinance();
        }

        return $this->canUpdateMprProgress();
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
            self::STATUS_MENUNGGU_APPROVAL_HRD => $this->isCar ? 'Menunggu Validasi Tahap 1' : 'Menunggu Review Procurement',
            self::STATUS_MENUNGGU_PENCAIRAN_FINANCE => 'Diketahui — Menunggu Pencairan Finance',
            self::STATUS_DICAIRKAN => 'Dana Dicairkan Finance',
            self::STATUS_MENUNGGU_APPROVAL_PROCUREMENT => 'Menunggu Review Procurement',
            self::STATUS_DIPROSES_PROCUREMENT => 'Diproses Procurement',
            self::STATUS_SUDAH_PO => 'Sudah di-PO',
            self::STATUS_SELESAI => 'Selesai / Diterima',
            self::STATUS_APPROVED => 'Disetujui',
            self::STATUS_REJECTED => 'Ditolak',
            default => ucfirst(str_replace('_', ' ', (string) $this->status)),
        };
    }

    public function getTypeDisplayNameAttribute(): string
    {
        return $this->isCar
            ? 'Cash Advance Request (CAR)'
            : 'Material/Service Procurement Request (MPR)';
    }

    /**
     * Kelas badge Tailwind untuk tingkat prioritas pengajuan.
     */
    public function priorityBadgeClass(): string
    {
        return match ($this->priority) {
            self::PRIORITY_EMERGENCY => 'bg-rose-100 text-rose-800 border-rose-200',
            self::PRIORITY_URGENT => 'bg-amber-100 text-amber-800 border-amber-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    }
}
