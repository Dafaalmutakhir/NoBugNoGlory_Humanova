<?php

namespace App\Models;

use App\Enums\WarCutiMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'war_cuti_period_id', 'method'])]
class WarCutiMethodSelection extends Model
{
    protected function casts(): array
    {
        return [
            'method' => WarCutiMethod::class,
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
