@props(['name', 'label', 'value' => '', 'type' => 'text', 'required' => false, 'useOld' => true])
@php
    $input = $useOld ? old($name, $value) : $value;
    $input = is_scalar($input) ? $input : '';
    $id = str_replace('.', '-', $name);
    $htmlName = preg_replace('/\.([^.]+)/', '[$1]', $name);
@endphp
<div class="form-field">
    <label for="{{ $id }}">{{ $label }} @if($required)<span aria-hidden="true">*</span>@endif</label>
    @if($type === 'textarea')
        <textarea {{ $attributes }} id="{{ $id }}" name="{{ $htmlName }}" @required($required) @if($errors->has($name)) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>{{ $input }}</textarea>
    @else
        <input {{ $attributes }} id="{{ $id }}" name="{{ $htmlName }}" type="{{ $type }}" value="{{ $input }}" @required($required) @if($errors->has($name)) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
    @endif
    @error($name)<p class="field-error" id="{{ $id }}-error">{{ $message }}</p>@enderror
</div>
