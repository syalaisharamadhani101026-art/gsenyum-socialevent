@props(['code', 'label'])
<span {{ $attributes->class(['copy-code-group']) }} data-copy-group>
    <code class="copy-code-value" data-copy-value tabindex="0">{{ $code }}</code>
    <button type="button" class="copy-btn" data-copy-code="{{ $code }}" aria-label="{{ $label }}" title="{{ $label }}"><x-icon name="copy"/><span>Salin</span></button>
    <span class="copy-feedback" data-copy-feedback role="status" aria-live="polite" aria-atomic="true"></span>
</span>
