@props(['reservation', 'downloadTickets' => false, 'internalReadonly' => false])
@php
    $calStart = $reservation->schedule->date->format('Ymd').'T'.str_replace(':', '', substr($reservation->schedule->start_time, 0, 5)).'00';
    $calEnd = $reservation->schedule->date->format('Ymd').'T'.str_replace(':', '', substr($reservation->schedule->end_time, 0, 5)).'00';
    $calUrl = 'https://calendar.google.com/calendar/render?action=TEMPLATE&text='.urlencode($reservation->schedule->title).'&dates='.$calStart.'/'.$calEnd.'&details='.urlencode('Reservasi Grand Senyum: '.$reservation->code).'&location='.urlencode('Grand Senyum Hotel Yogyakarta, '.$reservation->schedule->location);
    $waShareUrl = 'https://wa.me/?text='.urlencode('Halo! Saya sudah reservasi tiket '.$reservation->schedule->title.' di Grand Senyum Hotel Yogyakarta untuk tanggal '.$reservation->schedule->date->locale('id')->translatedFormat('l, j F Y').'. Info acara: '.route('events.show', $reservation->schedule->slug));
@endphp
<section class="panel form-section order-details">
    <div class="form-section-heading"><div><p class="eyebrow">Kode Reservasi</p><h2 class="reservation-code"><x-copy-code :code="$reservation->code" label="Salin kode reservasi"/></h2></div><x-reservation-status :reservation="$reservation"/></div>
    <h3>{{ $reservation->schedule->title }}</h3>
    <dl class="reservation-facts">
        <div><dt>Jadwal</dt><dd>{{ $reservation->schedule->date->locale('id')->translatedFormat('l, j F Y') }}<br>{{ substr($reservation->schedule->start_time, 0, 5) }} – {{ substr($reservation->schedule->end_time, 0, 5) }} WIB</dd></div>
        <div><dt>Lokasi</dt><dd>{{ $reservation->schedule->location }}</dd></div>
        <div><dt>Pembeli</dt><dd>{{ $reservation->buyer_name }}<br>{{ $reservation->buyer_email }}<br>{{ $reservation->buyer_whatsapp }}</dd></div>
        <div><dt>Jumlah tiket</dt><dd>{{ $reservation->quantity }} tiket</dd></div>
        <div><dt>Harga saat pemesanan</dt><dd>Rp {{ number_format($reservation->unit_price, 0, ',', '.') }} / tiket</dd></div>
        <div><dt>Total reservasi</dt><dd><strong>Rp {{ number_format($reservation->total, 0, ',', '.') }}</strong></dd></div>
        <div><dt>Batas penahanan kursi</dt><dd><time datetime="{{ $reservation->expires_at->toIso8601String() }}">{{ $reservation->expires_at->locale('id')->translatedFormat('j F Y, H:i') }} WIB</time></dd></div>
        @if($reservation->special_requests)
            <div><dt>Preferensi / Kebutuhan Khusus</dt><dd><strong>{{ $reservation->special_requests }}</strong></dd></div>
        @endif
    </dl>
    
    @unless($internalReadonly)<div style="display:flex;gap:10px;flex-wrap:wrap;margin:18px 0 14px;">
        @if($downloadTickets && $reservation->hasDownloadableTickets())
            <a class="button outline" href="{{ route('reservations.tickets.download', $reservation) }}"><x-icon name="ticket" size="16"/> Unduh E-Ticket (PDF)</a>
        @endif
        <a class="button small outline" href="{{ $calUrl }}" target="_blank" rel="noopener noreferrer" title="Tambahkan ke Google Calendar"><x-icon name="calendar" size="14"/> Simpan ke Google Calendar</a>
        <a class="button small outline" href="{{ $waShareUrl }}" target="_blank" rel="noopener noreferrer" style="color:#25d366;border-color:#b5ebc7;" title="Bagikan ke WhatsApp"><x-icon name="whatsapp" size="14"/> Ajak Teman via WhatsApp</a>
    </div>@endunless

    <h3 class="holder-heading">Nama Pemegang Tiket</h3>
    @if($internalReadonly)
        <div class="table-scroll" role="region" tabindex="0" aria-label="Pemegang tiket reservasi"><table class="event-table revenue-holders-table">
            <thead><tr><th>No.</th><th>Nama pemegang tiket</th><th>Kode tiket</th></tr></thead>
            <tbody>@foreach($reservation->tickets as $ticket)<tr><td>{{ $ticket->position }}</td><td>{{ $ticket->holder_name }}</td><td>{{ $ticket->code ?? 'Belum diterbitkan' }}</td></tr>@endforeach</tbody>
        </table></div>
    @else
    <ol class="holder-list">
        @foreach($reservation->tickets as $ticket)
            <li>
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                    <span><strong>{{ $ticket->holder_name }}</strong></span>
                    @if($ticket->isCheckedIn())
                        <span class="badge success" style="font-size:10px;"><x-icon name="check" size="12"/> Hadir ({{ $ticket->checked_in_at->format('H:i') }} WIB)</span>
                    @elseif($reservation->status === 'confirmed')
                        <span class="badge" style="font-size:10px;">Belum Hadir</span>
                    @endif
                </div>
                <small>@if($ticket->code)<x-copy-code :code="$ticket->code" :label="'Salin kode tiket '.$ticket->holder_name" class="ticket-code-row"/>@else{{ 'Kode tiket belum diterbitkan' }}@endif</small>
            </li>
        @endforeach
    </ol>
    @endif
    @unless($internalReadonly)<div class="notice"><x-icon name="info"/><p>@if($reservation->effectiveStatus() === 'expired')Batas waktu telah lewat. Reservasi ini kedaluwarsa dan tidak lagi menahan kursi. Anda dapat membuat reservasi baru jika pendaftaran masih dibuka.@elseif($reservation->status === 'confirmed')Pembayaran terverifikasi. Simpan kode reservasi dan kode setiap tiket untuk acara Anda. Tunjukkan tiket kepada petugas saat hadir di venue.@elseif($reservation->status === 'review')Pembayaran memerlukan tinjauan admin. Hubungi hotel dengan menyertakan kode reservasi.@elseif($reservation->payment_hold)Kursi tetap ditahan sampai status pembayaran dipastikan oleh Midtrans, termasuk jika batas waktu lokal telah lewat.@elseKursi ditahan sampai batas waktu di atas. Lanjutkan pembayaran Sandbox agar kode tiket dapat diterbitkan setelah verifikasi.@endif</p></div>@endunless
</section>
