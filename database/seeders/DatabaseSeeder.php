<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    private const USER_TARGET = 100_000;

    private const MINIMUM_TABLE_TARGET = 1_000;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'development', 'testing'])) {
            throw new RuntimeException('HRIS dummy data may only be seeded in a local, development, or testing environment.');
        }

        if (! app()->environment('testing')) {
            $connection = DB::connection();
            $localHosts = ['127.0.0.1', 'localhost', '::1'];

            if (! in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)
                || ! in_array($connection->getConfig('host'), $localHosts, true)) {
                throw new RuntimeException('HRIS dummy data may only be seeded into a local MySQL or MariaDB database.');
            }
        }

        $requiredTables = ['users', 'departemen', 'jabatan', 'karyawan', 'absensi', 'cuti', 'penggajian'];
        $missingTables = array_values(array_filter(
            $requiredTables,
            fn (string $table): bool => ! Schema::hasTable($table)
        ));

        if (! Schema::hasColumn('users', 'role')) {
            $missingTables[] = 'users.role';
        }

        if ($missingTables !== []) {
            throw new RuntimeException(
                'Required tables are missing. Run the approved migrations first: '.implode(', ', $missingTables)
            );
        }

        $existingUserCount = DB::table('users')->count();

        if ($existingUserCount > self::USER_TARGET) {
            throw new RuntimeException('The users table already exceeds 100,000 records; no records were deleted.');
        }

        $startedAt = microtime(true);

        $this->call([
            DepartemenSeeder::class,
            JabatanSeeder::class,
            UserSeeder::class,
            KaryawanSeeder::class,
            AbsensiSeeder::class,
            CutiSeeder::class,
            PenggajianSeeder::class,
            WarCutiSeeder::class,
        ]);

        $counts = [];

        foreach ($requiredTables as $table) {
            $counts[$table] = DB::table($table)->count();
        }

        if ($counts['users'] !== self::USER_TARGET) {
            throw new RuntimeException("Expected exactly 100,000 users, found {$counts['users']}.");
        }

        foreach (array_diff($requiredTables, ['users']) as $table) {
            if ($counts[$table] < self::MINIMUM_TABLE_TARGET) {
                throw new RuntimeException("The {$table} table is below its minimum of 1,000 records.");
            }
        }

        $orphanCounts = [
            'karyawan.user_id' => DB::table('karyawan as k')
                ->leftJoin('users as u', 'u.id', '=', 'k.user_id')
                ->whereNull('u.id')
                ->count(),
            'karyawan.departemen_id' => DB::table('karyawan as k')
                ->leftJoin('departemen as d', 'd.id', '=', 'k.departemen_id')
                ->whereNull('d.id')
                ->count(),
            'karyawan.jabatan_id' => DB::table('karyawan as k')
                ->leftJoin('jabatan as j', 'j.id', '=', 'k.jabatan_id')
                ->whereNull('j.id')
                ->count(),
            'absensi.karyawan_id' => $this->orphanCount('absensi', 'karyawan_id'),
            'cuti.karyawan_id' => $this->orphanCount('cuti', 'karyawan_id'),
            'penggajian.karyawan_id' => $this->orphanCount('penggajian', 'karyawan_id'),
        ];

        $duplicateCounts = [
            'users.email' => $this->duplicateCount('users', ['email']),
            'karyawan.user_id' => $this->duplicateCount('karyawan', ['user_id']),
            'karyawan.nik' => $this->duplicateCount('karyawan', ['nik']),
            'absensi.karyawan_id,tanggal' => $this->duplicateCount('absensi', ['karyawan_id', 'tanggal']),
            'penggajian.karyawan_id,bulan,tahun' => $this->duplicateCount('penggajian', ['karyawan_id', 'bulan', 'tahun']),
        ];

        $overlappingApprovedLeaves = DB::table('cuti as first_leave')
            ->join('cuti as second_leave', function ($join): void {
                $join->on('first_leave.karyawan_id', '=', 'second_leave.karyawan_id')
                    ->whereColumn('first_leave.id', '<', 'second_leave.id')
                    ->where('first_leave.status', 'disetujui')
                    ->where('second_leave.status', 'disetujui')
                    ->whereColumn('first_leave.tanggal_mulai', '<=', 'second_leave.tanggal_selesai')
                    ->whereColumn('first_leave.tanggal_selesai', '>=', 'second_leave.tanggal_mulai');
            })
            ->count();

        $invalidAttendanceTimes = DB::table('absensi')
            ->whereNotNull('jam_masuk')
            ->whereNotNull('jam_pulang')
            ->whereColumn('jam_pulang', '<=', 'jam_masuk')
            ->count();

        $invalidPayrollTotals = DB::table('penggajian')
            ->whereRaw('gaji_bersih <> gaji_pokok + tunjangan - potongan')
            ->count();

        if (array_sum($orphanCounts) > 0) {
            throw new RuntimeException('Foreign-key verification failed: '.json_encode($orphanCounts));
        }

        if (array_sum($duplicateCounts) > 0) {
            throw new RuntimeException('Duplicate verification failed: '.json_encode($duplicateCounts));
        }

        if ($overlappingApprovedLeaves > 0 || $invalidAttendanceTimes > 0 || $invalidPayrollTotals > 0) {
            throw new RuntimeException('Attendance, leave-overlap, or payroll-calculation verification failed.');
        }

        foreach ($counts as $table => $count) {
            $this->command?->info($table.': '.number_format($count).' records');
        }

        $this->command?->info('Foreign-key violations: 0');
        $this->command?->info('Duplicate-key violations: 0');
        $this->command?->info('Total HRIS records: '.number_format(array_sum($counts)));
        $this->command?->info('Seeding time: '.number_format(microtime(true) - $startedAt, 2).' seconds');
    }

    /**
     * Count records whose foreign key does not reference an existing employee.
     */
    private function orphanCount(string $table, string $foreignKey): int
    {
        return DB::table($table.' as child')
            ->leftJoin('karyawan as parent', 'parent.id', '=', 'child.'.$foreignKey)
            ->whereNull('parent.id')
            ->count();
    }

    /**
     * Count duplicate groups for a set of columns.
     *
     * @param  array<int, string>  $columns
     */
    private function duplicateCount(string $table, array $columns): int
    {
        return DB::table($table)
            ->select($columns)
            ->groupBy($columns)
            ->havingRaw('COUNT(*) > 1')
            ->exists()
            ? 1
            : 0;
    }
}
