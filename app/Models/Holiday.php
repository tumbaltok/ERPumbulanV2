<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    use HasFactory;

    protected $table = 'holidays';

    protected $fillable = [
        'holiday_date',
        'holiday_name',
        'holiday_year',
        'is_cuti_bersama',
        'source',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'holiday_date' => 'string',
            'holiday_year' => 'integer',
            'is_cuti_bersama' => 'boolean',
        ];
    }

    public function setHolidayDateAttribute($value): void
    {
        $date = $value instanceof Carbon ? $value->format('Y-m-d') : substr((string) $value, 0, 10);
        $this->attributes['holiday_date'] = $date;
    }

    public function scopeForYear(Builder $query, int|string $year): Builder
    {
        return $query->where('holiday_year', (int) $year);
    }
}
