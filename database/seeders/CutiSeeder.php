<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CutiSeeder extends Seeder
{
    private const TARGET_COUNT = 1_000;

    private const BATCH_SIZE = 1_000;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $existingCount = DB::table('cuti')->count();
        $remainingCount = max(0, self::TARGET_COUNT - $existingCount);

        for ($offset = 0; $offset < $remainingCount; $offset += self::BATCH_SIZE) {
            $batchSize = min(self::BATCH_SIZE, $remainingCount - $offset);
            $employees = DB::table('karyawan as k')
                ->whereNotExists(function ($query): void {
                    $query->selectRaw('1')
                        ->from('cuti as c')
                        ->whereColumn('c.karyawan_id', 'k.id');
                })
                ->orderBy('k.id')
                ->limit($batchSize)
                ->get(['k.id', 'k.saldo_cuti']);

            if ($employees->count() < $batchSize) {
                throw new RuntimeException('Not enough employees without leave requests to meet the leave target.');
            }

            $timestamp = now();
            $records = [];
            $balanceUpdates = [];
            $statuses = ['menunggu', 'disetujui', 'ditolak'];
            $leaveTypes = ['tahunan', 'sakit', 'melahirkan', 'penting'];

            foreach ($employees as $index => $employee) {
                $sequence = $existingCount + $offset + $index;
                $status = $statuses[$sequence % count($statuses)];
                $leaveType = $leaveTypes[$sequence % count($leaveTypes)];
                $availableBalance = (int) $employee->saldo_cuti;
                $days = random_int(1, 5);

                if ($status === 'disetujui' && $leaveType === 'tahunan') {
                    if ($availableBalance === 0) {
                        $status = 'menunggu';
                    } else {
                        $days = random_int(1, min(5, $availableBalance));
                        $balanceUpdates[] = [
                            'id' => $employee->id,
                            'saldo_cuti' => $availableBalance - $days,
                        ];
                    }
                }

                $startDate = now()->addDays(random_int(10, 365))->toDateString();

                $records[] = [
                    'karyawan_id' => $employee->id,
                    'jenis_cuti' => $leaveType,
                    'tanggal_mulai' => $startDate,
                    'tanggal_selesai' => Carbon::parse($startDate)->addDays($days - 1)->toDateString(),
                    'jumlah_hari' => $days,
                    'alasan' => fake()->sentence(),
                    'status' => $status,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
            }

            DB::transaction(function () use ($records, $balanceUpdates): void {
                DB::table('cuti')->insert($records);

                foreach ($balanceUpdates as $balanceUpdate) {
                    DB::table('karyawan')
                        ->where('id', $balanceUpdate['id'])
                        ->update(['saldo_cuti' => $balanceUpdate['saldo_cuti']]);
                }
            });
        }

        $this->command?->info('cuti: '.number_format(DB::table('cuti')->count()).' records');
    }
}
