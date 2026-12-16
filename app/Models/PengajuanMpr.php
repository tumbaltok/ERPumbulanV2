<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengajuanMpr extends Procurement
{
    protected static function booted(): void
    {
        static::addGlobalScope('is_mpr', function (Builder $builder): void {
            $builder->where('procurements.tipe', self::TYPE_MPR);
        });

        static::creating(function (self $model): void {
            $model->tipe = self::TYPE_MPR;
        });
    }

    public function items(): HasMany
    {
        return $this->details();
    }

    public function getNomorMprAttribute(): string
    {
        return (string) $this->nomor_pengajuan;
    }
}
