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
        Schema::create('accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('group', 30);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('event_expenses', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('event_schedule_id')->constrained()->restrictOnDelete();
            $table->foreignId('event_schedule_cost_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('estimate_name', 150)->nullable();
            $table->unsignedBigInteger('estimate_amount')->nullable();
            $table->string('description', 1000);
            $table->date('paid_on');
            $table->unsignedBigInteger('amount');
            $table->foreignId('expense_account_id')->constrained('accounts')->restrictOnDelete();
            $table->foreignId('funding_account_id')->constrained('accounts')->restrictOnDelete();
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('posted_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('posted_at')->nullable();
            $table->timestamps();
            $table->index(['event_schedule_id', 'paid_on']);
            $table->index(['status', 'paid_on']);
        });
        Schema::create('journal_entries', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('event_expense_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('event_schedule_id')->constrained()->restrictOnDelete();
            $table->date('entry_date');
            $table->string('description', 1000);
            $table->foreignId('posted_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::create('journal_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('journal_entry_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('position');
            $table->foreignId('account_id')->constrained()->restrictOnDelete();
            $table->string('account_code', 30);
            $table->string('account_name', 150);
            $table->string('account_group', 30);
            $table->unsignedBigInteger('debit')->default(0);
            $table->unsignedBigInteger('credit')->default(0);
            $table->timestamps();
            $table->unique(['journal_entry_id', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('event_expenses');
        Schema::dropIfExists('accounts');
    }
};
