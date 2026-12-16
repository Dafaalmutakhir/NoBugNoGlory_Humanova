<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class UserSeeder extends Seeder
{
    private const RECORD_COUNT = 100_000;

    private const BATCH_SIZE = 1_000;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $existingCount = DB::table('users')->count();

        if ($existingCount > self::RECORD_COUNT) {
            throw new RuntimeException('The users table already exceeds the exact target of 100,000 records; no records were deleted.');
        }

        for ($created = 0; $created < self::RECORD_COUNT - $existingCount; $created += self::BATCH_SIZE) {
            $batchSize = min(self::BATCH_SIZE, self::RECORD_COUNT - $existingCount - $created);
            $timestamp = now();
            $records = User::factory()
                ->count($batchSize)
                ->make()
                ->map(function (User $user) use ($timestamp): array {
                    return [
                        ...$user->getAttributes(),
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ];
                })
                ->all();

            while (DB::table('users')->whereIn('email', array_column($records, 'email'))->exists()) {
                $records = User::factory()
                    ->count($batchSize)
                    ->make()
                    ->map(function (User $user) use ($timestamp): array {
                        return [
                            ...$user->getAttributes(),
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ];
                    })
                    ->all();
            }

            DB::table('users')->insert($records);
        }

        if (! DB::table('users')->where('role', 'admin')->exists()) {
            $firstUserId = DB::table('users')->orderBy('id')->value('id');

            if ($firstUserId !== null) {
                DB::table('users')->where('id', $firstUserId)->update(['role' => 'admin']);
            }
        }

        $actualCount = DB::table('users')->count();

        if ($actualCount !== self::RECORD_COUNT) {
            throw new RuntimeException("Expected exactly 100,000 users, found {$actualCount}.");
        }

        $this->command?->info('users: '.number_format($actualCount).' records');
    }
}
