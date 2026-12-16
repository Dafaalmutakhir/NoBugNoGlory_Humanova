<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('admin', 'karyawan', 'participant') NOT NULL DEFAULT 'karyawan'");
        } elseif (DB::connection()->getDriverName() === 'sqlite') {
            Schema::table('users', function (Blueprint $table): void {
                $table->enum('role', ['admin', 'karyawan', 'participant'])->default('karyawan')->change();
            });
        }

        Schema::create('war_cuti_quotas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('war_cuti_period_id')->constrained('war_cuti_periods')->cascadeOnDelete();
            $table->enum('method', ['occ', '2pl']);
            $table->unsignedInteger('quota_total')->default(50);
            $table->unsignedInteger('slots_filled')->default(0);
            $table->unsignedBigInteger('version')->default(0);
            $table->timestamps();
            $table->unique(['war_cuti_period_id', 'method']);

            if (DB::connection()->getDriverName() === 'mysql') {
                $table->engine = 'InnoDB';
            }
        });

        Schema::create('war_cuti_method_selections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('war_cuti_period_id')->constrained('war_cuti_periods')->cascadeOnDelete();
            $table->enum('method', ['occ', '2pl']);
            $table->timestamps();
            $table->unique(['user_id', 'war_cuti_period_id']);

            if (DB::connection()->getDriverName() === 'mysql') {
                $table->engine = 'InnoDB';
            }
        });

        Schema::create('war_cuti_claims', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('war_cuti_period_id')->constrained('war_cuti_periods')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->enum('method', ['occ', '2pl']);
            $table->foreignId('cuti_id')->nullable()->constrained('cuti')->nullOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'war_cuti_period_id', 'method']);
            $table->index(['war_cuti_period_id', 'method', 'created_at']);

            if (DB::connection()->getDriverName() === 'mysql') {
                $table->engine = 'InnoDB';
            }
        });

        Schema::create('war_cuti_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('war_cuti_period_id')->constrained('war_cuti_periods')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->enum('method', ['occ', '2pl']);
            $table->string('outcome', 20);
            $table->decimal('duration_ms', 12, 3);
            $table->decimal('lock_wait_ms', 12, 3)->default(0);
            $table->boolean('concurrency_conflict')->default(false);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['war_cuti_period_id', 'method', 'created_at']);

            if (DB::connection()->getDriverName() === 'mysql') {
                $table->engine = 'InnoDB';
            }
        });

        $now = now();

        DB::table('war_cuti_periods')
            ->select('id')
            ->orderBy('id')
            ->chunkById(500, function ($periods) use ($now): void {
                $quotas = [];

                foreach ($periods as $period) {
                    foreach (['occ', '2pl'] as $method) {
                        $quotas[] = [
                            'war_cuti_period_id' => $period->id,
                            'method' => $method,
                            'quota_total' => 50,
                            'slots_filled' => 0,
                            'version' => 0,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                DB::table('war_cuti_quotas')->insertOrIgnore($quotas);
            });
    }

    public function down(): void
    {
        if (DB::table('users')->where('role', 'participant')->exists()) {
            throw new RuntimeException('Participant accounts exist; the participant role cannot be safely removed.');
        }

        Schema::dropIfExists('war_cuti_transactions');
        Schema::dropIfExists('war_cuti_claims');
        Schema::dropIfExists('war_cuti_method_selections');
        Schema::dropIfExists('war_cuti_quotas');

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('admin', 'karyawan') NOT NULL DEFAULT 'karyawan'");
        } elseif (DB::connection()->getDriverName() === 'sqlite') {
            Schema::table('users', function (Blueprint $table): void {
                $table->enum('role', ['admin', 'karyawan'])->default('karyawan')->change();
            });
        }
    }
};
