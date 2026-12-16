<?php

namespace Database\Factories;

use App\Models\Departemen;
use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Karyawan>
 */
class KaryawanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nik' => fake()->unique()->numerify('###############'),
            'nama' => fake()->name(),
            'jenis_kelamin' => fake()->randomElement(['laki-laki', 'perempuan']),
            'tanggal_lahir' => fake()->dateTimeBetween('-60 years', '-18 years')->format('Y-m-d'),
            'alamat' => fake()->address(),
            'nomor_hp' => fake()->numerify('08##########'),
            'tanggal_masuk' => fake()->dateTimeBetween('-15 years', 'now')->format('Y-m-d'),
            'departemen_id' => Departemen::factory(),
            'jabatan_id' => Jabatan::factory(),
            'status' => 'aktif',
            'saldo_cuti' => 12,
        ];
    }
}
