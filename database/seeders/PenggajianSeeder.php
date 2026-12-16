<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PenggajianSeeder extends Seeder
{
    private const TARGET_COUNT = 1_000;

    private const BATCH_SIZE = 1_000;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $period = now()->subMonthNoOverflow();
        $month = $period->month;
        $year = $period->year;
        $existingCount = DB::table('penggajian')->count();
        $remainingCount = max(0, self::TARGET_COUNT - $existingCount);

        for ($offset = 0; $offset < $remainingCount; $offset += self::BATCH_SIZE) {
            $batchSize = min(self::BATCH_SIZE, $remainingCount - $offset);
            $employees = DB::table('karyawan as k')
                ->whereNotExists(function ($query) use ($month, $year): void {
                    $query->selectRaw('1')
                        ->from('penggajian as p')
                        ->whereColumn('p.karyawan_id', 'k.id')
                        ->where('p.bulan', $month)
                        ->where('p.tahun', $year);
                })
                ->orderBy('k.id')
                ->limit($batchSize)
                ->get(['k.id', 'k.jabatan_id']);

            if ($employees->count() < $batchSize) {
                throw new RuntimeException('Not enough employees without payroll records for the target pay period.');
            }

            $jobIds = $employees->pluck('jabatan_id')->unique()->all();
            $jobs = DB::table('jabatan')
                ->whereIn('id', $jobIds)
                ->get(['id', 'gaji_pokok', 'tunjangan'])
                ->keyBy('id');
            $timestamp = now();
            $records = [];
            $statuses = ['draft', 'final'];

            foreach ($employees as $index => $employee) {
                $job = $jobs->get($employee->jabatan_id);
                $baseSalary = (int) round((float) $job->gaji_pokok);
                $allowance = (int) round((float) $job->tunjangan);
                $deduction = random_int(0, min(1_000_000, $baseSalary + $allowance));

                $records[] = [
                    'karyawan_id' => $employee->id,
                    'bulan' => $month,
                    'tahun' => $year,
                    'gaji_pokok' => $baseSalary,
                    'tunjangan' => $allowance,
                    'potongan' => $deduction,
                    'gaji_bersih' => $baseSalary + $allowance - $deduction,
                    'status' => $statuses[($existingCount + $offset + $index) % count($statuses)],
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
            }

            DB::table('penggajian')->insert($records);
        }

        $this->command?->info('penggajian: '.number_format(DB::table('penggajian')->count()).' records');
    }
}
