<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_schedule_id')->constrained()->restrictOnDelete();
            $table->string('code', 40)->unique();
            $table->uuid('form_token')->unique();
            $table->char('owner_hash', 64);
            $table->string('buyer_name', 150);
            $table->string('buyer_email', 255);
            $table->string('buyer_whatsapp', 20);
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('total');
            $table->string('status', 20)->default('pending');
            $table->dateTime('expires_at');
            $table->timestamps();
            $table->index(['event_schedule_id', 'status', 'expires_at'], 'reservations_seat_holds_index');
            $table->index(['status', 'expires_at'], 'reservations_status_expiry_index');
        });
        Schema::create('reservation_tickets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->string('holder_name', 150);
            $table->timestamps();
            $table->unique(['reservation_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_tickets');
        Schema::dropIfExists('reservations');
    }
};
