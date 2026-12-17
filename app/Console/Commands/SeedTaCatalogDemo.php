<?php

namespace App\Console\Commands;

use Database\Seeders\TaCatalogDemoSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

#[Signature('demo:catalog-seed {--apply : Terapkan fixture setelah backup} {--dry-run : Pratinjau tanpa menulis} {--backup-file= : Berkas backup database demo yang telah diverifikasi}')]
#[Description('Pratinjau atau terapkan empat jadwal katalog capture TA pada database demo')]
class SeedTaCatalogDemo extends Command
{
    public function handle(TaCatalogDemoSeeder $seeder): int
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $configuredDatabase = $connection->getDatabaseName();

        try {
            $database = $driver === 'mysql'
                ? ($connection->selectOne('select database() as name')->name ?? null)
                : $configuredDatabase;
        } catch (Throwable) {
            $this->error('Koneksi database tidak tersedia. Tidak ada data ditulis.');

            return self::FAILURE;
        }

        $testing = app()->environment('testing') && $driver === 'sqlite' && $database === ':memory:';
        $demo = $driver === 'mysql' && $configuredDatabase === 'senyumin_defense_demo'
            && $database === 'senyumin_defense_demo'
            && in_array(config('database.connections.'.$connection->getName().'.host'), ['127.0.0.1', 'localhost'], true);
        if (! $testing && ! $demo) {
            $this->error('Target ditolak. Hanya MySQL lokal senyumin_defense_demo atau SQLite :memory: saat testing yang diizinkan.');

            return self::FAILURE;
        }
        if ($this->option('apply') && $this->option('dry-run')) {
            $this->error('Pilih salah satu mode: --dry-run atau --apply.');

            return self::FAILURE;
        }
        foreach (['event_categories', 'event_masters', 'event_schedules', 'event_master_costs', 'event_schedule_costs'] as $table) {
            if (! Schema::hasTable($table)) {
                $this->error('Skema acara belum lengkap. Tabel tidak tersedia: '.$table);

                return self::FAILURE;
            }
        }

        try {
            $plan = $seeder->plan();
            $this->line('Target efektif: '.$driver.' / '.$database.'; fixture '.TaCatalogDemoSeeder::PREFIX.'.');
            foreach ($plan['rows'] as $row) {
                $this->line($row['title'].' | '.$row['date'].' '.$row['start_time'].'–'.$row['end_time'].' WIB | '.$row['category']
                    .' ('.$row['category_source'].') | master '.$row['master_source'].' | jadwal '.$row['schedule_source']
                    .' | Tayang, pendaftaran terbuka | Rp '.number_format($row['price'], 0, ',', '.').' | kuota '
                    .$row['capacity'].' | tersedia '.$row['available'].' | '.$row['image']);
            }
            $this->line('Jadwal baru: '.$plan['create'].'; sudah ada: '.$plan['existing'].'; konflik: '.count($plan['conflicts']).'.');
            if ($plan['conflicts'] !== []) {
                foreach ($plan['conflicts'] as $conflict) {
                    $this->error($conflict);
                }

                return self::FAILURE;
            }
            if (! $this->option('apply')) {
                $this->info('Dry-run selesai; tidak ada data ditulis. Harga adalah angka demonstrasi, bukan tarif resmi hotel.');

                return self::SUCCESS;
            }
            if ($demo) {
                $backup = (string) $this->option('backup-file');
                if ($backup === '' || ! is_file($backup) || filesize($backup) === 0) {
                    $this->error('Apply demo memerlukan --backup-file yang menunjuk backup nonkosong dan telah diverifikasi.');

                    return self::FAILURE;
                }
            }
            $after = $seeder->apply();
            $this->info('Apply selesai: '.$after['existing'].' jadwal fixture ada, '.$after['create'].' belum ada, 0 konflik.');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error('Fixture gagal; transaksi dibatalkan. Periksa konflik/prasyarat lalu jalankan dry-run kembali.');

            return self::FAILURE;
        }
    }
}
