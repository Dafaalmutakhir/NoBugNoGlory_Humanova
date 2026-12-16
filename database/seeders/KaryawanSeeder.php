<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class KaryawanSeeder extends Seeder
{
    private const BATCH_SIZE = 1_000;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $userCount = DB::table('users')->count();
        $employeeCount = DB::table('karyawan')->count();

        if ($employeeCount > $userCount) {
            throw new RuntimeException('The karyawan table contains more records than users; no records were deleted.');
        }

        $departmentIds = DB::table('departemen')->orderBy('id')->pluck('id')->all();
        $jobIds = DB::table('jabatan')->orderBy('id')->pluck('id')->all();

        if ($departmentIds === [] || $jobIds === []) {
            throw new RuntimeException('Departments and job titles must be seeded before employees.');
        }

        User::query()
            ->whereDoesntHave('karyawan')
            ->select(['id', 'name'])
            ->chunkById(self::BATCH_SIZE, function ($users) use ($departmentIds, $jobIds): void {
                $timestamp = now();
                $records = [];

                foreach ($users as $user) {
                    $records[] = [
                        'user_id' => $user->id,
                        'nik' => str_pad((string) $user->id, 16, '0', STR_PAD_LEFT),
                        'nama' => $user->name,
                        'jenis_kelamin' => fake()->randomElement(['laki-laki', 'perempuan']),
                        'tanggal_lahir' => fake()->dateTimeBetween('-60 years', '-18 years')->format('Y-m-d'),
                        'alamat' => fake()->address(),
                        'nomor_hp' => fake()->numerify('08##########'),
                        'tanggal_masuk' => fake()->dateTimeBetween('-15 years', 'now')->format('Y-m-d'),
                        'departemen_id' => $departmentIds[array_rand($departmentIds)],
                        'jabatan_id' => $jobIds[array_rand($jobIds)],
                        'status' => 'aktif',
                        'saldo_cuti' => 12,
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ];
                }

                DB::table('karyawan')->insert($records);
            });

        $actualCount = DB::table('karyawan')->count();

        if ($actualCount !== $userCount) {
            throw new RuntimeException("Expected one karyawan record for each of {$userCount} users, found {$actualCount}.");
        }

        $this->command?->info('karyawan: '.number_format($actualCount).' records');
    }
}
