<?php

namespace Database\Seeders;

use App\Models\Absensi;
use App\Models\Karyawan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RelationalDataSeeder extends Seeder
{
    private const KARYAWAN_TARGET = 10_000;

    private const ABSENSI_TARGET = 100_000;

    private const BATCH_SIZE = 500;

    /**
     * Seed employees and at least 100,000 related attendance records.
     */
    public function run(): void
    {
        $this->ensureLocalDatabase();

        $this->seedKaryawan();
        $this->seedAbsensi(self::ABSENSI_TARGET);

        $karyawanCount = DB::table('karyawan')->count();
        $absensiCount = DB::table('absensi')->count();
        $orphanKaryawanCount = DB::table('karyawan as k')
            ->leftJoin('users as u', 'u.id', '=', 'k.user_id')
            ->whereNull('u.id')
            ->count();
        $orphanAbsensiCount = DB::table('absensi as a')
            ->leftJoin('karyawan as k', 'k.id', '=', 'a.karyawan_id')
            ->whereNull('k.id')
            ->count();

        if ($karyawanCount < self::KARYAWAN_TARGET) {
            throw new RuntimeException("Expected at least 10,000 karyawan records, found {$karyawanCount}.");
        }

        if ($absensiCount < self::ABSENSI_TARGET) {
            throw new RuntimeException("Expected at least 100,000 absensi records, found {$absensiCount}.");
        }

        if ($orphanKaryawanCount > 0 || $orphanAbsensiCount > 0) {
            throw new RuntimeException(
                "Foreign-key verification failed: {$orphanKaryawanCount} orphan karyawan and {$orphanAbsensiCount} orphan absensi records."
            );
        }

        $this->command?->info('karyawan: '.number_format($karyawanCount).' records');
        $this->command?->info('absensi: '.number_format($absensiCount).' records');
        $this->command?->info('Each attendance record is linked to an employee and each employee to a user.');
    }

    /**
     * Add employees linked to existing users until the employee target is reached.
     */
    private function seedKaryawan(): void
    {
        $existingCount = DB::table('karyawan')->count();
        $remainingCount = max(0, self::KARYAWAN_TARGET - $existingCount);

        if ($remainingCount === 0) {
            return;
        }

        $availableUserCount = DB::table('users as u')
            ->where('u.role', 'karyawan')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('karyawan as k')
                    ->whereColumn('k.user_id', 'u.id');
            })
            ->count();

        if ($availableUserCount < $remainingCount) {
            throw new RuntimeException(
                "Not enough unassigned karyawan users: need {$remainingCount}, found {$availableUserCount}."
            );
        }

        $this->call([
            DepartemenSeeder::class,
            JabatanSeeder::class,
        ]);

        $departmentIds = DB::table('departemen')->orderBy('id')->pluck('id')->all();
        $jobIds = DB::table('jabatan')->orderBy('id')->pluck('id')->all();

        if ($departmentIds === [] || $jobIds === []) {
            throw new RuntimeException('Departments and job titles must exist before employees can be seeded.');
        }

        while ($remainingCount > 0) {
            $batchSize = min(self::BATCH_SIZE, $remainingCount);
            $users = DB::table('users as u')
                ->where('u.role', 'karyawan')
                ->whereNotExists(function ($query): void {
                    $query->selectRaw('1')
                        ->from('karyawan as k')
                        ->whereColumn('k.user_id', 'u.id');
                })
                ->orderBy('u.id')
                ->limit($batchSize)
                ->get(['u.id']);

            if ($users->count() !== $batchSize) {
                throw new RuntimeException('The available user count changed while seeding karyawan.');
            }

            $timestamp = now();
            $records = [];

            foreach ($users as $user) {
                $nik = str_pad((string) $user->id, 16, '0', STR_PAD_LEFT);

                if (strlen($nik) > 16) {
                    throw new RuntimeException("Cannot create a 16-character NIK for user {$user->id}.");
                }

                $record = Karyawan::factory()->make([
                    'user_id' => $user->id,
                    'nik' => $nik,
                    'departemen_id' => $departmentIds[array_rand($departmentIds)],
                    'jabatan_id' => $jobIds[array_rand($jobIds)],
                ])->getAttributes();
                $record['created_at'] = $timestamp;
                $record['updated_at'] = $timestamp;
                $records[] = $record;
            }

            $niks = array_column($records, 'nik');

            if (DB::table('karyawan')->whereIn('nik', $niks)->exists()) {
                throw new RuntimeException('Generated NIK values conflict with existing karyawan records.');
            }

            DB::table('karyawan')->insert($records);
            $remainingCount -= $batchSize;
        }
    }

    /**
     * Add unique attendance dates until the attendance target is reached.
     */
    private function seedAbsensi(int $targetCount): void
    {
        $remainingCount = max(0, $targetCount - DB::table('absensi')->count());
        $dayOffset = 0;
        $maximumDayOffset = 365;

        while ($remainingCount > 0 && $dayOffset < $maximumDayOffset) {
            $date = now()->startOfDay()->subDays($dayOffset);
            $dayOffset++;

            if ($date->isWeekend()) {
                continue;
            }

            while ($remainingCount > 0) {
                $batchSize = min(self::BATCH_SIZE, $remainingCount);
                $employeeIds = DB::table('karyawan as k')
                    ->whereNotExists(function ($query) use ($date): void {
                        $query->selectRaw('1')
                            ->from('absensi as a')
                            ->whereColumn('a.karyawan_id', 'k.id')
                            ->where('a.tanggal', $date->toDateString());
                    })
                    ->orderBy('k.id')
                    ->limit($batchSize)
                    ->pluck('k.id')
                    ->all();

                if ($employeeIds === []) {
                    break;
                }

                $timestamp = now();
                $records = [];

                foreach ($employeeIds as $employeeId) {
                    $status = $this->attendanceStatus();
                    $hasWorkHours = in_array($status, ['hadir', 'terlambat'], true);

                    $record = Absensi::factory()->make([
                        'karyawan_id' => $employeeId,
                        'tanggal' => $date->toDateString(),
                        'jam_masuk' => $hasWorkHours ? ($status === 'terlambat' ? '08:30:00' : '08:00:00') : null,
                        'jam_pulang' => $hasWorkHours ? '17:00:00' : null,
                        'status' => $status,
                        'keterangan' => $hasWorkHours ? null : 'Data simulasi '.$status,
                    ])->getAttributes();
                    $record['created_at'] = $timestamp;
                    $record['updated_at'] = $timestamp;
                    $records[] = $record;
                }

                DB::table('absensi')->insert($records);
                $remainingCount -= count($employeeIds);
            }
        }

        if ($remainingCount > 0) {
            throw new RuntimeException(
                "Unable to seed the attendance target; {$remainingCount} records could not be created without duplicate employee dates."
            );
        }
    }

    private function attendanceStatus(): string
    {
        return match (random_int(1, 100)) {
            1 => 'alpa',
            2, 3, 4, 5, 6 => 'izin',
            7, 8, 9, 10, 11, 12, 13, 14 => 'terlambat',
            default => 'hadir',
        };
    }

    private function ensureLocalDatabase(): void
    {
        if (! app()->environment(['local', 'development', 'testing'])) {
            throw new RuntimeException('Relational dummy data may only be seeded in a local, development, or testing environment.');
        }

        if (app()->environment('testing')) {
            return;
        }

        $connection = DB::connection();
        $localHosts = ['127.0.0.1', 'localhost', '::1'];

        if (! in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)
            || ! in_array($connection->getConfig('host'), $localHosts, true)) {
            throw new RuntimeException('Relational dummy data may only be seeded into a local MySQL or MariaDB database.');
        }
    }
}
