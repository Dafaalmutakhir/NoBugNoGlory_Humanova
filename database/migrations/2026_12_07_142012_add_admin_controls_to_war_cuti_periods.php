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
        Schema::table('war_cuti_periods', function (Blueprint $table): void {
            $table->enum('pendaftaran_status', ['open', 'closed'])->default('open');
            $table->unsignedTinyInteger('maksimal_klaim_per_peserta')->default(2);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('war_cuti_periods', function (Blueprint $table): void {
            $table->dropColumn(['pendaftaran_status', 'maksimal_klaim_per_peserta']);
        });
    }
};
