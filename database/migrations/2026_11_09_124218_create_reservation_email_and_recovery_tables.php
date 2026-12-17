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
        Schema::create('reservation_emails', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reservation_id')->unique()->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('pending')->index();
            $table->dateTime('queued_at')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->string('problem', 40)->nullable();
            $table->timestamps();
        });
        Schema::create('reservation_recoveries', function (Blueprint $table): void {
            $table->id();
            $table->char('token_hash', 64)->unique();
            $table->char('email_hash', 64);
            $table->dateTime('expires_at')->index();
            $table->dateTime('prepared_at')->nullable();
            $table->dateTime('consumed_at')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->string('problem', 40)->nullable();
            $table->timestamps();
        });
        Schema::create('recovery_reservations', function (Blueprint $table): void {
            $table->foreignId('recovery_id')->constrained('reservation_recoveries')->cascadeOnDelete();
            $table->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $table->primary(['recovery_id', 'reservation_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recovery_reservations');
        Schema::dropIfExists('reservation_recoveries');
        Schema::dropIfExists('reservation_emails');
    }
};
