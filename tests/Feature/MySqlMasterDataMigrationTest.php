<?php

namespace Tests\Feature;

use App\Models\EventCategory;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;
use Throwable;

class MySqlMasterDataMigrationTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_mysql_legacy_backfill_unique_category_and_foreign_key_protection(): void
    {
        if (getenv('RUN_MASTER_DATA_MYSQL_TESTS') !== '1') {
            $this->markTestSkipped('Opt-in RUN_MASTER_DATA_MYSQL_TESTS=1; hanya database senyumin_master_testing.');
        }
        $connection = config('database.connections.mysql');
        if (! in_array($connection['host'], ['127.0.0.1', 'localhost'], true)) {
            $this->markTestSkipped('Pengujian hanya diizinkan pada MySQL lokal.');
        }
        $connection['url'] = null;
        $connection['database'] = 'information_schema';
        $connection['prefix'] = '';
        config(['database.connections.master_test_server' => $connection]);
        try {
            DB::connection('master_test_server')->statement('CREATE DATABASE IF NOT EXISTS `senyumin_master_testing` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        } catch (Throwable $exception) {
            $this->markTestSkipped('MySQL testing tidak tersedia: '.get_class($exception));
        }
        $connection['database'] = 'senyumin_master_testing';
        $prefix = 'md_'.bin2hex(random_bytes(4)).'_';
        $connection['prefix'] = $prefix;
        config(['database.connections.master_mysql_testing' => $connection, 'database.default' => 'master_mysql_testing']);
        DB::setDefaultConnection('master_mysql_testing');
        $db = DB::connection();
        $this->assertSame('senyumin_master_testing', $db->getPdo()->query('SELECT DATABASE()')->fetchColumn());
        try {
            $this->assertSame(0, Artisan::call('migrate', ['--database' => 'master_mysql_testing',
                '--path' => 'database/migrations/2026_11_06_171211_create_event_management_tables.php', '--force' => true, '--no-interaction' => true]));
            $ids = [];
            foreach ([' Budaya   Lokal ', 'BUDAYA LOKAL', 'Budaya-Lokal', ''] as $category) {
                $ids[] = $db->table('event_masters')->insertGetId(['title' => 'Master Lama', 'category' => $category,
                    'description' => 'Tetap asli', 'image' => 'images/events/gala.jpg']);
            }
            $scheduleId = $db->table('event_schedules')->insertGetId(['event_master_id' => $ids[0], 'slug' => 'legacy', 'title' => 'Jadwal Lama',
                'category' => 'Kategori Jadwal Asli', 'description' => 'Deskripsi jadwal', 'image' => 'images/events/workshop.jpg',
                'date' => '2026-10-01', 'start_time' => '10:00', 'end_time' => '12:00', 'location' => 'Ballroom', 'price' => 100000, 'capacity' => 30]);
            $db->table('event_master_costs')->insert(['event_master_id' => $ids[0], 'name' => 'Estimasi Asli', 'amount' => 900000]);
            $db->table('event_schedule_costs')->insert(['event_schedule_id' => $scheduleId, 'name' => 'Salinan Asli', 'amount' => 850000]);
            $before = (array) $db->table('event_schedules')->find($scheduleId);
            $this->assertSame(0, Artisan::call('migrate', ['--database' => 'master_mysql_testing',
                '--path' => 'database/migrations/2026_11_09_212649_create_event_categories_and_link_masters.php', '--force' => true, '--no-interaction' => true]));
            $masters = $db->table('event_masters')->orderBy('id')->get();
            $this->assertSame($masters[0]->event_category_id, $masters[1]->event_category_id);
            $this->assertNotSame($masters[0]->event_category_id, $masters[2]->event_category_id);
            $this->assertNull($masters[3]->event_category_id);
            $this->assertSame(' Budaya   Lokal ', $masters[0]->category);
            $this->assertSame(2, $db->table('event_categories')->count());
            $this->assertSame($before, (array) $db->table('event_schedules')->find($scheduleId));
            $this->assertSame(900000, (int) $db->table('event_master_costs')->value('amount'));
            $this->assertSame(850000, (int) $db->table('event_schedule_costs')->value('amount'));
            try {
                EventCategory::create(['name' => ' budaya  lokal ']);
                $this->fail('Duplikasi kategori harus ditolak database.');
            } catch (UniqueConstraintViolationException) {
                $this->assertSame(2, $db->table('event_categories')->count());
            }
            try {
                $db->table('event_categories')->where('id', $masters[0]->event_category_id)->delete();
                $this->fail('Kategori yang digunakan harus dilindungi foreign key.');
            } catch (QueryException) {
                $this->assertSame(2, $db->table('event_categories')->count());
            }
            try {
                $db->table('event_masters')->where('id', $ids[0])->delete();
                $this->fail('Master yang digunakan harus dilindungi foreign key.');
            } catch (QueryException) {
                $this->assertSame($before, (array) $db->table('event_schedules')->find($scheduleId));
            }
        } finally {
            $db->statement('SET FOREIGN_KEY_CHECKS=0');
            foreach ($db->getSchemaBuilder()->getTableListing($db->getDatabaseName(), schemaQualified: false) as $table) {
                if (str_starts_with($table, $prefix)) {
                    $db->statement('DROP TABLE `'.str_replace('`', '``', $table).'`');
                }
            }
            $db->statement('SET FOREIGN_KEY_CHECKS=1');
            DB::disconnect('master_mysql_testing');
        }
    }
}
