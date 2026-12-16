<?php

namespace Database\Factories;

use App\Models\Penggajian;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Penggajian>
 */
class PenggajianFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $baseSalary = fake()->numberBetween(3_000_000, 20_000_000);
        $allowance = fake()->numberBetween(250_000, 5_000_000);
        $deduction = fake()->numberBetween(0, min(1_000_000, $baseSalary + $allowance));
        $period = now()->subMonthNoOverflow();

        return [
            'karyawan_id' => Karyawan::factory(),
            'bulan' => $period->month,
            'tahun' => $period->year,
            'gaji_pokok' => $baseSalary,
            'tunjangan' => $allowance,
            'potongan' => $deduction,
            'gaji_bersih' => $baseSalary + $allowance - $deduction,
            'status' => fake()->randomElement(['draft', 'final']),
        ];
    }
}
