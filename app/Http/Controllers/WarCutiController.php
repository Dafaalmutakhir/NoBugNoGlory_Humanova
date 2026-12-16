<?php

namespace App\Http\Controllers;

use App\Enums\WarCutiMethod;
use App\Models\User;
use App\Models\WarCutiClaim;
use App\Models\WarCutiMethodSelection;
use App\Models\WarCutiPeriod;
use App\Models\WarCutiQuota;
use App\Models\WarCutiTransaction;
use App\Services\WarCutiReservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WarCutiController extends Controller
{
    public function createMethod(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $this->authorizeWarCutiUser($user);

        $period = $this->currentPeriod();
        $quotas = $period?->quotas
            ->keyBy(fn (WarCutiQuota $quota): string => $quota->method->value)
            ?? collect();
        $claimHistory = $user->warCutiClaims()
            ->with('period')
            ->latest('created_at')
            ->latest('id')
            ->paginate(10);

        return view('war-cuti.methods', [
            'period' => $period,
            'quotas' => $quotas,
            'claimHistory' => $claimHistory,
        ]);
    }

    public function selectMethod(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $this->authorizeWarCutiUser($user);

        $validated = $request->validate([
            'method' => ['required', Rule::in(array_map(
                fn (WarCutiMethod $method): string => $method->value,
                WarCutiMethod::cases(),
            ))],
        ]);

        $period = $this->currentPeriod();

        if ($period === null || $period->pendaftaran_status !== 'open') {
            return redirect()->route('war-cuti.method.create')
                ->with('war_cuti_result', 'no_period');
        }

        $method = WarCutiMethod::from($validated['method']);

        WarCutiMethodSelection::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'war_cuti_period_id' => $period->id,
            ],
            ['method' => $method->value],
        );

        $request->session()->put('war_cuti_selection', [
            'period_id' => $period->id,
            'method' => $method->value,
        ]);

        return redirect()->route('war-cuti.index');
    }

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $this->authorizeWarCutiUser($user);

        $period = $this->currentPeriod();

        if ($period === null) {
            return redirect()->route('war-cuti.method.create');
        }

        $sessionSelection = $request->session()->get('war_cuti_selection', []);
        $method = is_array($sessionSelection)
            ? WarCutiMethod::tryFrom((string) ($sessionSelection['method'] ?? ''))
            : null;

        $selection = WarCutiMethodSelection::query()
            ->where('user_id', $user->id)
            ->where('war_cuti_period_id', $period->id)
            ->first();

        if ($method === null
            || (int) ($sessionSelection['period_id'] ?? 0) !== $period->id
            || $selection?->method !== $method) {
            return redirect()->route('war-cuti.method.create');
        }

        $quota = $period->quotas()
            ->where('method', $method->value)
            ->firstOrFail();
        $myClaim = $period->claims()
            ->with('cuti')
            ->where('user_id', $user->id)
            ->where('method', $method->value)
            ->first();
        $successfulClaims = WarCutiClaim::query()
            ->with('user:id,name', 'cuti')
            ->where('war_cuti_period_id', $period->id)
            ->where('method', $method->value)
            ->latest('created_at')
            ->latest('id')
            ->paginate(10);
        $legacySlots = $period->slots()
            ->with(['karyawan:id,nama', 'cuti:id,status'])
            ->latest('created_at')
            ->get();

        return view('war-cuti.dashboard', [
            'user' => $user,
            'period' => $period,
            'method' => $method,
            'quota' => $quota,
            'slotCount' => $quota->slots_filled,
            'availableSlots' => max(0, $quota->quota_total - $quota->slots_filled),
            'myClaim' => $myClaim,
            'successfulClaims' => $successfulClaims,
            'legacySlots' => $legacySlots,
            'isOpen' => $period->isOpen(),
            'statistics' => $this->statisticsFor($period, $method),
        ]);
    }

    public function compare(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $this->authorizeWarCutiUser($user);

        $period = $this->currentPeriod();
        $comparison = [];

        foreach (WarCutiMethod::cases() as $method) {
            $quota = $period === null
                ? null
                : $period->quotas()->where('method', $method->value)->first();

            $comparison[$method->value] = [
                'quota' => $quota,
                'statistics' => $period === null
                    ? $this->emptyStatistics()
                    : $this->statisticsFor($period, $method),
            ];
        }

        return view('war-cuti.comparison', [
            'period' => $period,
            'comparison' => $comparison,
        ]);
    }

    public function store(Request $request, WarCutiReservationService $reservation): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $this->authorizeWarCutiUser($user);

        $validated = $request->validate([
            'period_id' => ['required', 'integer', 'exists:war_cuti_periods,id'],
            'version' => ['required', 'integer', 'min:0'],
        ], [
            'period_id.required' => 'Periode War Cuti wajib dipilih.',
            'period_id.integer' => 'Periode War Cuti tidak valid.',
            'period_id.exists' => 'Periode War Cuti tidak ditemukan.',
            'version.required' => 'Versi kuota wajib dikirim.',
            'version.integer' => 'Versi kuota tidak valid.',
            'version.min' => 'Versi kuota tidak valid.',
        ]);

        $sessionSelection = $request->session()->get('war_cuti_selection', []);
        $method = is_array($sessionSelection)
            ? WarCutiMethod::tryFrom((string) ($sessionSelection['method'] ?? ''))
            : null;

        if ($method === null || (int) ($sessionSelection['period_id'] ?? 0) !== (int) $validated['period_id']) {
            return redirect()->route('war-cuti.method.create')
                ->with('war_cuti_result', 'selection_required');
        }

        $selectionExists = WarCutiMethodSelection::query()
            ->where('user_id', $user->id)
            ->where('war_cuti_period_id', $validated['period_id'])
            ->where('method', $method->value)
            ->exists();

        if (! $selectionExists) {
            return redirect()->route('war-cuti.method.create')
                ->with('war_cuti_result', 'selection_required');
        }

        $result = $reservation->reserve(
            (int) $validated['period_id'],
            $user,
            $method,
            (int) $validated['version'],
        );

        return redirect()
            ->route('war-cuti.index')
            ->with('war_cuti_result', $result);
    }

    /**
     * @return array{transactions: int, successful: int, failed: int, conflicts: int, average_duration: float, average_lock_wait: float}
     */
    private function statisticsFor(WarCutiPeriod $period, WarCutiMethod $method): array
    {
        $statistics = WarCutiTransaction::query()
            ->where('war_cuti_period_id', $period->id)
            ->where('method', $method->value)
            ->selectRaw(
                "COUNT(*) AS transactions,
                SUM(CASE WHEN outcome = 'claimed' THEN 1 ELSE 0 END) AS successful,
                SUM(CASE WHEN outcome <> 'claimed' THEN 1 ELSE 0 END) AS failed,
                SUM(CASE WHEN concurrency_conflict = ? THEN 1 ELSE 0 END) AS conflicts,
                COALESCE(AVG(duration_ms), 0) AS average_duration,
                COALESCE(AVG(lock_wait_ms), 0) AS average_lock_wait",
                [true],
            )
            ->first();

        return [
            'transactions' => (int) $statistics->transactions,
            'successful' => (int) $statistics->successful,
            'failed' => (int) $statistics->failed,
            'conflicts' => (int) $statistics->conflicts,
            'average_duration' => (float) $statistics->average_duration,
            'average_lock_wait' => (float) $statistics->average_lock_wait,
        ];
    }

    /**
     * @return array{transactions: int, successful: int, failed: int, conflicts: int, average_duration: float, average_lock_wait: float}
     */
    private function emptyStatistics(): array
    {
        return [
            'transactions' => 0,
            'successful' => 0,
            'failed' => 0,
            'conflicts' => 0,
            'average_duration' => 0.0,
            'average_lock_wait' => 0.0,
        ];
    }

    private function authorizeWarCutiUser(User $user): void
    {
        $isParticipant = $user->role === 'participant';
        $isActiveEmployee = $user->role === 'karyawan'
            && $user->karyawan()->where('status', 'aktif')->exists();

        abort_unless($isParticipant || $isActiveEmployee, 403);
    }

    private function currentPeriod(): ?WarCutiPeriod
    {
        $currentTime = now();

        return WarCutiPeriod::query()
            ->where('pendaftaran_dibuka_pada', '<=', $currentTime)
            ->where('pendaftaran_ditutup_pada', '>=', $currentTime)
            ->orderByDesc('pendaftaran_dibuka_pada')
            ->first()
            ?? WarCutiPeriod::query()
                ->where('pendaftaran_dibuka_pada', '>', $currentTime)
                ->orderBy('pendaftaran_dibuka_pada')
                ->first()
            ?? WarCutiPeriod::query()
                ->where('pendaftaran_ditutup_pada', '<', $currentTime)
                ->latest('pendaftaran_dibuka_pada')
                ->first();
    }
}
