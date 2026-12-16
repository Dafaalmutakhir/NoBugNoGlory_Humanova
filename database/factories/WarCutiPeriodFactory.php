<?php

namespace Database\Factories;

use App\Models\WarCutiPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WarCutiPeriod>
 */
class WarCutiPeriodFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $leaveStartsOn = now()->addMonth()->startOfMonth();

        return [
            'nama' => 'Periode War Cuti',
            'kuota_total' => 1,
            'pendaftaran_dibuka_pada' => now()->subMinute(),
            'pendaftaran_ditutup_pada' => now()->addDays(7),
            'tanggal_mulai' => $leaveStartsOn->toDateString(),
            'tanggal_selesai' => $leaveStartsOn->copy()->addDays(4)->toDateString(),
        ];
    }
}
