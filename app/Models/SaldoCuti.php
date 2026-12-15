<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaldoCuti extends Model
{
    use HasFactory;

    protected $table = 'saldo_cutis';

    protected $fillable = [
        'user_id',
        'jenis_cuti_id',
        'tahun',
        'kuota_awal',
        'sisa_saldo',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'kuota_awal' => 'integer',
            'sisa_saldo' => 'integer',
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
}
