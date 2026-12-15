<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisCuti extends Model
{
    use HasFactory;

    public const KODE_IJIN = 'IMP';
    public const KODE_FAMILY_VISIT = 'CFV';
    public const KODE_MELAHIRKAN = 'CM';
    public const KODE_CUTI_TAHUNAN = 'CT';

    protected $table = 'jenis_cutis';

    protected $fillable = [
        'kode_cuti',
        'name_cuti',
        'kuota_default',
        'memotong_saldo',
        'butuh_surat_dokter',
        'apakah_wajib_dokumen',
        'khusus_gender',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'kuota_default' => 'integer',
            'memotong_saldo' => 'boolean',
            'butuh_surat_dokter' => 'boolean',
            'apakah_wajib_dokumen' => 'boolean',
        ];
    }

    public function subCutis(): HasMany
    {
        return $this->hasMany(SubCuti::class, 'jenis_cuti_id');
    }

    public function pengajuanCuti(): HasMany
    {
        return $this->hasMany(PengajuanCuti::class, 'jenis_cuti_id');
    }

    public function saldoCutis(): HasMany
    {
        return $this->hasMany(SaldoCuti::class, 'jenis_cuti_id');
    }

    public function isAllowedForUser(User $user): bool
    {
        if (empty($this->khusus_gender)) {
            return true;
        }

        return strtolower($this->khusus_gender) === strtolower((string) $user->gender);
    }
}
