<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcurementDetail extends Model
{
    use HasFactory;

    protected $table = 'procurement_details';

    protected $fillable = [
        'procurement_id',
        'nama_barang',
        'keterangan_item',
        'jumlah',
        'satuan',
        'estimasi_harga',
        'ongkir',
        'total_harga',
        'dokumen_nota_path',
        'dokumen_nota_original_name',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'estimasi_harga' => 'decimal:2',
            'ongkir' => 'decimal:2',
            'total_harga' => 'decimal:2',
        ];
    }

    public function procurement(): BelongsTo
    {
        return $this->belongsTo(Procurement::class, 'procurement_id');
    }
}
