<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    use HasFactory;

    public const SLUG_KARYAWAN = 'karyawan';
    public const SLUG_ATASAN = 'atasan';
    public const SLUG_HRD = 'hrd';
    public const SLUG_ADMIN = 'admin';

    protected $fillable = [
        'role_name',
        'slug',
        'description',
        'can_approve_hrd',
        'is_supervisor',
    ];

    protected function casts(): array
    {
        return [
            'can_approve_hrd' => 'boolean',
            'is_supervisor' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role_id');
    }

    public function getNameAttribute(): string
    {
        return (string) $this->role_name;
    }
}
