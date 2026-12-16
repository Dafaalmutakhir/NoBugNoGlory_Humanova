<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_the_complete_hris_dataset_with_valid_relationships_and_totals(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(100_000, DB::table('users')->count());
        $this->assertSame(100_000, DB::table('users')->distinct()->count('email'));
        $this->assertSame(100_000, DB::table('karyawan')->count());
        $this->assertSame(1_000, DB::table('departemen')->count());
        $this->assertSame(1_000, DB::table('jabatan')->count());
        $this->assertSame(1_000, DB::table('absensi')->count());
        $this->assertSame(1_000, DB::table('cuti')->count());
        $this->assertSame(1_000, DB::table('penggajian')->count());
        $this->assertSame(205_000, DB::table('users')->count()
            + DB::table('departemen')->count()
            + DB::table('jabatan')->count()
            + DB::table('karyawan')->count()
            + DB::table('absensi')->count()
            + DB::table('cuti')->count()
            + DB::table('penggajian')->count());
        $this->assertSame(1, DB::table('users')->where('role', 'admin')->count());
        $this->assertSame(0, DB::table('users')->whereNull('name')->count());
        $this->assertSame(0, DB::table('users')->whereNull('password')->count());
        $this->assertTrue(Hash::check('password', DB::table('users')->value('password')));
        $this->assertSame(100_000, DB::table('karyawan')->distinct()->count('nik'));

        $this->assertSame(0, DB::table('karyawan as k')->leftJoin('users as u', 'u.id', '=', 'k.user_id')->whereNull('u.id')->count());
        $this->assertSame(0, DB::table('karyawan as k')->leftJoin('departemen as d', 'd.id', '=', 'k.departemen_id')->whereNull('d.id')->count());
        $this->assertSame(0, DB::table('karyawan as k')->leftJoin('jabatan as j', 'j.id', '=', 'k.jabatan_id')->whereNull('j.id')->count());
        $this->assertSame(0, DB::table('absensi as a')->leftJoin('karyawan as k', 'k.id', '=', 'a.karyawan_id')->whereNull('k.id')->count());
        $this->assertSame(0, DB::table('cuti as c')->leftJoin('karyawan as k', 'k.id', '=', 'c.karyawan_id')->whereNull('k.id')->count());
        $this->assertSame(0, DB::table('penggajian as p')->leftJoin('karyawan as k', 'k.id', '=', 'p.karyawan_id')->whereNull('k.id')->count());

        $this->assertSame(0, DB::table('absensi')
            ->whereNotNull('jam_masuk')
            ->whereNotNull('jam_pulang')
            ->whereColumn('jam_pulang', '<=', 'jam_masuk')
            ->count());
        $this->assertSame(0, DB::table('penggajian')
            ->whereRaw('gaji_bersih <> gaji_pokok + tunjangan - potongan')
            ->count());
        $this->assertSame(0, DB::table('karyawan')->where('saldo_cuti', '<', 0)->count());

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(100_000, DB::table('users')->count());
        $this->assertSame(100_000, DB::table('karyawan')->count());
        $this->assertSame(1_000, DB::table('absensi')->count());
        $this->assertSame(1_000, DB::table('cuti')->count());
        $this->assertSame(1_000, DB::table('penggajian')->count());
    }
}
