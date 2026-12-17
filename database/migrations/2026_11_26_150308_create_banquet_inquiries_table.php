<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banquet_inquiries', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('package_type', 50);
            $table->string('package_name', 150);
            $table->string('venue_name', 100);
            $table->date('event_date');
            $table->unsignedInteger('pax');
            $table->unsignedBigInteger('estimated_cost');
            $table->string('contact_name', 150);
            $table->string('contact_email', 255);
            $table->string('contact_whatsapp', 30);
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('new');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banquet_inquiries');
    }
};
