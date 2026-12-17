<?php

namespace Database\Seeders;

use App\Models\Account;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SocialEventCoaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $accounts = Account::orderBy('id')->lockForUpdate()->get();
            foreach ([
                ['1001', 'Kas', Account::CASH_BANK, ['kas']],
                ['1002', 'Bank', Account::CASH_BANK, ['bank']],
                ['1003', 'Dana dalam Penyelesaian Midtrans', Account::MIDTRANS_CLEARING, ['dana dalam penyelesaian midtrans']],
                ['2001', 'Uang Muka Pelanggan', Account::CUSTOMER_ADVANCE, ['uang muka pelanggan']],
                ['4001', 'Pendapatan Tiket Social Event', Account::EVENT_REVENUE, ['pendapatan tiket social event', 'pendapatan social event']],
                ['5001', 'Beban Honor Trainer', Account::DIRECT_EXPENSE, ['beban honor trainer', 'honor trainer']],
                ['5002', 'Beban Sewa Alat', Account::DIRECT_EXPENSE, ['beban sewa alat', 'sewa alat']],
                ['5003', 'Beban Sewa Tempat', Account::DIRECT_EXPENSE, ['beban sewa tempat', 'sewa tempat']],
                ['5004', 'Beban Konsumsi Peserta', Account::DIRECT_EXPENSE, ['beban konsumsi peserta', 'konsumsi peserta', 'konsumsi acara']],
                ['5005', 'Beban Promosi Acara', Account::OPERATING_EXPENSE, ['beban promosi acara', 'promosi acara']],
                ['5006', 'Beban Administrasi Acara', Account::OPERATING_EXPENSE, ['beban administrasi acara', 'administrasi acara']],
            ] as [$preferredCode, $name, $group, $aliases]) {
                $existing = $accounts->first(fn (Account $account): bool => $account->group === $group
                    && in_array(mb_strtolower(trim(preg_replace('/\s+/u', ' ', $account->name))), $aliases, true));
                if ($existing) {
                    $this->command?->line('Pakai kembali '.$existing->code.' — '.$existing->name.' (tidak diubah).');

                    continue;
                }
                $code = (int) $preferredCode;
                while ($accounts->contains('code', (string) $code)) {
                    $code++;
                }
                if (intdiv($code, 1000) !== intdiv((int) $preferredCode, 1000)) {
                    throw new RuntimeException('Tidak ada kode kosong dalam kelompok '.$preferredCode.'. Seeder dibatalkan.');
                }
                $account = Account::create(['code' => (string) $code, 'name' => $name, 'group' => $group, 'is_active' => true]);
                $accounts->push($account);
                $this->command?->line('Tambah '.$account->code.' — '.$name.($code !== (int) $preferredCode ? ' (kode acuan '.$preferredCode.' sudah dipakai).' : '.'));
            }
        }, 3);
    }
}
