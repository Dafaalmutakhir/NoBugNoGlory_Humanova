<?php

namespace App\Models;

use Database\Factories\PenggajianFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'karyawan_id',
    'bulan',
    'tahun',
    'gaji_pokok',
    'tunjangan',
    'potongan',
    'gaji_bersih',
    'status',
])]
class Penggajian extends Model
{
    /** @use HasFactory<PenggajianFactory> */
    use HasFactory;

    protected $table = 'penggajian';

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class);
    }

    protected function casts(): array
    {
        return [
            'bulan' => 'integer',
            'tahun' => 'integer',
            'gaji_pokok' => 'decimal:2',
            'tunjangan' => 'decimal:2',
            'potongan' => 'decimal:2',
            'gaji_bersih' => 'decimal:2',
        ];
    }
}
