<?php

namespace Database\Factories;

use App\Models\Absensi;
use App\Models\Karyawan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Absensi>
 */
class AbsensiFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $status = fake()->randomElement(['hadir', 'terlambat', 'izin', 'alpa']);
        $hasWorkHours = in_array($status, ['hadir', 'terlambat'], true);

        return [
            'karyawan_id' => Karyawan::factory(),
            'tanggal' => fake()->date(),
            'jam_masuk' => $hasWorkHours ? ($status === 'terlambat' ? '08:30:00' : '08:00:00') : null,
            'jam_pulang' => $hasWorkHours ? '17:00:00' : null,
            'status' => $status,
            'keterangan' => fake()->optional()->sentence(),
        ];
    }
}
