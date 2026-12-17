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
        Schema::create('social_event_account_mappings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('receipt_account_id')->constrained('accounts', indexName: 'se_mapping_receipt_fk')->restrictOnDelete();
            $table->foreignId('advance_account_id')->constrained('accounts', indexName: 'se_mapping_advance_fk')->restrictOnDelete();
            $table->foreignId('revenue_account_id')->constrained('accounts', indexName: 'se_mapping_revenue_fk')->restrictOnDelete();
            $table->foreignId('updated_by')->constrained('users', indexName: 'se_mapping_admin_fk')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::table('event_schedules', function (Blueprint $table): void {
            $table->date('occurred_on')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->restrictOnDelete();
        });
        Schema::table('payment_attempts', function (Blueprint $table): void {
            $table->string('environment', 20)->default('unknown');
            $table->dateTime('effective_paid_at')->nullable();
            $table->string('effective_time_source', 30)->nullable();
            $table->string('advance_status', 20)->default('legacy');
            $table->string('advance_problem', 50)->nullable();
            $table->string('revenue_status', 20)->default('legacy');
            $table->string('revenue_problem', 50)->nullable();
        });
        Schema::table('journal_entries', function (Blueprint $table): void {
            $table->unsignedBigInteger('event_expense_id')->nullable()->change();
            $table->unsignedBigInteger('posted_by')->nullable()->change();
            $table->string('kind', 20)->default('expense');
            $table->foreignId('reservation_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('payment_attempt_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('advance_journal_id')->nullable()->unique()->constrained('journal_entries')->restrictOnDelete();
            $table->unique(['reservation_id', 'kind'], 'journal_reservation_kind_unique');
            $table->unique(['payment_attempt_id', 'kind'], 'journal_payment_kind_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('journal_entries')->where('kind', '!=', 'expense')->exists()) {
            throw new RuntimeException('Jurnal uang muka/pendapatan sudah ada. Gunakan migrasi perbaikan maju agar riwayat tidak hilang.');
        }
        Schema::table('journal_entries', function (Blueprint $table): void {
            $table->dropUnique('journal_reservation_kind_unique');
            $table->dropUnique('journal_payment_kind_unique');
            $table->dropConstrainedForeignId('advance_journal_id');
            $table->dropConstrainedForeignId('payment_attempt_id');
            $table->dropConstrainedForeignId('reservation_id');
            $table->dropColumn('kind');
            $table->unsignedBigInteger('event_expense_id')->nullable(false)->change();
            $table->unsignedBigInteger('posted_by')->nullable(false)->change();
        });
        Schema::table('payment_attempts', function (Blueprint $table): void {
            $table->dropColumn(['environment', 'effective_paid_at', 'effective_time_source', 'advance_status', 'advance_problem', 'revenue_status', 'revenue_problem']);
        });
        Schema::table('event_schedules', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('completed_by');
            $table->dropColumn(['occurred_on', 'completed_at']);
        });
        Schema::dropIfExists('social_event_account_mappings');
    }
};
