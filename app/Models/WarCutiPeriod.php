<?php

namespace App\Models;

use App\Enums\WarCutiMethod;
use Database\Factories\WarCutiPeriodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'nama',
    'kuota_total',
    'pendaftaran_dibuka_pada',
    'pendaftaran_ditutup_pada',
    'tanggal_mulai',
    'tanggal_selesai',
    'pendaftaran_status',
    'maksimal_klaim_per_peserta',
])]
class WarCutiPeriod extends Model
{
    /** @use HasFactory<WarCutiPeriodFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::created(function (WarCutiPeriod $period): void {
            $now = now();
            $period->quotas()->createMany([
                [
                    'method' => WarCutiMethod::Occ->value,
                    'quota_total' => 50,
                    'slots_filled' => 0,
                    'version' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'method' => WarCutiMethod::TwoPl->value,
                    'quota_total' => 50,
                    'slots_filled' => 0,
                    'version' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        });
    }

    public function slots(): HasMany
    {
        return $this->hasMany(WarCutiSlot::class);
    }

    public function quotas(): HasMany
    {
        return $this->hasMany(WarCutiQuota::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(WarCutiClaim::class);
    }

    protected function casts(): array
    {
        return [
            'kuota_total' => 'integer',
            'pendaftaran_dibuka_pada' => 'datetime',
            'pendaftaran_ditutup_pada' => 'datetime',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'maksimal_klaim_per_peserta' => 'integer',
        ];
    }

    public function isOpen(): bool
    {
        $currentTime = now();

        return $this->pendaftaran_status === 'open'
            && $currentTime->greaterThanOrEqualTo($this->pendaftaran_dibuka_pada)
            && $currentTime->lessThanOrEqualTo($this->pendaftaran_ditutup_pada);
    }
}
