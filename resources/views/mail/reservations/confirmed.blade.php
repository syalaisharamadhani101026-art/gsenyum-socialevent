<x-mail::layout>
<x-slot:header><x-mail::header :url="config('app.url')">Grand Senyum Hotel Yogyakarta</x-mail::header></x-slot:header>
# Reservasi Anda terkonfirmasi

Pembayaran telah diverifikasi dan reservasi Social Event Anda telah dikonfirmasi.

**Acara:** {{ $details['title'] }}

**Jadwal:** {{ $details['date'] }}, {{ $details['time'] }}

**Jumlah tiket:** {{ $details['quantity'] }}

**Kode reservasi:** {{ $details['code'] }}

Simpan kode ini. Gunakan kode reservasi dan email pembeli saat membuka Cek Reservasi.

<x-mail::button :url="$lookupUrl">
Cek Reservasi
</x-mail::button>

Terima kasih,<br>
Grand Senyum Hotel Yogyakarta
<x-slot:footer><x-mail::footer>Grand Senyum Hotel Yogyakarta · Social Event</x-mail::footer></x-slot:footer>
</x-mail::layout>
