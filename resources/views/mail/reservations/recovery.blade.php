<x-mail::layout>
<x-slot:header><x-mail::header :url="config('app.url')">Grand Senyum Hotel Yogyakarta</x-mail::header></x-slot:header>
# Pulihkan kode reservasi

Kami menerima permintaan pemulihan reservasi Social Event untuk alamat email ini.

Tautan berlaku **15 menit sejak permintaan** dan hanya dapat digunakan sekali. Membuka tautan tidak menghabiskannya; tekan tombol konfirmasi pada halaman pemulihan.

<x-mail::button :url="$recoveryUrl">
Pulihkan Reservasi
</x-mail::button>

Jika Anda tidak meminta pemulihan, abaikan email ini. Jangan bagikan tautan kepada orang lain.

Grand Senyum Hotel Yogyakarta
<x-slot:footer><x-mail::footer>Grand Senyum Hotel Yogyakarta · Social Event</x-mail::footer></x-slot:footer>
</x-mail::layout>
