<?php

namespace Database\Factories;

use App\Models\Jabatan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Jabatan>
 */
class JabatanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => fake()->unique()->jobTitle(),
            'gaji_pokok' => fake()->numberBetween(3_000_000, 20_000_000),
            'tunjangan' => fake()->numberBetween(250_000, 5_000_000),
        ];
    }
}
