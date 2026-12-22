<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('war_cuti_periods')) {
            Schema::create('war_cuti_periods', function (Blueprint $table): void {
                $table->id();
                $table->string('nama');
                $table->unsignedInteger('kuota_total');
                $table->timestamp('pendaftaran_dibuka_pada');
                $table->timestamp('pendaftaran_ditutup_pada')->nullable();
                $table->date('tanggal_mulai');
                $table->date('tanggal_selesai');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('war_cuti_slots')) {
            Schema::create('war_cuti_slots', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('war_cuti_period_id')->constrained('war_cuti_periods')->cascadeOnDelete();
                $table->foreignId('karyawan_id')->constrained('karyawan')->cascadeOnDelete();
                $table->foreignId('cuti_id')->unique()->constrained('cuti')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['war_cuti_period_id', 'karyawan_id']);
                $table->index(['war_cuti_period_id', 'created_at']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('war_cuti_slots');
        Schema::dropIfExists('war_cuti_periods');
    }
};
