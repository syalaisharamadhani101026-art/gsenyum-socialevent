<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservation_tickets', function (Blueprint $table): void {
            $table->dateTime('checked_in_at')->nullable()->after('holder_name');
            $table->string('checked_in_by', 100)->nullable()->after('checked_in_at');
            $table->string('checkin_notes', 255)->nullable()->after('checked_in_by');
        });

        Schema::table('reservations', function (Blueprint $table): void {
            $table->text('special_requests')->nullable()->after('quantity');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropColumn('special_requests');
        });

        Schema::table('reservation_tickets', function (Blueprint $table): void {
            $table->dropColumn(['checked_in_at', 'checked_in_by', 'checkin_notes']);
        });
    }
};
