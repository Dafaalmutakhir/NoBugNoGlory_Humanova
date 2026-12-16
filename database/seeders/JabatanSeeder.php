<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JabatanSeeder extends Seeder
{
    private const TARGET_COUNT = 1_000;

    private const BATCH_SIZE = 1_000;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $existingCount = DB::table('jabatan')->count();
        $remainingCount = max(0, self::TARGET_COUNT - $existingCount);
        $roles = [
            'Pramuniaga',
            'Kasir',
            'Kepala Toko',
            'Asisten Kepala Toko',
            'Petugas Gudang',
            'Supervisor Area',
            'Staf Distribusi',
            'Analis Keuangan',
            'Staf Rekrutmen',
            'Koordinator Merchandising',
        ];
        $specializations = [
            'Reguler',
            'Senior',
            'Shift Pagi',
            'Shift Malam',
            'Area Barat',
            'Area Timur',
            'Regional',
            'Cabang Utama',
        ];

        for ($offset = 0; $offset < $remainingCount; $offset += self::BATCH_SIZE) {
            $batchSize = min(self::BATCH_SIZE, $remainingCount - $offset);
            $timestamp = now();
            $records = [];

            for ($batchIndex = 0; $batchIndex < $batchSize; $batchIndex++) {
                $sequence = $existingCount + $offset + $batchIndex + 1;

                $records[] = [
                    'nama' => $roles[($sequence - 1) % count($roles)]
                        .' - '.$specializations[intdiv($sequence - 1, count($roles)) % count($specializations)]
                        .' - Posisi '.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
                    'gaji_pokok' => random_int(3_500_000, 20_000_000),
                    'tunjangan' => random_int(250_000, 5_000_000),
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
            }

            DB::table('jabatan')->insert($records);
        }

        $this->command?->info('jabatan: '.number_format(DB::table('jabatan')->count()).' records');
    }
}
