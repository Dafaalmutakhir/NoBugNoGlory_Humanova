<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AbsensiSeeder extends Seeder
{
    private const TARGET_COUNT = 1_000;

    private const BATCH_SIZE = 1_000;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $existingCount = DB::table('absensi')->count();
        $remainingCount = max(0, self::TARGET_COUNT - $existingCount);

        for ($offset = 0; $offset < $remainingCount; $offset += self::BATCH_SIZE) {
            $batchSize = min(self::BATCH_SIZE, $remainingCount - $offset);
            $employees = DB::table('karyawan as k')
                ->whereNotExists(function ($query): void {
                    $query->selectRaw('1')
                        ->from('absensi as a')
                        ->whereColumn('a.karyawan_id', 'k.id');
                })
                ->orderBy('k.id')
                ->limit($batchSize)
                ->get(['k.id']);

            if ($employees->count() < $batchSize) {
                throw new RuntimeException('Not enough employees without attendance records to meet the attendance target.');
            }

            $timestamp = now();
            $records = [];
            $statuses = ['hadir', 'terlambat', 'izin', 'alpa'];

            foreach ($employees as $index => $employee) {
                $status = $statuses[($existingCount + $offset + $index) % count($statuses)];
                $hasWorkHours = in_array($status, ['hadir', 'terlambat'], true);

                $records[] = [
                    'karyawan_id' => $employee->id,
                    'tanggal' => now()->subDays(random_int(1, 30))->toDateString(),
                    'jam_masuk' => $hasWorkHours ? ($status === 'terlambat' ? '08:30:00' : '08:00:00') : null,
                    'jam_pulang' => $hasWorkHours ? '17:00:00' : null,
                    'status' => $status,
                    'keterangan' => $hasWorkHours ? null : 'Data simulasi '.$status,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
            }

            DB::table('absensi')->insert($records);
        }

        $this->command?->info('absensi: '.number_format(DB::table('absensi')->count()).' records');
    }
}
