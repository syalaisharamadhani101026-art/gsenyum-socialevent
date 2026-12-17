<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banquet_inquiry_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('banquet_inquiry_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('from_status', 30);
            $table->string('to_status', 30);
            $table->text('internal_note')->nullable();
            $table->text('customer_message')->nullable();
            $table->timestamps();
            $table->index(['banquet_inquiry_id', 'id']);
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('banquet_inquiry_actions') && DB::table('banquet_inquiry_actions')->exists()) {
            throw new RuntimeException('Riwayat tindak lanjut Banquet tidak boleh dihapus lewat rollback.');
        }
        Schema::dropIfExists('banquet_inquiry_actions');
    }
};
