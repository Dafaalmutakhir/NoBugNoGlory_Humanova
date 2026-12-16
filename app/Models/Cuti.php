<?php

namespace App\Models;

use Database\Factories\CutiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'karyawan_id',
    'jenis_cuti',
    'tanggal_mulai',
    'tanggal_selesai',
    'jumlah_hari',
    'alasan',
    'status',
])]
class Cuti extends Model
{
    /** @use HasFactory<CutiFactory> */
    use HasFactory;

    protected $table = 'cuti';

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class);
    }

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'jumlah_hari' => 'integer',
        ];
    }
}
