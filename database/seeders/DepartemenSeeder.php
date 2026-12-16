<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DepartemenSeeder extends Seeder
{
    private const TARGET_COUNT = 1_000;

    private const BATCH_SIZE = 1_000;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $existingCount = DB::table('departemen')->count();
        $remainingCount = max(0, self::TARGET_COUNT - $existingCount);
        $unitTypes = [
            'Operasional Toko',
            'Distribusi dan Gudang',
            'Sumber Daya Manusia',
            'Keuangan Cabang',
            'Merchandising',
            'Layanan Pelanggan',
            'Teknologi Informasi',
            'Keamanan Toko',
        ];
        $cities = [
            'Jakarta',
            'Bandung',
            'Surabaya',
            'Semarang',
            'Yogyakarta',
            'Medan',
            'Makassar',
            'Denpasar',
            'Palembang',
            'Balikpapan',
        ];

        for ($offset = 0; $offset < $remainingCount; $offset += self::BATCH_SIZE) {
            $batchSize = min(self::BATCH_SIZE, $remainingCount - $offset);
            $timestamp = now();
            $records = [];

            for ($batchIndex = 0; $batchIndex < $batchSize; $batchIndex++) {
                $sequence = $existingCount + $offset + $batchIndex + 1;

                $records[] = [
                    'nama' => $unitTypes[($sequence - 1) % count($unitTypes)]
                        .' - '.$cities[intdiv($sequence - 1, count($unitTypes)) % count($cities)]
                        .' - Unit '.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
                    'deskripsi' => fake()->sentence(),
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
            }

            DB::table('departemen')->insert($records);
        }

        $this->command?->info('departemen: '.number_format(DB::table('departemen')->count()).' records');
    }
}
