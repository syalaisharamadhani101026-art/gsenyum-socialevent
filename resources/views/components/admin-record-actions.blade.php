@props(['editUrl', 'deleteUrl', 'label', 'blockedReason' => null])
<div class="record-actions">
    <div class="table-actions">
        <a class="icon-button record-action" href="{{ $editUrl }}" title="Edit" aria-label="Edit {{ $label }}"><x-icon name="pencil" size="16"/></a>
        @if($blockedReason)
            <button type="button" class="icon-button record-action danger" data-delete-blocked data-delete-reason="{{ $blockedReason }}" aria-haspopup="dialog" aria-controls="master-data-information" title="Hapus" aria-label="Hapus {{ $label }}"><x-icon name="trash" size="16"/></button>
        @else
            <form method="POST" action="{{ $deleteUrl }}" data-confirm-title="Hapus {{ $label }}?" data-confirm-message="Data yang belum digunakan ini akan dihapus. Tindakan ini tidak dapat dibatalkan.">
                @csrf @method('DELETE')<input type="hidden" name="confirm" value="1">
                <button type="submit" class="icon-button record-action danger" title="Hapus" aria-label="Hapus {{ $label }}"><x-icon name="trash" size="16"/></button>
                <noscript><label><input type="checkbox" required> Konfirmasi hapus {{ $label }}.</label></noscript>
            </form>
        @endif
    </div>
</div>
