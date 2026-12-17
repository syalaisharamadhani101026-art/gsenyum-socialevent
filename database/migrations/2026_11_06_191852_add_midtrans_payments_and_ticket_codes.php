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
        Schema::table('reservations', function (Blueprint $table): void {
            $table->boolean('payment_hold')->default(false);
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('seat_released_at')->nullable();
        });
        Schema::table('reservation_tickets', function (Blueprint $table): void {
            $table->string('code', 20)->nullable()->unique();
        });
        Schema::create('payment_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->restrictOnDelete();
            $table->string('order_id', 50)->unique();
            $table->unsignedBigInteger('amount');
            $table->string('currency', 3)->default('IDR');
            $table->string('status', 20)->default('creating');
            $table->text('snap_token')->nullable();
            $table->text('redirect_url')->nullable();
            $table->string('provider_transaction_id', 100)->nullable();
            $table->string('provider_status', 40)->nullable();
            $table->string('payment_type', 40)->nullable();
            $table->string('fraud_status', 40)->nullable();
            $table->string('problem', 100)->nullable();
            $table->dateTime('page_expires_at');
            $table->dateTime('creation_started_at');
            $table->dateTime('creation_claimed_at');
            $table->dateTime('verified_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->timestamps();
            $table->index(['closed_at', 'paid_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_attempts');
        Schema::table('reservation_tickets', function (Blueprint $table): void {
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });
        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropColumn(['payment_hold', 'paid_at', 'seat_released_at']);
        });
    }
};
