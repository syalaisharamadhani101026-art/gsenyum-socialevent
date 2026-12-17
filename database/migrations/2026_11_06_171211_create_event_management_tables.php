<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_masters', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 200);
            $table->string('category', 100);
            $table->text('description');
            $table->string('image')->default('images/events/gala.jpg');
            $table->timestamps();
        });
        Schema::create('event_master_costs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_master_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->unsignedBigInteger('amount');
            $table->timestamps();
        });
        Schema::create('event_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_master_id')->constrained()->restrictOnDelete();
            $table->string('slug')->unique();
            $table->string('title', 200);
            $table->string('category', 100);
            $table->text('description');
            $table->string('image');
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('location', 200);
            $table->unsignedBigInteger('price');
            $table->unsignedInteger('capacity');
            $table->string('status', 20)->default('draft');
            $table->timestamps();
            $table->index(['status', 'date', 'start_time']);
        });
        Schema::create('event_schedule_costs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_schedule_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->unsignedBigInteger('amount');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_schedule_costs');
        Schema::dropIfExists('event_schedules');
        Schema::dropIfExists('event_master_costs');
        Schema::dropIfExists('event_masters');
    }
};
