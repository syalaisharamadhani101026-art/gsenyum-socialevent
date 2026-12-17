<?php

namespace Tests\Feature;

use App\Models\BanquetInquiry;
use App\Models\BanquetPackage;
use Database\Seeders\B6BanquetDemoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use RuntimeException;
use Tests\TestCase;
use Throwable;

class B6MySqlMigrationTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_mysql_migrations_preserve_legacy_data_and_repeatable_fixture(): void
    {
        if (getenv('RUN_B6_MYSQL_TESTS') !== '1') {
            $this->markTestSkipped('Opt-in RUN_B6_MYSQL_TESTS=1; hanya senyumin_b6_testing.');
        }
        $connection = config('database.connections.mysql');
        if (! in_array($connection['host'], ['127.0.0.1', 'localhost'], true)) {
            $this->markTestSkipped('MySQL testing harus lokal.');
        }
        $connection['url'] = null;
        $connection['database'] = 'information_schema';
        $connection['prefix'] = '';
        config(['database.connections.b6_test_server' => $connection]);
        try {
            DB::connection('b6_test_server')->statement('CREATE DATABASE IF NOT EXISTS senyumin_b6_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        } catch (Throwable $exception) {
            $this->markTestSkipped('MySQL testing tidak tersedia: '.get_class($exception));
        }
        $connection['database'] = 'senyumin_b6_testing';
        $prefix = 'b6_'.bin2hex(random_bytes(4)).'_';
        $connection['prefix'] = $prefix;
        config(['database.connections.b6_mysql_testing' => $connection, 'database.default' => 'b6_mysql_testing']);
        DB::setDefaultConnection('b6_mysql_testing');
        $database = DB::connection();
        $this->assertSame('senyumin_b6_testing', $database->getPdo()->query('SELECT DATABASE()')->fetchColumn());
        try {
            foreach (['0001_01_01_000000_create_users_table.php',
                '2026_11_06_092711_add_is_admin_to_users_table.php',
                '2026_11_26_150308_create_banquet_inquiries_table.php'] as $migration) {
                $this->migrateFile($migration);
            }
            $legacy = [
                'code' => 'INQ-B6-MYSQL-LEGACY', 'package_type' => 'wedding', 'package_name' => 'Paket Historis',
                'venue_name' => 'Ruang Lama', 'event_date' => '2027-01-15', 'pax' => 50,
                'estimated_cost' => 10000000, 'contact_name' => 'Pemohon Lama',
                'contact_email' => 'legacy@example.test', 'contact_whatsapp' => '080000000001',
                'status' => 'contacted', 'created_at' => '2026-12-01 09:00:00', 'updated_at' => '2026-12-01 09:00:00',
            ];
            $legacyId = $database->table('banquet_inquiries')->insertGetId($legacy);
            $this->migrateFile('2026_12_14_185054_create_banquet_packages_and_extend_inquiries.php');
            $this->migrateFile('2026_12_14_185059_create_banquet_inquiry_actions_table.php');
            $this->assertSame(4, BanquetPackage::count());
            $historical = BanquetInquiry::findOrFail($legacyId);
            $this->assertSame('Paket Historis', $historical->package_name);
            $this->assertSame('Diproses', $historical->statusLabel());
            $this->assertNull($historical->package_rate);
            $this->assertNull($historical->banquet_package_id);
            $this->assertSame(0, $historical->actions()->count());
            $token = '123e4567-e89b-42d3-a456-426614174000';
            $database->table('banquet_inquiries')->insert([...$legacy, 'code' => 'INQ-B6-MYSQL-ONE', 'form_token' => $token]);
            try {
                $database->table('banquet_inquiries')->insert([...$legacy, 'code' => 'INQ-B6-MYSQL-TWO', 'form_token' => $token]);
                $this->fail('UNIQUE form_token harus menolak duplikasi.');
            } catch (UniqueConstraintViolationException) {
                $this->assertSame(2, BanquetInquiry::count());
            }
            try {
                $database->table('banquet_inquiry_actions')->insert([
                    'banquet_inquiry_id' => 99999999, 'from_status' => 'new', 'to_status' => 'contacted',
                ]);
                $this->fail('Foreign key riwayat harus menolak sumber yang tidak ada.');
            } catch (QueryException) {
                $this->assertSame(0, $historical->actions()->count());
            }
            $seeder = app(B6BanquetDemoSeeder::class);
            $seeder->apply('SandiDemoB6Testing2026!');
            $seeder->apply('SandiDemoB6Testing2026!');
            $this->assertSame(6, $seeder->plan()['existing']);
            $this->assertSame(8, BanquetInquiry::count());
            $fixture = BanquetInquiry::where('code', B6BanquetDemoSeeder::PREFIX.'-03')->firstOrFail();
            $fixture->update(['notes' => 'Sengaja diubah dalam testing']);
            try {
                $seeder->apply('SandiDemoB6Testing2026!');
                $this->fail('Konflik fixture harus ditolak.');
            } catch (RuntimeException) {
                $this->assertSame('Sengaja diubah dalam testing', $fixture->fresh()->notes);
                $this->assertSame(8, BanquetInquiry::count());
            }
            $this->assertSame('contacted', $historical->fresh()->status);
        } finally {
            $database->statement('SET FOREIGN_KEY_CHECKS=0');
            foreach ($database->getSchemaBuilder()->getTableListing($database->getDatabaseName(), schemaQualified: false) as $table) {
                if (str_starts_with($table, $prefix)) {
                    $database->statement('DROP TABLE '.$table);
                }
            }
            $database->statement('SET FOREIGN_KEY_CHECKS=1');
            DB::disconnect('b6_mysql_testing');
        }
    }

    private function migrateFile(string $file): void
    {
        $this->assertSame(0, Artisan::call('migrate', [
            '--database' => 'b6_mysql_testing', '--path' => 'database/migrations/'.$file,
            '--force' => true, '--no-interaction' => true,
        ]));
    }
}
