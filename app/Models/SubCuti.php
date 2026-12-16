<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubCuti extends Model
{
    use HasFactory;

    protected $table = 'sub_cutis';

    protected $fillable = [
        'jenis_cuti_id',
        'nama_sub_cuti',
        'durasi_default',
        'memotong_saldo',
        'butuh_surat_dokter',
        'apakah_wajib_dokumen',
        'khusus_gender',
        'keterangan_opsional',
    ];

    protected function casts(): array
    {
        return [
            'durasi_default' => 'integer',
            'memotong_saldo' => 'boolean',
            'butuh_surat_dokter' => 'boolean',
            'apakah_wajib_dokumen' => 'boolean',
        ];
    }

    public function jenisCuti(): BelongsTo
    {
        return $this->belongsTo(JenisCuti::class, 'jenis_cuti_id');
    }

    public function pengajuanCuti(): HasMany
    {
        return $this->hasMany(PengajuanCuti::class, 'sub_cuti_id');
    }

    public function isAllowedForUser(User $user): bool
    {
        if (empty($this->khusus_gender)) {
            return true;
        }

        return strtolower($this->khusus_gender) === strtolower((string) $user->gender);
    }

    public function isHaid(): bool
    {
        return str_contains(strtolower((string) $this->nama_sub_cuti), 'haid');
    }
}
