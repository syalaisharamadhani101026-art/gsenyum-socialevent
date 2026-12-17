<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_checkin_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reservation_ticket_id')->constrained()->restrictOnDelete();
            $table->foreignId('admin_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('admin_name');
            $table->string('action', 20);
            $table->dateTime('occurred_at');
            $table->string('note', 255)->nullable();
            $table->dateTime('prior_checked_in_at')->nullable();
            $table->string('prior_staff_name', 100)->nullable();
            $table->string('prior_note', 255)->nullable();
            $table->timestamps();
            $table->index(['reservation_ticket_id', 'occurred_at'], 'ticket_checkin_ticket_time_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_checkin_actions');
    }
};
