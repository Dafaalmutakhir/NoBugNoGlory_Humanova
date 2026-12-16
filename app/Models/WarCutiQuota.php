<?php

namespace App\Models;

use App\Enums\WarCutiMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'war_cuti_period_id',
    'method',
    'quota_total',
    'slots_filled',
    'version',
])]
class WarCutiQuota extends Model
{
    protected function casts(): array
    {
        return [
            'method' => WarCutiMethod::class,
            'quota_total' => 'integer',
            'slots_filled' => 'integer',
            'version' => 'integer',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(WarCutiPeriod::class, 'war_cuti_period_id');
    }
}
