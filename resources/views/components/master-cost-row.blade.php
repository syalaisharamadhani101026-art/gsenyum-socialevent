@props(['index', 'row' => []])
<div class="cost-row" data-cost-row>
    <x-form-field :name="'costs.'.$index.'.name'" label="Nama biaya" :value="$row['name'] ?? ''" :use-old="false" maxlength="150" required placeholder="Contoh: Konsumsi acara"/>
    @php
        $amount = $row['amount'] ?? '';
        $amount = is_scalar($amount) ? (string) $amount : '';
        $displayAmount = preg_match('/^[0-9]{1,12}$/D', $amount) ? number_format((int) $amount, 0, ',', '.') : $amount;
    @endphp
    <div class="cost-amount-actions">
        <x-form-field :name="'costs.'.$index.'.amount'" label="Estimasi (Rp)" type="text" :value="$displayAmount" :use-old="false" maxlength="30" required inputmode="numeric" autocomplete="off" data-estimate-amount data-rupiah-input/>
        <button class="icon-button remove-cost" type="button" data-remove-cost aria-label="Hapus baris biaya" title="Hapus baris biaya"><x-icon name="trash" size="16"/></button>
    </div>
</div>
