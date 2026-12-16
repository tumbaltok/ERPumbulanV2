<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

class PengajuanCar extends Procurement
{
    protected static function booted(): void
    {
        static::addGlobalScope('is_car', function (Builder $builder): void {
            $builder->where('procurements.tipe', self::TYPE_CAR);
        });

        static::creating(function (self $model): void {
            $model->tipe = self::TYPE_CAR;
        });
    }

    public function getNomorCarAttribute(): string
    {
        return (string) $this->nomor_pengajuan;
    }
}
