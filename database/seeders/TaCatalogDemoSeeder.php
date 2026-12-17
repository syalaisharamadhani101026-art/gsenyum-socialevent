<?php

namespace Database\Seeders;

use App\Models\EventCategory;
use App\Models\EventMaster;
use App\Models\EventSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TaCatalogDemoSeeder extends Seeder
{
    public const PREFIX = 'demo-ta-catalog-202612';

    private const EVENTS = [
        [
            'slug' => self::PREFIX.'-coffee-brewing', 'title' => 'Coffee Brewing Class', 'category' => 'Kuliner',
            'description' => 'Pelajari dasar penyeduhan kopi dan kenali karakter rasa bersama instruktur dalam sesi praktik yang santai.',
            'image' => 'images/events/bistro-cafe.jpg', 'date' => '2026-12-18',
            'start_time' => '09:00:00', 'end_time' => '12:00:00', 'location' => 'Senyum Coffee Lounge',
            'price' => 200000, 'capacity' => 32,
        ],
        [
            'slug' => self::PREFIX.'-table-manners', 'title' => 'Table Manners Class', 'category' => 'Etiket & Kuliner',
            'description' => 'Latih etiket bersantap melalui simulasi jamuan yang dipandu dengan suasana hangat dan mudah diikuti.',
            'image' => 'images/events/table-manner.jpg', 'date' => '2026-12-21',
            'start_time' => '11:00:00', 'end_time' => '13:00:00', 'location' => 'Restoran Senyum',
            'price' => 175000, 'capacity' => 30,
        ],
        [
            'slug' => self::PREFIX.'-creative-flower', 'title' => 'Creative Flower Arrangement', 'category' => 'Seni & Lokakarya',
            'description' => 'Susun komposisi bunga untuk meja acara dalam lokakarya kreatif dengan panduan langkah demi langkah.',
            'image' => 'images/events/workshop.jpg', 'date' => '2026-12-24',
            'start_time' => '14:00:00', 'end_time' => '16:00:00', 'location' => 'Ruang Melati',
            'price' => 250000, 'capacity' => 24,
        ],
        [
            'slug' => self::PREFIX.'-public-speaking', 'title' => 'Public Speaking Workshop', 'category' => 'Pengembangan Diri',
            'description' => 'Bangun kepercayaan diri melalui latihan menyusun pesan, berbicara, dan menerima umpan balik langsung.',
            'image' => 'images/events/diamond-room.jpg', 'date' => '2026-12-28',
            'start_time' => '15:00:00', 'end_time' => '17:00:00', 'location' => 'Ruang Cempaka',
            'price' => 150000, 'capacity' => 36,
        ],
    ];

    public function run(): void
    {
        throw new RuntimeException('Gunakan demo:catalog-seed untuk memeriksa target, backup, dan konflik.');
    }

    /** @return array<int, array<string, int|string>> */
    public function fixtures(): array
    {
        return self::EVENTS;
    }

    /** @return array{create: int, existing: int, conflicts: array<int, string>, rows: array<int, array<string, mixed>>} */
    public function plan(): array
    {
        $plan = ['create' => 0, 'existing' => 0, 'conflicts' => [], 'rows' => []];
        $now = CarbonImmutable::now('Asia/Jakarta');

        foreach ($this->fixtures() as $event) {
            $category = EventCategory::where('name_key', EventCategory::nameKey($event['category']))->first();
            $masters = EventMaster::with('eventCategory')->where('title', $event['title'])->get();
            $master = $masters->count() === 1 ? $masters->first() : null;
            $schedule = EventSchedule::where('slug', $event['slug'])->first();
            $startsAt = CarbonImmutable::parse($event['date'].' '.$event['start_time'], 'Asia/Jakarta');

            if ($masters->count() > 1 || ($master && $master->eventCategory?->name_key !== EventCategory::nameKey($event['category']))) {
                $plan['conflicts'][] = $event['slug'].': Master Acara tidak tunggal atau kategorinya berbeda.';
            }
            if (! is_file(public_path($event['image']))) {
                $plan['conflicts'][] = $event['slug'].': aset ilustrasi lokal tidak tersedia.';
            }

            if ($schedule) {
                if (! $master || $schedule->event_master_id !== $master->id || ! $this->matches($schedule, $event)) {
                    $plan['conflicts'][] = $event['slug'].': jadwal fixture telah berubah; tidak ditimpa.';
                }
                $plan['existing']++;
            } else {
                if (EventSchedule::where('title', $event['title'])->whereDate('date', $event['date'])->exists()) {
                    $plan['conflicts'][] = $event['slug'].': judul dan tanggal sudah dipakai jadwal lain.';
                }
                if ($startsAt->format('Y-m') !== $now->format('Y-m') || $startsAt->lessThanOrEqualTo($now)) {
                    $plan['conflicts'][] = $event['slug'].': tanggal tidak lagi berada di masa depan pada bulan berjalan WIB.';
                }
                $plan['create']++;
            }

            $plan['rows'][] = [
                ...$event, 'category_source' => $category ? 'gunakan kembali' : 'buat',
                'master_source' => $master ? 'gunakan kembali' : 'buat',
                'schedule_source' => $schedule ? 'sudah ada' : 'buat',
                'available' => $schedule?->publicAvailableSeats() ?? $event['capacity'],
            ];
        }

        return $plan;
    }

    /** @return array{create: int, existing: int, conflicts: array<int, string>, rows: array<int, array<string, mixed>>} */
    public function apply(): array
    {
        return DB::transaction(function (): array {
            $plan = $this->plan();
            if ($plan['conflicts'] !== []) {
                throw new RuntimeException('Fixture katalog tidak aman diterapkan: '.implode(' ', $plan['conflicts']));
            }

            foreach ($this->fixtures() as $event) {
                if (EventSchedule::where('slug', $event['slug'])->exists()) {
                    continue;
                }

                $category = EventCategory::where('name_key', EventCategory::nameKey($event['category']))->first();
                if (! $category) {
                    $category = EventCategory::create(['name' => $event['category']]);
                }
                $master = EventMaster::where('title', $event['title'])->first();
                if (! $master) {
                    $master = EventMaster::create([
                        'title' => $event['title'], 'event_category_id' => $category->id,
                        'category' => $category->name, 'description' => $event['description'], 'image' => $event['image'],
                    ]);
                }

                $schedule = new EventSchedule(collect($event)->only([
                    'title', 'category', 'description', 'image', 'date', 'start_time', 'end_time',
                    'location', 'price', 'capacity',
                ])->all());
                $schedule->event_master_id = $master->id;
                $schedule->slug = $event['slug'];
                $schedule->status = EventSchedule::PUBLISHED;
                $schedule->save();
                $schedule->costs()->createMany($master->costs()->get()->map(fn ($cost): array => [
                    'name' => $cost->name, 'amount' => $cost->amount,
                ])->all());
            }

            return $this->plan();
        }, 3);
    }

    /** @param array<string, int|string> $event */
    private function matches(EventSchedule $schedule, array $event): bool
    {
        foreach (['title', 'category', 'description', 'image', 'location', 'price', 'capacity'] as $field) {
            if ($event[$field] !== $schedule->$field) {
                return false;
            }
        }

        return $schedule->date->format('Y-m-d') === $event['date']
            && substr($schedule->start_time, 0, 8) === $event['start_time']
            && substr($schedule->end_time, 0, 8) === $event['end_time']
            && $schedule->status === EventSchedule::PUBLISHED
            && $schedule->completed_at === null && $schedule->occurred_on === null;
    }
}
