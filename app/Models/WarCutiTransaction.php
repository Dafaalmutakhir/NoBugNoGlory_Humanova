<?php

namespace App\Models;

use App\Enums\WarCutiMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'war_cuti_period_id',
    'user_id',
    'method',
    'outcome',
    'duration_ms',
    'lock_wait_ms',
    'concurrency_conflict',
])]
#[Table(timestamps: false)]
class WarCutiTransaction extends Model
{
    protected function casts(): array
    {
        return [
            'method' => WarCutiMethod::class,
            'duration_ms' => 'decimal:3',
            'lock_wait_ms' => 'decimal:3',
            'concurrency_conflict' => 'boolean',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(WarCutiPeriod::class, 'war_cuti_period_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
