<?php

namespace Database\Factories;

use App\Models\Cuti;
use App\Models\Karyawan;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cuti>
 */
class CutiFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = fake()->dateTimeBetween('+1 day', '+90 days')->format('Y-m-d');
        $days = fake()->numberBetween(1, 5);

        return [
            'karyawan_id' => Karyawan::factory(),
            'jenis_cuti' => fake()->randomElement(['tahunan', 'sakit', 'melahirkan', 'penting']),
            'tanggal_mulai' => $startDate,
            'tanggal_selesai' => Carbon::parse($startDate)->addDays($days - 1)->toDateString(),
            'jumlah_hari' => $days,
            'alasan' => fake()->sentence(),
            'status' => fake()->randomElement(['menunggu', 'disetujui', 'ditolak']),
        ];
    }
}
