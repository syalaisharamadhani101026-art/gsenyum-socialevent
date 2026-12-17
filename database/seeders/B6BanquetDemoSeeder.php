<?php

namespace Database\Seeders;

use App\Models\BanquetInquiry;
use App\Models\BanquetPackage;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class B6BanquetDemoSeeder extends Seeder
{
    public const PREFIX = 'DEMO-B6-202612';

    private const CUSTOMER_EMAIL = 'b6.owner@example.test';

    private const CASES = [
        [1, 'wedding', 50, 'new', true],
        [2, 'birthday', 35, 'contacted', true],
        [3, 'meeting', 25, 'offer', false],
        [4, 'wedding', 60, 'deal', true],
        [5, 'birthday', 40, 'cancelled', false],
        [6, 'meeting', 30, 'rejected', false],
    ];

    public function run(): void
    {
        throw new RuntimeException('Gunakan demo:b6-seed untuk memeriksa target, backup, dan konflik.');
    }

    /** @return array<int, array{attributes: array<string, mixed>, actions: array<int, array<string, mixed>>}> */
    public function fixtures(): array
    {
        $packages = BanquetPackage::available()->whereIn('slug', ['wedding', 'birthday', 'meeting'])->get()->keyBy('slug');
        if ($packages->count() !== 3) {
            throw new RuntimeException('Paket Wedding, Celebration, dan Meeting harus aktif untuk fixture B6.');
        }

        $rows = [];
        foreach (self::CASES as $index => [$day, $slug, $pax, $status, $owner]) {
            $package = $packages[$slug];
            $created = sprintf('2026-12-%02d 09:00:00', $day);
            $venue = $package->venues[0] ?? null;
            if (! is_string($venue) || $venue === '') {
                throw new RuntimeException('Venue paket fixture belum tersedia: '.$slug);
            }
            $attributes = [
                'code' => self::PREFIX.'-'.sprintf('%02d', $index + 1),
                'banquet_package_id' => $package->id, 'package_type' => $package->slug,
                'package_name' => $package->name, 'venue_name' => $venue,
                'package_rate' => $package->price_per_pax, 'package_min_pax' => $package->min_pax,
                'package_highlights' => $package->highlights,
                'event_date' => sprintf('2027-01-%02d', $day + 14),
                'pax' => $pax, 'estimated_cost' => $pax * $package->price_per_pax,
                'contact_name' => $owner ? 'Pelanggan Demo B6' : 'Tamu Demo B6 '.($index + 1),
                'contact_email' => $owner ? self::CUSTOMER_EMAIL : 'b6.guest'.($index + 1).'@example.test',
                'contact_whatsapp' => '0800000000'.sprintf('%02d', $index + 1),
                'notes' => self::PREFIX.' — pengajuan sintetis; tanggal dan venue belum dipesan.',
                'status' => $status, 'created_at' => $created, 'updated_at' => $created,
            ];
            $steps = match ($status) {
                'new' => [], 'contacted' => ['contacted'], 'offer' => ['contacted', 'offer'],
                'deal' => ['contacted', 'offer', 'deal'], 'cancelled' => ['contacted', 'offer', 'cancelled'],
                'rejected' => ['contacted', 'offer', 'rejected'],
            };
            $actions = [];
            $previous = 'new';
            foreach ($steps as $offset => $next) {
                $actionAt = sprintf('2026-12-%02d 11:00:00', min(14, $day + $offset + 1));
                $actions[] = [
                    'from_status' => $previous, 'to_status' => $next,
                    'internal_note' => self::PREFIX.' — tindak lanjut sintetis '.$next,
                    'customer_message' => 'Status pengajuan demo: '.BanquetInquiry::statusName($next).'.',
                    'created_at' => $actionAt, 'updated_at' => $actionAt,
                ];
                $previous = $next;
            }
            $rows[] = ['attributes' => $attributes, 'actions' => $actions];
        }

        return $rows;
    }

    /** @return array{create: int, existing: int, conflicts: array<int, string>, statuses: array<string, int>, references: array<int, string>, estimate: int} */
    public function plan(): array
    {
        $plan = ['create' => 0, 'existing' => 0, 'conflicts' => [], 'statuses' => [], 'references' => [], 'estimate' => 0];
        foreach ($this->fixtures() as $fixture) {
            $data = $fixture['attributes'];
            $plan['references'][] = $data['code'];
            $plan['statuses'][$data['status']] = ($plan['statuses'][$data['status']] ?? 0) + 1;
            $plan['estimate'] += $data['estimated_cost'];
            $existing = BanquetInquiry::where('code', $data['code'])->first();
            if (! $existing) {
                $plan['create']++;

                continue;
            }
            $same = $existing->actions()->count() === count($fixture['actions']);
            foreach ($data as $key => $value) {
                $actual = $existing->$key;
                if ($key === 'event_date') {
                    $actual = $actual?->format('Y-m-d');
                } elseif (in_array($key, ['created_at', 'updated_at'], true)) {
                    $actual = $actual?->format('Y-m-d H:i:s');
                }
                $same = $same && $actual == $value;
            }
            foreach ($fixture['actions'] as $index => $expected) {
                $action = $existing->actions()->skip($index)->first();
                foreach ($expected as $key => $value) {
                    $actual = $action?->$key;
                    if ($action && in_array($key, ['created_at', 'updated_at'], true)) {
                        $actual = $actual?->format('Y-m-d H:i:s');
                    }
                    $same = $same && $actual == $value;
                }
            }
            if ($same) {
                $plan['existing']++;
            } else {
                $plan['conflicts'][] = $data['code'];
            }
        }
        $owner = User::where('email', self::CUSTOMER_EMAIL)->first();
        if ($owner && ($owner->name !== 'Pelanggan Demo B6' || $owner->is_admin || ! $owner->hasVerifiedEmail())) {
            $plan['conflicts'][] = 'akun fixture B6';
        }

        return $plan;
    }

    /** @return array{create: int, existing: int, conflicts: array<int, string>, statuses: array<string, int>, references: array<int, string>, estimate: int} */
    public function apply(string $password): array
    {
        return DB::transaction(function () use ($password): array {
            $plan = $this->plan();
            if ($plan['conflicts'] !== []) {
                throw new RuntimeException('Fixture B6 berubah: '.implode(', ', $plan['conflicts']).'. Tidak ada data ditimpa.');
            }
            if (! User::where('email', self::CUSTOMER_EMAIL)->exists()) {
                $owner = User::create(['name' => 'Pelanggan Demo B6', 'email' => self::CUSTOMER_EMAIL, 'password' => $password]);
                $owner->forceFill(['is_admin' => false, 'email_verified_at' => '2026-12-01 08:00:00'])->save();
            }
            foreach ($this->fixtures() as $fixture) {
                $data = $fixture['attributes'];
                if (BanquetInquiry::where('code', $data['code'])->exists()) {
                    continue;
                }
                $inquiry = new BanquetInquiry;
                $inquiry->forceFill($data)->save();
                foreach ($fixture['actions'] as $action) {
                    $inquiry->actions()->create($action + ['user_id' => null]);
                }
            }

            return $this->plan();
        }, 3);
    }
}
