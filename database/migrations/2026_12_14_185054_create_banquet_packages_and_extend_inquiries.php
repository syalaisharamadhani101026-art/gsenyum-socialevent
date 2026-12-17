<?php

use App\Support\BanquetCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banquet_packages', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 50)->unique();
            $table->string('name', 150);
            $table->string('category', 80);
            $table->unsignedBigInteger('price_per_pax');
            $table->unsignedInteger('min_pax');
            $table->string('image', 255)->nullable();
            $table->text('description');
            $table->json('venues');
            $table->json('highlights');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        foreach (BanquetCatalog::defaults() as $package) {
            DB::table('banquet_packages')->insert([
                'slug' => $package['id'], 'name' => $package['name'], 'category' => $package['category'],
                'price_per_pax' => $package['price_per_pax'], 'min_pax' => $package['min_pax'],
                'image' => $package['image'], 'description' => $package['description'],
                'venues' => json_encode($package['venues'], JSON_THROW_ON_ERROR),
                'highlights' => json_encode($package['highlights'], JSON_THROW_ON_ERROR),
                'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        Schema::table('banquet_inquiries', function (Blueprint $table): void {
            $table->foreignId('banquet_package_id')->nullable()->constrained('banquet_packages')->nullOnDelete();
            $table->unsignedBigInteger('package_rate')->nullable();
            $table->unsignedInteger('package_min_pax')->nullable();
            $table->json('package_highlights')->nullable();
            $table->string('form_token', 36)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('banquet_inquiries', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('banquet_package_id');
            $table->dropColumn(['package_rate', 'package_min_pax', 'package_highlights', 'form_token']);
        });
        Schema::dropIfExists('banquet_packages');
    }
};
