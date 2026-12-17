<?php

namespace App\Support;

class AdminNavigation
{
    public const ACTIVE_ROUTES = [
        'kategori-acara' => 'admin.categories.index',
        'master-acara' => 'admin.masters.index',
        'jadwal-acara' => 'admin.schedules.index',
        'inquiry-paket' => 'admin.packages.inquiries',
        'master-paket' => 'admin.packages.master.index',
        'validasi-tiket' => 'admin.checkin.index',
        'pembayaran-midtrans' => 'admin.payments.index',
        'daftar-akun' => 'admin.accounts.index',
        'beban-acara' => 'admin.expenses.index',
        'jurnal-umum' => 'admin.reports.journal',
        'buku-besar' => 'admin.reports.ledger',
        'laporan-beban' => 'admin.reports.expenses',
        'pendapatan' => 'admin.reports.revenue',
        'laba-rugi' => 'admin.reports.profit-loss',
    ];

    /** @return array<string, array<string, array{label: string, icon: string, description: string}>> */
    public static function groups(): array
    {
        return [
            'Master Data' => [
                'kategori-acara' => ['label' => 'Kategori Acara', 'icon' => 'list', 'description' => 'Kelola kategori publik yang digunakan Master Acara.'],
                'master-acara' => ['label' => 'Master Acara', 'icon' => 'calendar', 'description' => 'Kelola informasi dasar social event yang dapat digunakan kembali untuk beberapa jadwal.'],
                'master-paket' => ['label' => 'Master Paket Banquet', 'icon' => 'building', 'description' => 'Kelola harga indikatif, minimum peserta, venue, dan fasilitas paket.'],
                'daftar-akun' => ['label' => 'Daftar Akun (COA)', 'icon' => 'list', 'description' => 'Siapkan akun pendapatan dan beban social event.'],
            ],
            'Transaksi' => [
                'jadwal-acara' => ['label' => 'Penjualan Ticket Acara', 'icon' => 'clock', 'description' => 'Atur jadwal, lokasi, harga, dan kuota untuk setiap pelaksanaan acara.'],
                'inquiry-paket' => ['label' => 'Pengajuan Banquet', 'icon' => 'calendar', 'description' => 'Tinjau pengajuan dan tindak lanjut paket Banquet.'],
                'validasi-tiket' => ['label' => 'Validasi & Check-in Tiket', 'icon' => 'ticket', 'description' => 'Verifikasi dan check-in kehadiran tamu di venue acara secara real-time.'],
                'pembayaran-midtrans' => ['label' => 'Pembayaran Ticket', 'icon' => 'card', 'description' => 'Verifikasi dan pantau pembayaran tiket melalui Midtrans Sandbox.'],
                'beban-acara' => ['label' => 'Beban Acara', 'icon' => 'receipt', 'description' => 'Catat estimasi dan realisasi beban pada setiap jadwal acara.'],
            ],
            'Laporan Keuangan' => [
                'pendapatan' => ['label' => 'Laporan Pendapatan', 'icon' => 'trend', 'description' => 'Telusuri pendapatan Social Event yang sudah diakui dari jurnal diposting.'],
                'jurnal-umum' => ['label' => 'Jurnal Umum', 'icon' => 'book', 'description' => 'Tinjau jurnal transaksi social event.'],
                'buku-besar' => ['label' => 'Buku Besar', 'icon' => 'list', 'description' => 'Telusuri mutasi dan saldo setiap akun social event.'],
                'laba-rugi' => ['label' => 'Laba Rugi', 'icon' => 'balance', 'description' => 'Tinjau pendapatan, biaya langsung, laba kotor, dan laba operasional per acara.'],
                'laporan-beban' => ['label' => 'Laporan Beban', 'icon' => 'receipt', 'description' => 'Lihat rincian beban sebagai pendukung laporan keuangan.'],
            ],
        ];
    }
}
