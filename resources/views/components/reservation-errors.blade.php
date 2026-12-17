@props(['errors', 'alerts' => []])
@php($messages = array_unique(array_merge($errors->all(), $alerts)))
@if(count($messages))<div class="form-error-summary" role="alert"><strong>Periksa kembali reservasi Anda</strong><ul>@foreach($messages as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
