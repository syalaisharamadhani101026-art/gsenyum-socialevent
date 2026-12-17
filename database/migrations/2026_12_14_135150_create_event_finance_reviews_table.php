<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_finance_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_schedule_id')->constrained()->restrictOnDelete();
            $table->foreignId('reviewed_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('previous_review_id')->nullable()->constrained('event_finance_reviews')->restrictOnDelete();
            $table->string('action', 20);
            $table->string('rule_version', 30);
            $table->text('note');
            $table->text('no_expense_reason')->nullable();
            $table->string('data_fingerprint', 64)->nullable();
            $table->timestamps();
            $table->index(['event_schedule_id', 'id']);
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('event_finance_reviews') && DB::table('event_finance_reviews')->exists()) {
            throw new RuntimeException('Riwayat peninjauan keuangan tidak boleh dihapus lewat rollback. Gunakan migrasi perbaikan maju.');
        }
        Schema::dropIfExists('event_finance_reviews');
    }
};
