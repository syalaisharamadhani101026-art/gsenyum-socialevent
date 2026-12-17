<?php

namespace App\Models;

use Database\Factories\AccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'group', 'is_active'])]
class Account extends Model
{
    /** @use HasFactory<AccountFactory> */
    use HasFactory;

    public const CASH_BANK = 'cash_bank';

    public const DIRECT_EXPENSE = 'direct_expense';

    public const OPERATING_EXPENSE = 'operating_expense';

    public const MIDTRANS_CLEARING = 'midtrans_clearing';

    public const CUSTOMER_ADVANCE = 'customer_advance';

    public const EVENT_REVENUE = 'event_revenue';

    public const DEMO_EQUITY = 'demo_equity';

    public const EXPENSE_GROUPS = [self::DIRECT_EXPENSE, self::OPERATING_EXPENSE];

    public const GROUPS = [self::CASH_BANK => 'Kas/Bank', self::MIDTRANS_CLEARING => 'Aset — Dana dalam Penyelesaian Midtrans',
        self::CUSTOMER_ADVANCE => 'Liabilitas — Uang Muka Pelanggan', self::EVENT_REVENUE => 'Pendapatan Social Event',
        self::DEMO_EQUITY => 'Ekuitas Saldo Awal Demo',
        self::DIRECT_EXPENSE => 'Beban Langsung Acara', self::OPERATING_EXPENSE => 'Beban Operasional Acara'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function journalLines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    public function isUsed(): bool
    {
        return $this->deletionReason() !== null;
    }

    public function expenseEntries(): HasMany
    {
        return $this->hasMany(EventExpense::class, 'expense_account_id');
    }

    public function fundingEntries(): HasMany
    {
        return $this->hasMany(EventExpense::class, 'funding_account_id');
    }

    public function receiptMappings(): HasMany
    {
        return $this->hasMany(SocialEventAccountMapping::class, 'receipt_account_id');
    }

    public function advanceMappings(): HasMany
    {
        return $this->hasMany(SocialEventAccountMapping::class, 'advance_account_id');
    }

    public function revenueMappings(): HasMany
    {
        return $this->hasMany(SocialEventAccountMapping::class, 'revenue_account_id');
    }

    public function deletionReason(): ?string
    {
        foreach (['journalLines' => ['journal_lines_exists', 'Dipakai pada jurnal; riwayat harus dipertahankan.'],
            'expenseEntries' => ['expense_entries_exists', 'Dipakai sebagai akun beban pada realisasi.'],
            'fundingEntries' => ['funding_entries_exists', 'Dipakai sebagai sumber dana pada realisasi.'],
            'receiptMappings' => ['receipt_mappings_exists', 'Dipakai pada pemetaan akun penerimaan.'],
            'advanceMappings' => ['advance_mappings_exists', 'Dipakai pada pemetaan uang muka.'],
            'revenueMappings' => ['revenue_mappings_exists', 'Dipakai pada pemetaan pendapatan.']] as $relation => [$flag, $reason]) {
            $used = array_key_exists($flag, $this->getAttributes()) ? (bool) $this->getAttribute($flag) : $this->{$relation}()->exists();
            if ($used) {
                return $reason;
            }
        }

        return null;
    }

    public function groupLabel(): string
    {
        return self::GROUPS[$this->group] ?? $this->group;
    }
}
