<?php

namespace App\Services;

use App\Enums\WarCutiMethod;
use App\Exceptions\WarCutiQuotaExhausted;
use App\Models\Cuti;
use App\Models\User;
use App\Models\WarCutiClaim;
use App\Models\WarCutiPeriod;
use App\Models\WarCutiQuota;
use App\Models\WarCutiTransaction;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class WarCutiReservationService
{
    private const MAX_LOCK_ATTEMPTS = 3;

    public function reserve(
        int $periodId,
        User $user,
        WarCutiMethod $method,
        int $expectedVersion,
    ): string {
        $startedAt = hrtime(true);

        if ($method === WarCutiMethod::Occ) {
            return $this->reserveOptimistically($periodId, $user, $method, $expectedVersion, $startedAt);
        }

        return $this->reserveWithLock($periodId, $user, $method, $startedAt);
    }

    private function reserveOptimistically(
        int $periodId,
        User $user,
        WarCutiMethod $method,
        int $expectedVersion,
        int $startedAt,
    ): string {
        return DB::transaction(function () use ($periodId, $user, $method, $expectedVersion, $startedAt): string {
            $period = WarCutiPeriod::query()->findOrFail($periodId);
            $quota = WarCutiQuota::query()
                ->where('war_cuti_period_id', $periodId)
                ->where('method', $method->value)
                ->firstOrFail();

            if ($quota->version !== $expectedVersion) {
                return $this->recordOutcome(
                    $periodId,
                    $user,
                    $method,
                    'conflict',
                    $startedAt,
                    true,
                );
            }

            $outcome = $this->validateReservation($period, $quota, $user, $method);

            if ($outcome !== null) {
                return $this->recordOutcome($periodId, $user, $method, $outcome, $startedAt);
            }

            $updated = WarCutiQuota::query()
                ->whereKey($quota->id)
                ->where('version', $expectedVersion)
                ->whereColumn('slots_filled', '<', 'quota_total')
                ->update([
                    'slots_filled' => DB::raw('slots_filled + 1'),
                    'version' => DB::raw('version + 1'),
                    'updated_at' => now(),
                ]);

            if ($updated !== 1) {
                return $this->recordOutcome(
                    $periodId,
                    $user,
                    $method,
                    'conflict',
                    $startedAt,
                    true,
                );
            }

            $this->createClaim($period, $user, $method);

            return $this->recordOutcome($periodId, $user, $method, 'claimed', $startedAt);
        });
    }

    private function reserveWithLock(
        int $periodId,
        User $user,
        WarCutiMethod $method,
        int $startedAt,
    ): string {
        $lockWaitMilliseconds = 0.0;
        $hadConcurrencyConflict = false;

        for ($attempt = 1; $attempt <= self::MAX_LOCK_ATTEMPTS; $attempt++) {
            try {
                return DB::transaction(function () use (
                    $periodId,
                    $user,
                    $method,
                    $startedAt,
                    &$lockWaitMilliseconds,
                    &$hadConcurrencyConflict,
                ): string {
                    $lockStartedAt = hrtime(true);

                    try {
                        $quota = WarCutiQuota::query()
                            ->where('war_cuti_period_id', $periodId)
                            ->where('method', $method->value)
                            ->lockForUpdate()
                            ->firstOrFail();
                    } finally {
                        $lockWaitMilliseconds += (hrtime(true) - $lockStartedAt) / 1_000_000;
                    }

                    $period = WarCutiPeriod::query()->findOrFail($periodId);
                    $outcome = $this->validateReservation($period, $quota, $user, $method);

                    if ($outcome !== null) {
                        if ($outcome === 'sold_out') {
                            throw new WarCutiQuotaExhausted;
                        }

                        return $this->recordOutcome(
                            $periodId,
                            $user,
                            $method,
                            $outcome,
                            $startedAt,
                            $hadConcurrencyConflict,
                            $lockWaitMilliseconds,
                        );
                    }

                    $quota->newQuery()
                        ->whereKey($quota->id)
                        ->update([
                            'slots_filled' => $quota->slots_filled + 1,
                            'version' => $quota->version + 1,
                            'updated_at' => now(),
                        ]);

                    $this->createClaim($period, $user, $method);

                    return $this->recordOutcome(
                        $periodId,
                        $user,
                        $method,
                        'claimed',
                        $startedAt,
                        $hadConcurrencyConflict,
                        $lockWaitMilliseconds,
                    );
                });
            } catch (WarCutiQuotaExhausted) {
                return DB::transaction(fn (): string => $this->recordOutcome(
                    $periodId,
                    $user,
                    $method,
                    'sold_out',
                    $startedAt,
                    $hadConcurrencyConflict,
                    $lockWaitMilliseconds,
                ));
            } catch (QueryException $exception) {
                if (! $this->isLockConflict($exception)) {
                    throw $exception;
                }

                $hadConcurrencyConflict = true;

                if ($attempt === self::MAX_LOCK_ATTEMPTS) {
                    return DB::transaction(fn (): string => $this->recordOutcome(
                        $periodId,
                        $user,
                        $method,
                        'failed',
                        $startedAt,
                        true,
                        $lockWaitMilliseconds,
                    ));
                }
            }
        }

        return 'failed';
    }

    private function validateReservation(
        WarCutiPeriod $period,
        WarCutiQuota $quota,
        User $user,
        WarCutiMethod $method,
    ): ?string {
        if (! $period->isOpen()) {
            return 'closed';
        }

        if (WarCutiClaim::query()
            ->where('war_cuti_period_id', $period->id)
            ->where('user_id', $user->id)
            ->where('method', $method->value)
            ->exists()) {
            return 'duplicate';
        }

        if (WarCutiClaim::query()
            ->where('war_cuti_period_id', $period->id)
            ->where('user_id', $user->id)
            ->count() >= $period->maksimal_klaim_per_peserta) {
            return 'claim_limit';
        }

        if ($quota->slots_filled >= $quota->quota_total) {
            return 'sold_out';
        }

        return null;
    }

    private function createClaim(WarCutiPeriod $period, User $user, WarCutiMethod $method): void
    {
        $employee = $user->role === 'karyawan'
            ? $user->karyawan()->where('status', 'aktif')->first()
            : null;

        $cuti = null;

        if ($employee !== null) {
            $cuti = Cuti::query()->create([
                'karyawan_id' => $employee->id,
                'jenis_cuti' => 'tahunan',
                'tanggal_mulai' => $period->tanggal_mulai->toDateString(),
                'tanggal_selesai' => $period->tanggal_selesai->toDateString(),
                'jumlah_hari' => (int) $period->tanggal_mulai->diffInDays($period->tanggal_selesai) + 1,
                'alasan' => 'War Cuti: '.$period->nama.' ('.strtoupper($method->value).')',
                'status' => 'menunggu',
            ]);
        }

        WarCutiClaim::query()->create([
            'war_cuti_period_id' => $period->id,
            'user_id' => $user->id,
            'method' => $method->value,
            'cuti_id' => $cuti?->id,
        ]);
    }

    private function recordOutcome(
        int $periodId,
        User $user,
        WarCutiMethod $method,
        string $outcome,
        int $startedAt,
        bool $concurrencyConflict = false,
        float $lockWaitMilliseconds = 0.0,
    ): string {
        WarCutiTransaction::query()->create([
            'war_cuti_period_id' => $periodId,
            'user_id' => $user->id,
            'method' => $method->value,
            'outcome' => $outcome,
            'duration_ms' => (hrtime(true) - $startedAt) / 1_000_000,
            'lock_wait_ms' => $lockWaitMilliseconds,
            'concurrency_conflict' => $concurrencyConflict,
        ]);

        return $outcome;
    }

    private function isLockConflict(QueryException $exception): bool
    {
        $driverCode = $exception->errorInfo[1] ?? null;

        return in_array($driverCode, [1205, 1213], true)
            || ($exception->errorInfo[0] ?? null) === '40001';
    }
}
