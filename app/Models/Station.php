<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Station extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode_stasiun',
        'name',
        'type',
        'address',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'station_id');
    }
}
