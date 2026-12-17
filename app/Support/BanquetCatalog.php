<?php

namespace App\Support;

use App\Models\BanquetPackage;
use Illuminate\Support\Facades\Schema;

class BanquetCatalog
{
    /** @return array<int, array<string, mixed>> */
    public static function defaults(): array
    {
        return [
            [
                'id' => 'wedding',
                'name' => 'Intimate Wedding & Engagement',
                'category' => 'Wedding',
                'price_per_pax' => 225000,
                'min_pax' => 50,
                'image' => 'images/events/intimate-wedding.jpg',
                'venue' => 'Poolside Sky Lounge & Diamond Ballroom',
                'venues' => ['Poolside Sky Lounge', 'Diamond Ballroom'],
                'description' => 'Momen sakral pernikahan intim dan lamaran penuh kehangatan di bawah langit Yogyakarta dengan perjamuan berkelas bintang empat.',
                'highlights' => [
                    'Prasmanan Kuliner Pilihan (Nusantara / Western)',
                    'Complimentary 1 Malam Menginap di Suite Room untuk Pengantin',
                    'Standard Audio System & Wireless Microphone',
                    'Pengaturan Meja Pelaminan & Meja Tamu Elegan',
                    'Free Flow Mineral Water & Welcome Drink',
                    'Akses Foto Eksklusif di Seluruh Area Hotel',
                ],
            ],
            [
                'id' => 'birthday',
                'name' => 'Celebration & Birthday Party',
                'category' => 'Celebration',
                'price_per_pax' => 125000,
                'min_pax' => 30,
                'image' => 'images/events/bistro-cafe.jpg',
                'venue' => 'Senyum Bistro & Cafe / Ruby Room',
                'venues' => ['Senyum Bistro & Cafe', 'Ruby Meeting Room'],
                'description' => 'Rayakan pertambahan usia, bridal shower, atau arisan keluarga dengan suasana hangat, hidangan lezat, dan fasilitas karaoke.',
                'highlights' => [
                    'Set Menu / Mini Buffet Spesial Chef Grand Senyum',
                    'Kue Ulang Tahun Signature Hotel Ukuran 20 cm',
                    'Sound System Standar & Layar Karaoke',
                    'Dekorasi Meja Pesta & Area Foto Cantik',
                    'Free Flow Infused Water, Teh, dan Kopi',
                ],
            ],
            [
                'id' => 'meeting',
                'name' => 'Corporate Meeting & Seminar',
                'category' => 'Corporate',
                'price_per_pax' => 110000,
                'min_pax' => 20,
                'image' => 'images/events/diamond-room.jpg',
                'venue' => 'Diamond Ballroom / Ruby Meeting Room',
                'venues' => ['Diamond Ballroom', 'Ruby Meeting Room'],
                'description' => 'Fasilitas pertemuan bisnis, lokakarya, dan gathering perusahaan dengan perangkat presentasi modern dan kenyamanan optimal.',
                'highlights' => [
                    'Layar Proyektor High-Lumen & Laser Pointer',
                    'Koneksi Internet High-Speed Business WiFi',
                    '2x Coffee Break dengan Aneka Snack & Pastry Tradisional',
                    '1x Makan Siang Prasmanan Lengkap di Restoran',
                    'Flipchart, Memo Pad, dan Pulpen Meeting untuk Peserta',
                ],
            ],
            [
                'id' => 'custom', 'name' => 'Custom Social Gathering', 'category' => 'Pertemuan',
                'price_per_pax' => 150000, 'min_pax' => 25, 'image' => 'images/events/dining.jpg',
                'venue' => 'Pilihan venue Grand Senyum',
                'venues' => ['Poolside Sky Lounge', 'Diamond Ballroom', 'Ruby Meeting Room', 'Senyum Bistro & Cafe'],
                'description' => 'Pengajuan pertemuan privat dengan kebutuhan yang akan dibahas bersama tim Banquet.',
                'highlights' => [],
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function packages(): array
    {
        if (! Schema::hasTable('banquet_packages')) {
            return self::defaults();
        }

        return BanquetPackage::available()->orderBy('id')->get()->map(fn (BanquetPackage $package): array => [
            'id' => $package->slug, 'name' => $package->name, 'category' => $package->category,
            'price_per_pax' => $package->price_per_pax, 'min_pax' => $package->min_pax,
            'image' => $package->image ?: 'images/events/dining.jpg', 'venue' => implode(' / ', $package->venues),
            'venues' => $package->venues, 'description' => $package->description, 'highlights' => $package->highlights,
        ])->all();
    }

    public static function findAvailable(string $slug): ?array
    {
        return collect(self::packages())->firstWhere('id', $slug);
    }
}
