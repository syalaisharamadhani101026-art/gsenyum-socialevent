<?php

namespace App\Console\Commands;

use App\Support\AccountingReports;
use App\Support\DashboardSummary;
use Database\Seeders\B6BanquetDemoSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

#[Signature('demo:b6-seed {--apply : Terapkan fixture setelah pratinjau dan backup} {--dry-run : Pratinjau tanpa menulis} {--backup-file= : Berkas backup database demo yang telah diverifikasi}')]
#[Description('Pratinjau atau terapkan fixture Banquet B6 sintetis pada database yang diizinkan')]
class SeedB6Demo extends Command
{
    public function handle(B6BanquetDemoSeeder $seeder, AccountingReports $reports, DashboardSummary $dashboard): int
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $configuredDatabase = $connection->getDatabaseName();
        if ($driver === 'mysql' && $configuredDatabase !== 'senyumin_defense_demo') {
            $this->error('Target ditolak. Database efektif bukan database demo yang diizinkan.');

            return self::FAILURE;
        }
        try {
            $database = $driver === 'mysql'
                ? ($connection->selectOne('select database() as name')->name ?? null)
                : $configuredDatabase;
        } catch (Throwable) {
            $this->error('Koneksi database demo tidak tersedia; tidak ada data ditulis.');

            return self::FAILURE;
        }
        $testing = app()->environment('testing') && $driver === 'sqlite' && $database === ':memory:';
        $demo = $driver === 'mysql' && $database === 'senyumin_defense_demo'
            && in_array(config('database.connections.'.$connection->getName().'.host'), ['127.0.0.1', 'localhost'], true);
        if (! $testing && ! $demo) {
            $this->error('Target ditolak. Hanya MySQL senyumin_defense_demo atau SQLite :memory: saat testing yang diizinkan.');

            return self::FAILURE;
        }
        if ($this->option('apply') && $this->option('dry-run')) {
            $this->error('Pilih salah satu mode: --dry-run atau --apply.');

            return self::FAILURE;
        }
        $this->line('Target: '.$driver.' / '.$database.' · 1–14 Desember 2026 WIB · prefix '.B6BanquetDemoSeeder::PREFIX);
        if (! Schema::hasTable('banquet_packages') || ! Schema::hasTable('banquet_inquiry_actions')
            || ! Schema::hasColumn('banquet_inquiries', 'package_rate')) {
            $this->error('Migrasi Master Paket dan riwayat tindak lanjut B6 belum diterapkan.');

            return self::FAILURE;
        }
        if (! Schema::hasTable('event_finance_reviews')) {
            $this->warn('Migrasi peninjauan keuangan B5 belum diterapkan; fixture B6 Banquet tetap dapat dipratinjau.');
        }
        try {
            $plan = $seeder->plan();
            $this->line('Pengajuan: '.$plan['create'].' akan dibuat, '.$plan['existing'].' sudah ada, '.count($plan['conflicts']).' konflik.');
            $this->line('Status: '.json_encode($plan['statuses'], JSON_UNESCAPED_UNICODE));
            $this->line('Referensi: '.implode(', ', $plan['references']));
            $this->line('Jumlah estimasi indikatif: Rp '.number_format($plan['estimate'], 0, ',', '.').'; bukan pendapatan.');
            if ($plan['conflicts'] !== []) {
                $this->error('Konflik fixture: '.implode(', ', $plan['conflicts']).'. Tidak ada data yang ditimpa.');

                return self::FAILURE;
            }
            $filters = ['from' => '2026-12-01', 'to' => '2026-12-14'];
            $financial = $reports->dashboard($filters);
            $expenses = $reports->expenses($filters);
            $tickets = $dashboard->forPeriod($filters)['tickets'];
            $this->line('Angka database yang sudah tercatat pada periode: pendapatan jurnal Rp '.number_format($financial['revenue'], 0, ',', '.')
                .'; beban tanggal jurnal Rp '.number_format($financial['expenses'], 0, ',', '.')
                .'; beban paid_on Rp '.number_format($expenses['totals']['actual'], 0, ',', '.').'.');
            $this->line('Laba operasional periode: '.($financial['complete']
                ? 'Rp '.number_format($financial['operating_profit'], 0, ',', '.') : 'Belum lengkap karena akun jurnal belum dipetakan').'.');
            $this->line('Pelaksanaan: '.$tickets['performances'].'; tiket sah: '.$tickets['sold'].' (Sandbox '.$tickets['sandbox'].'); kapasitas: '.$tickets['capacity'].'; check-in saat ini: '.$tickets['checked_in'].'.');
            $this->line('Fixture B6 ini membuat 0 pembayaran, 0 tiket, 0 realisasi, dan 0 jurnal. Angka keuangan di atas bukan hasil fixture Banquet.');
            if (! $this->option('apply')) {
                $this->info('Pratinjau selesai tanpa penulisan. Untuk demo, siapkan backup dan gunakan --apply --backup-file=PATH.');

                return self::SUCCESS;
            }
            if ($demo) {
                $backup = (string) $this->option('backup-file');
                if ($backup === '' || ! is_file($backup) || filesize($backup) === 0) {
                    $this->error('Apply demo memerlukan --backup-file yang menunjuk backup nonkosong dan sudah diverifikasi.');

                    return self::FAILURE;
                }
            }
            $password = $testing ? Str::random(32) : (string) $this->secret('Masukkan sandi sementara akun pelanggan fixture B6 (tidak ditampilkan)');
            if (mb_strlen($password) < 12) {
                $this->error('Sandi fixture minimal 12 karakter. Tidak ada data ditulis.');

                return self::FAILURE;
            }
            $after = $seeder->apply($password);
            $this->info('Apply selesai: '.$after['existing'].' pengajuan fixture ada, '.$after['create'].' belum ada, 0 konflik.');
            $this->line('Akun pelanggan fixture terverifikasi bersifat sintetis; tidak ada email atau job yang dibuat.');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error('Fixture gagal. Tidak ada data fixture yang ditimpa; periksa prasyarat dan konflik, lalu ulangi pratinjau.');

            return self::FAILURE;
        }
    }
}
