<?php

namespace Tests\Feature;

use App\Enums\WarCutiMethod;
use App\Models\User;
use App\Models\WarCutiPeriod;
use App\Services\WarCutiReservationService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WarCutiMySqlConcurrencyTest extends TestCase
{
    private ?WarCutiPeriod $period = null;

    /** @var array<int, int> */
    private array $participantIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('MySQL/InnoDB integration test; run with DB_CONNECTION=mysql.');
        }

        if (config('database.connections.mysql.database') !== 'hrsystem_war_cuti_test') {
            $this->markTestSkipped('Use the isolated hrsystem_war_cuti_test database, never the HRSystem database.');
        }

        $this->period = WarCutiPeriod::factory()->create();
        $this->period->quotas()->where('method', '2pl')->update(['quota_total' => 1]);
        $this->participantIds = [
            User::factory()->create(['role' => 'participant'])->id,
            User::factory()->create(['role' => 'participant'])->id,
        ];
    }

    protected function tearDown(): void
    {
        if ($this->period !== null) {
            $this->period->delete();
            User::query()->whereIn('id', $this->participantIds)->delete();
        }

        parent::tearDown();
    }

    public function test_innodb_retains_the_two_pl_row_lock_until_the_outer_transaction_ends(): void
    {
        $connection = DB::connection();
        $secondaryConnectionName = 'war_cuti_lock_observer';
        config([
            'database.connections.'.$secondaryConnectionName => config('database.connections.mysql'),
        ]);
        DB::purge($secondaryConnectionName);
        $secondaryConnection = DB::connection($secondaryConnectionName);

        $engine = DB::table('information_schema.TABLES')
            ->where('TABLE_SCHEMA', config('database.connections.mysql.database'))
            ->where('TABLE_NAME', 'war_cuti_quotas')
            ->value('ENGINE');

        $this->assertSame('InnoDB', $engine);

        $connection->beginTransaction();

        try {
            app(WarCutiReservationService::class)->reserve(
                $this->period->id,
                User::query()->findOrFail($this->participantIds[0]),
                WarCutiMethod::TwoPl,
                0,
            );

            try {
                $secondaryConnection->table('war_cuti_quotas')
                    ->where('war_cuti_period_id', $this->period->id)
                    ->where('method', '2pl')
                    ->lock('for update nowait')
                    ->first();

                $this->fail('A second connection acquired the row lock before the transaction ended.');
            } catch (QueryException $exception) {
                $this->assertSame(3572, (int) ($exception->errorInfo[1] ?? 0));
            }
        } finally {
            $connection->rollBack();
        }

        $secondaryConnection->table('war_cuti_quotas')
            ->where('war_cuti_period_id', $this->period->id)
            ->where('method', '2pl')
            ->lock('for update nowait')
            ->first();
    }

    public function test_simultaneous_two_pl_claims_never_overfill_the_mysql_quota(): void
    {
        $periodId = $this->period->id;
        [$firstParticipantId, $secondParticipantId] = $this->participantIds;

        $results = Concurrency::driver('process')->run([
            function () use ($periodId, $firstParticipantId): string {
                return app(WarCutiReservationService::class)->reserve(
                    $periodId,
                    User::query()->findOrFail($firstParticipantId),
                    WarCutiMethod::TwoPl,
                    0,
                );
            },
            function () use ($periodId, $secondParticipantId): string {
                return app(WarCutiReservationService::class)->reserve(
                    $periodId,
                    User::query()->findOrFail($secondParticipantId),
                    WarCutiMethod::TwoPl,
                    0,
                );
            },
        ], timeout: 30);

        sort($results);
        $this->assertSame(['claimed', 'sold_out'], $results);
        $this->assertDatabaseCount('war_cuti_claims', 1);
        $this->assertDatabaseHas('war_cuti_quotas', [
            'war_cuti_period_id' => $periodId,
            'method' => '2pl',
            'quota_total' => 1,
            'slots_filled' => 1,
        ]);
    }

    public function test_simultaneous_occ_claims_detect_a_compare_and_swap_conflict(): void
    {
        $periodId = $this->period->id;
        [$firstParticipantId, $secondParticipantId] = $this->participantIds;

        $results = Concurrency::driver('process')->run([
            function () use ($periodId, $firstParticipantId): string {
                return app(WarCutiReservationService::class)->reserve(
                    $periodId,
                    User::query()->findOrFail($firstParticipantId),
                    WarCutiMethod::Occ,
                    0,
                );
            },
            function () use ($periodId, $secondParticipantId): string {
                return app(WarCutiReservationService::class)->reserve(
                    $periodId,
                    User::query()->findOrFail($secondParticipantId),
                    WarCutiMethod::Occ,
                    0,
                );
            },
        ], timeout: 30);

        sort($results);
        $this->assertSame(['claimed', 'conflict'], $results);
        $this->assertDatabaseCount('war_cuti_claims', 1);
        $this->assertDatabaseHas('war_cuti_quotas', [
            'war_cuti_period_id' => $periodId,
            'method' => 'occ',
            'quota_total' => 50,
            'slots_filled' => 1,
            'version' => 1,
        ]);
        $this->assertDatabaseHas('war_cuti_transactions', [
            'war_cuti_period_id' => $periodId,
            'method' => 'occ',
            'outcome' => 'conflict',
            'concurrency_conflict' => true,
        ]);
    }

    public function test_occ_and_two_pl_can_claim_separate_quotas_at_the_same_time(): void
    {
        $periodId = $this->period->id;
        [$firstParticipantId, $secondParticipantId] = $this->participantIds;

        $results = Concurrency::driver('process')->run([
            function () use ($periodId, $firstParticipantId): string {
                return app(WarCutiReservationService::class)->reserve(
                    $periodId,
                    User::query()->findOrFail($firstParticipantId),
                    WarCutiMethod::Occ,
                    0,
                );
            },
            function () use ($periodId, $secondParticipantId): string {
                return app(WarCutiReservationService::class)->reserve(
                    $periodId,
                    User::query()->findOrFail($secondParticipantId),
                    WarCutiMethod::TwoPl,
                    0,
                );
            },
        ], timeout: 30);

        $this->assertSame(['claimed', 'claimed'], $results);
        $this->assertDatabaseCount('war_cuti_claims', 2);
        $this->assertDatabaseHas('war_cuti_quotas', [
            'war_cuti_period_id' => $periodId,
            'method' => 'occ',
            'slots_filled' => 1,
        ]);
        $this->assertDatabaseHas('war_cuti_quotas', [
            'war_cuti_period_id' => $periodId,
            'method' => '2pl',
            'quota_total' => 1,
            'slots_filled' => 1,
        ]);
    }
}
