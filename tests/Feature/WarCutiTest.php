<?php

namespace Tests\Feature;

use App\Enums\WarCutiMethod;
use App\Models\Cuti;
use App\Models\Karyawan;
use App\Models\User;
use App\Models\WarCutiPeriod;
use App\Models\WarCutiSlot;
use Database\Seeders\WarCutiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WarCutiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guest_is_redirected_to_login_before_viewing_war_cuti(): void
    {
        $response = $this->get(route('war-cuti.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_employee_can_log_out_and_invalidate_the_session(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->withSession(['logout_marker' => true])
            ->post(route('logout'));

        $response->assertRedirect(route('login'));
        $response->assertSessionMissing('logout_marker');
        $this->assertGuest();
    }

    public function test_active_employee_can_log_in_and_view_the_war_cuti_dashboard(): void
    {
        $user = User::factory()->create();
        Karyawan::factory()->for($user)->create(['nama' => $user->name]);
        WarCutiPeriod::factory()->create(['kuota_total' => 7]);

        $loginResponse = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $loginResponse->assertRedirect(route('war-cuti.method.create'));
        $this->assertAuthenticatedAs($user);

        $this->selectMethod($user, 'occ');
        $this->assertDatabaseHas('war_cuti_method_selections', [
            'user_id' => $user->id,
            'method' => 'occ',
        ]);

        $this->get(route('war-cuti.index'))
            ->assertOk()
            ->assertSee($user->name)
            ->assertSee('REBUT SLOT OCC')
            ->assertSee('<strong>50</strong>', false)
            ->assertViewHas(
                'period',
                fn (WarCutiPeriod $period): bool => $period->kuota_total === 7,
            );
    }

    public function test_admin_cannot_log_in_to_the_employee_war_cuti_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Karyawan::factory()->for($user)->create();

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_claim_creates_a_leave_request_and_reserves_one_slot(): void
    {
        $user = User::factory()->create();
        $karyawan = Karyawan::factory()->for($user)->create();
        $period = WarCutiPeriod::factory()->create(['kuota_total' => 2]);
        $period->quotas()->where('method', 'occ')->update(['quota_total' => 2]);
        $this->selectMethod($user, 'occ');

        $response = $this->submitClaim($user, $period, 'occ');

        $response->assertRedirect(route('war-cuti.index'));
        $response->assertSessionHas('war_cuti_result', 'claimed');
        $this->assertDatabaseHas('cuti', [
            'karyawan_id' => $karyawan->id,
            'jenis_cuti' => 'tahunan',
            'status' => 'menunggu',
        ]);
        $this->assertDatabaseHas('war_cuti_claims', [
            'war_cuti_period_id' => $period->id,
            'user_id' => $user->id,
            'method' => 'occ',
        ]);
        $this->assertDatabaseCount('war_cuti_claims', 1);

        $this->actingAs($user)
            ->get(route('war-cuti.index'))
            ->assertOk()
            ->assertSee('Pengajuan cuti: Menunggu')
            ->assertSee('Berhasil')
            ->assertViewHas('availableSlots', fn (int $availableSlots): bool => $availableSlots === 1);
    }

    public function test_employee_cannot_claim_more_than_one_slot_in_a_period(): void
    {
        $user = User::factory()->create();
        Karyawan::factory()->for($user)->create();
        $period = WarCutiPeriod::factory()->create(['kuota_total' => 3]);
        $this->selectMethod($user, 'occ');

        $this->submitClaim($user, $period, 'occ');
        $response = $this->submitClaim($user, $period, 'occ');

        $response->assertSessionHas('war_cuti_result', 'duplicate');
        $this->assertDatabaseCount('war_cuti_claims', 1);
        $this->assertDatabaseCount('cuti', 1);
        $this->assertDatabaseHas('war_cuti_claims', [
            'war_cuti_period_id' => $period->id,
            'user_id' => $user->id,
            'method' => 'occ',
        ]);
    }

    public function test_claim_is_rejected_with_the_expected_message_when_all_slots_are_taken(): void
    {
        $firstUser = User::factory()->create();
        Karyawan::factory()->for($firstUser)->create();
        $secondUser = User::factory()->create();
        Karyawan::factory()->for($secondUser)->create();
        $period = WarCutiPeriod::factory()->create(['kuota_total' => 1]);
        $period->quotas()->where('method', 'occ')->update(['quota_total' => 1]);
        $this->selectMethod($firstUser, 'occ');
        $this->submitClaim($firstUser, $period, 'occ');
        $this->selectMethod($secondUser, 'occ');

        $response = $this->submitClaim($secondUser, $period, 'occ');

        $response->assertSessionHas('war_cuti_result', 'sold_out');
        $this->get(route('war-cuti.index'))->assertSee('kuota metode OCC sudah habis');
        $this->assertDatabaseCount('war_cuti_claims', 1);
        $this->assertDatabaseHas('war_cuti_claims', [
            'war_cuti_period_id' => $period->id,
            'user_id' => $firstUser->id,
            'method' => 'occ',
        ]);
        $this->assertDatabaseHas('war_cuti_quotas', [
            'war_cuti_period_id' => $period->id,
            'method' => 'occ',
            'slots_filled' => 1,
        ]);
        $this->assertDatabaseHas('war_cuti_transactions', [
            'war_cuti_period_id' => $period->id,
            'method' => 'occ',
            'outcome' => 'sold_out',
            'concurrency_conflict' => false,
        ]);
        $this->assertDatabaseCount('cuti', 1);
    }

    public function test_claim_is_rejected_when_the_period_is_closed(): void
    {
        $user = User::factory()->create();
        Karyawan::factory()->for($user)->create();
        $period = WarCutiPeriod::factory()->create([
            'pendaftaran_dibuka_pada' => now()->subDays(2),
            'pendaftaran_ditutup_pada' => now()->subDay(),
        ]);
        $this->selectMethod($user, 'occ');

        $response = $this->submitClaim($user, $period, 'occ');

        $response->assertSessionHas('war_cuti_result', 'closed');
        $this->assertDatabaseCount('war_cuti_claims', 0);
        $this->assertDatabaseCount('cuti', 0);
    }

    public function test_claim_is_rejected_for_an_open_period_that_is_not_the_current_dashboard_period(): void
    {
        $user = User::factory()->create();
        Karyawan::factory()->for($user)->create();
        $olderPeriod = WarCutiPeriod::factory()->create([
            'pendaftaran_dibuka_pada' => now()->subMinutes(2),
        ]);
        WarCutiPeriod::factory()->create([
            'pendaftaran_dibuka_pada' => now()->subMinute(),
        ]);
        $this->selectMethod($user, 'occ');

        $response = $this->submitClaim($user, $olderPeriod, 'occ');

        $response->assertSessionHas('war_cuti_result', 'selection_required');
        $this->assertDatabaseCount('war_cuti_claims', 0);
        $this->assertDatabaseCount('cuti', 0);
    }

    public function test_claim_requires_a_valid_period_id(): void
    {
        $user = User::factory()->create();
        Karyawan::factory()->for($user)->create();
        WarCutiPeriod::factory()->create();

        $this->selectMethod($user, 'occ');
        $response = $this->post(route('war-cuti.store'));

        $response->assertSessionHasErrors([
            'period_id' => 'Periode War Cuti wajib dipilih.',
        ]);
        $this->assertDatabaseCount('war_cuti_claims', 0);
    }

    public function test_employee_name_is_escaped_in_the_dashboard(): void
    {
        $user = User::factory()->create([
            'name' => "<script>alert('x')</script>",
        ]);
        Karyawan::factory()->for($user)->create([
            'nama' => "<script>alert('x')</script>",
        ]);
        $period = WarCutiPeriod::factory()->create();
        $this->selectMethod($user, 'occ');
        $this->submitClaim($user, $period, 'occ');

        $response = $this->actingAs($user)->get(route('war-cuti.index'));

        $response->assertOk();
        $response->assertSee('&lt;script&gt;', false);
        $response->assertDontSee("<script>alert('x')</script>", false);
    }

    public function test_a_participant_can_select_two_pl_and_the_selection_is_saved(): void
    {
        $user = User::factory()->create(['role' => 'participant']);
        $period = WarCutiPeriod::factory()->create();

        $this->selectMethod($user, '2pl');

        $this->assertDatabaseHas('war_cuti_method_selections', [
            'user_id' => $user->id,
            'war_cuti_period_id' => $period->id,
            'method' => '2pl',
        ]);
        $this->get(route('war-cuti.index'))
            ->assertOk()
            ->assertSee('WAR CUTI · 2PL')
            ->assertViewHas('method', WarCutiMethod::TwoPl);
    }

    public function test_demo_seeder_creates_fifty_slots_for_each_method(): void
    {
        $this->seed(WarCutiSeeder::class);

        $this->assertDatabaseHas('war_cuti_quotas', [
            'method' => 'occ',
            'quota_total' => 50,
            'slots_filled' => 0,
        ]);
        $this->assertDatabaseHas('war_cuti_quotas', [
            'method' => '2pl',
            'quota_total' => 50,
            'slots_filled' => 0,
        ]);
    }

    public function test_legacy_slots_remain_visible_without_affecting_method_statistics(): void
    {
        $user = User::factory()->create();
        $employee = Karyawan::factory()->for($user)->create();
        $period = WarCutiPeriod::factory()->create();
        $leave = Cuti::factory()->for($employee)->create();
        WarCutiSlot::query()->create([
            'war_cuti_period_id' => $period->id,
            'karyawan_id' => $employee->id,
            'cuti_id' => $leave->id,
        ]);
        $this->selectMethod($user, 'occ');

        $this->get(route('war-cuti.index'))
            ->assertOk()
            ->assertSee('RIWAYAT PENGAJUAN LAMA')
            ->assertSee('tidak dimasukkan ke statistik OCC atau 2PL')
            ->assertViewHas('slotCount', 0);
    }

    public function test_occ_rejects_a_claim_when_the_page_version_is_stale(): void
    {
        $user = User::factory()->create(['role' => 'participant']);
        $period = WarCutiPeriod::factory()->create();
        $this->selectMethod($user, 'occ');
        $staleVersion = $period->quotas()->where('method', 'occ')->value('version');
        $period->quotas()->where('method', 'occ')->increment('version');

        $response = $this->actingAs($user)->post(route('war-cuti.store'), [
            'period_id' => $period->id,
            'version' => $staleVersion,
        ]);

        $response->assertSessionHas('war_cuti_result', 'conflict');
        $this->assertDatabaseCount('war_cuti_claims', 0);
        $this->assertDatabaseHas('war_cuti_transactions', [
            'user_id' => $user->id,
            'method' => 'occ',
            'outcome' => 'conflict',
            'concurrency_conflict' => true,
        ]);
    }

    public function test_2pl_claims_a_slot_and_method_quotas_remain_independent(): void
    {
        $user = User::factory()->create(['role' => 'participant']);
        $period = WarCutiPeriod::factory()->create();

        $this->selectMethod($user, 'occ');
        $this->submitClaim($user, $period, 'occ')->assertSessionHas('war_cuti_result', 'claimed');

        $this->assertDatabaseHas('war_cuti_quotas', [
            'war_cuti_period_id' => $period->id,
            'method' => '2pl',
            'quota_total' => 50,
            'slots_filled' => 0,
        ]);

        $this->selectMethod($user, '2pl');
        $this->submitClaim($user, $period, '2pl')->assertSessionHas('war_cuti_result', 'claimed');

        $this->assertDatabaseCount('war_cuti_claims', 2);
        $this->assertDatabaseHas('war_cuti_quotas', [
            'war_cuti_period_id' => $period->id,
            'method' => 'occ',
            'slots_filled' => 1,
        ]);
        $this->assertDatabaseHas('war_cuti_quotas', [
            'war_cuti_period_id' => $period->id,
            'method' => '2pl',
            'slots_filled' => 1,
        ]);
        $this->get(route('war-cuti.comparison'))
            ->assertOk()
            ->assertViewHas('comparison', function (array $comparison): bool {
                return $comparison['occ']['statistics']['successful'] === 1
                    && $comparison['2pl']['statistics']['successful'] === 1
                    && $comparison['occ']['statistics']['average_duration'] > 0
                    && $comparison['2pl']['statistics']['average_duration'] > 0;
            });
    }

    private function selectMethod(User $user, string $method): void
    {
        $this->actingAs($user)
            ->post(route('war-cuti.method.store'), ['method' => $method])
            ->assertRedirect(route('war-cuti.index'));
    }

    private function submitClaim(User $user, WarCutiPeriod $period, string $method): TestResponse
    {
        $version = $period->quotas()->where('method', $method)->value('version');

        return $this->actingAs($user)->post(route('war-cuti.store'), [
            'period_id' => $period->id,
            'version' => $version,
        ]);
    }
}
