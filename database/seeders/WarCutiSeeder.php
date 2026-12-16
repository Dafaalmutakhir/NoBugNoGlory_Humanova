<?php

namespace Database\Seeders;

use App\Models\WarCutiPeriod;
use Illuminate\Database\Seeder;

class WarCutiSeeder extends Seeder
{
    private const DEFAULT_QUOTA = 50;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (WarCutiPeriod::query()->exists()) {
            $this->command?->info('War Cuti period already exists; no changes were made.');

            return;
        }

        $leaveStartsOn = now()->addMonth()->startOfMonth();

        WarCutiPeriod::query()->create([
            'nama' => 'Periode War Cuti Demo',
            'kuota_total' => self::DEFAULT_QUOTA,
            'pendaftaran_dibuka_pada' => now()->subMinute(),
            'pendaftaran_ditutup_pada' => now()->addDays(30),
            'tanggal_mulai' => $leaveStartsOn->toDateString(),
            'tanggal_selesai' => $leaveStartsOn->copy()->addDays(4)->toDateString(),
        ]);

        $this->command?->info('Periode War Cuti demo berhasil dibuat dengan kuota 50 pada setiap metode.');
    }
}
