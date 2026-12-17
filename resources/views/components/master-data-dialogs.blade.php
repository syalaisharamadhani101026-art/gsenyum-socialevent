@props(['errorMessage' => ''])
@push('scripts')<script src="{{ asset('js/master-data.js') }}" defer></script>@endpush
<x-confirmation-dialog accept-label="Hapus"/>
<dialog id="master-data-information" class="confirmation-dialog" aria-labelledby="master-data-information-title" aria-describedby="master-data-information-message" @if($errorMessage) data-auto-information="{{ $errorMessage }}" @endif>
    <span class="icon-tile"><x-icon name="info" size="26"/></span>
    <h2 id="master-data-information-title">Tidak dapat menghapus</h2>
    <p id="master-data-information-message"></p>
    <div class="form-actions"><button class="button" type="button" data-close-information>Tutup</button></div>
</dialog>
