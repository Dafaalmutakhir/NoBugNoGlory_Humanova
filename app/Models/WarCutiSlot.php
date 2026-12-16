<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['war_cuti_period_id', 'karyawan_id', 'cuti_id'])]
class WarCutiSlot extends Model
{
    public function period(): BelongsTo
    {
        return $this->belongsTo(WarCutiPeriod::class, 'war_cuti_period_id');
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class);
    }

    public function cuti(): BelongsTo
    {
        return $this->belongsTo(Cuti::class);
    }
}
