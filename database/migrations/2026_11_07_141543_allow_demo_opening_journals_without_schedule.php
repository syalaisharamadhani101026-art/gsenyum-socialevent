<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('journal_entries', function (Blueprint $table): void {
            $table->unsignedBigInteger('event_schedule_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('journal_entries')->whereNull('event_schedule_id')->exists()) {
            throw new RuntimeException('Jurnal saldo awal tanpa jadwal sudah ada. Gunakan perbaikan maju agar riwayat tidak hilang.');
        }
        Schema::table('journal_entries', function (Blueprint $table): void {
            $table->unsignedBigInteger('event_schedule_id')->nullable(false)->change();
        });
    }
};
