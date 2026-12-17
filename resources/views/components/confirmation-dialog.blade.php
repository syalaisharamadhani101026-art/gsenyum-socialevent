@props(['acceptLabel' => 'Ya, Lanjutkan'])
<dialog id="status-confirmation" class="confirmation-dialog" aria-labelledby="confirmation-title" aria-describedby="confirmation-message">
    <span class="icon-tile"><x-icon name="info" size="26"/></span><h2 id="confirmation-title">Konfirmasi</h2><p id="confirmation-message"></p>
    <div class="form-actions"><button class="button outline" type="button" data-cancel-confirm>Batal</button><button class="button" type="button" data-accept-confirm>{{ $acceptLabel }}</button></div>
</dialog>
