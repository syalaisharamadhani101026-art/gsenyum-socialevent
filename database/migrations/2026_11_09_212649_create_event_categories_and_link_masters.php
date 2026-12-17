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
        Schema::create('event_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->char('name_key', 64)->unique();
            $table->timestamps();
        });
        if (DB::getDriverName() === 'sqlite') {
            // Inline REFERENCES avoids rebuilding a populated table and triggering child cascades in SQLite tests.
            $grammar = DB::connection()->getQueryGrammar();
            DB::statement('ALTER TABLE '.$grammar->wrapTable('event_masters').' ADD COLUMN event_category_id INTEGER NULL REFERENCES '.$grammar->wrapTable('event_categories').'(id) ON DELETE RESTRICT');
            Schema::table('event_masters', fn (Blueprint $table) => $table->index('event_category_id'));
        } else {
            Schema::table('event_masters', function (Blueprint $table): void {
                $table->foreignId('event_category_id')->nullable()->constrained('event_categories')->restrictOnDelete();
            });
        }
        DB::table('event_masters')->select(['id', 'category'])->orderBy('id')->chunkById(200, function ($masters): void {
            foreach ($masters as $master) {
                $name = trim(preg_replace('/\s+/u', ' ', (string) $master->category));
                if ($name === '') {
                    continue;
                }
                $key = hash('sha256', mb_strtolower($name, 'UTF-8'));
                $categoryId = DB::table('event_categories')->where('name_key', $key)->value('id');
                if (! $categoryId) {
                    $categoryId = DB::table('event_categories')->insertGetId([
                        'name' => $name, 'name_key' => $key, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                DB::table('event_masters')->where('id', $master->id)->update(['event_category_id' => $categoryId]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            Schema::table('event_masters', fn (Blueprint $table) => $table->dropIndex(['event_category_id']));
            DB::statement('ALTER TABLE '.DB::connection()->getQueryGrammar()->wrapTable('event_masters').' DROP COLUMN event_category_id');
        } else {
            Schema::table('event_masters', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('event_category_id');
            });
        }
        Schema::dropIfExists('event_categories');
    }
};
