<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>E-Ticket Social Event</title>
    <style>
        @page { size: A4 portrait; margin: 35pt 38pt 105pt; }
        body { font-family: "DejaVu Sans", sans-serif; color: #29251f; font-size: 9pt; line-height: 1.5; }
        table { border-collapse: collapse; width: 100%; }
        .header { border-bottom: 2pt solid #b58c37; margin-bottom: 23pt; }
        .header td { vertical-align: middle; padding-bottom: 15pt; }
        .logo { width: 125pt; height: auto; }
        .brand { padding-left: 18pt; }
        .hotel { color: #775415; font-size: 10pt; font-weight: bold; }
        h1 { font-family: "DejaVu Serif", serif; font-size: 21pt; font-weight: normal; margin: 3pt 0 0; }
        h2 { font-family: "DejaVu Serif", serif; font-size: 19pt; font-weight: normal; line-height: 1.4; margin: 5pt 0 16pt; word-wrap: break-word; }
        .eyebrow { color: #775415; font-size: 8pt; letter-spacing: 1pt; text-transform: uppercase; margin: 0; }
        .booking { background: #f7f3e9; border: 1pt solid #e4d9bf; padding: 13pt 15pt; margin-bottom: 18pt; }
        .booking-code { font-size: 15pt; font-weight: bold; color: #775415; margin: 3pt 0; }
        .status { color: #245b38; font-weight: bold; }
        .demo { color: #775415; font-size: 8pt; margin-top: 5pt; }
        .facts { margin-bottom: 19pt; }
        .facts th { width: 90pt; color: #6c6256; font-weight: normal; text-align: left; }
        .facts td, .facts th { padding: 4pt 0; vertical-align: top; word-wrap: break-word; }
        .section-title { font-size: 11pt; margin: 13pt 0 9pt; color: #775415; }
        .participants { table-layout: fixed; }
        .participants thead { display: table-header-group; }
        .participants tr { page-break-inside: avoid; }
        .participants th { background: #f1eadb; font-size: 8pt; text-align: left; color: #61471b; }
        .participants th, .participants td { padding: 9pt 8pt; border-bottom: .6pt solid #e4d9bf; vertical-align: top; word-wrap: break-word; }
        .participants .number { text-align: center; }
        .participants .code { font-size: 9pt; }
        .footer { position: fixed; bottom: -66pt; left: 0; right: 0; border-top: 1pt solid #b58c37; padding-top: 9pt; font-size: 7.5pt; color: #6c6256; line-height: 1.5; }
        .footer strong { color: #775415; }
    </style>
</head>
<body>
    <div class="footer">
        <strong>Grand Senyum Hotel Yogyakarta</strong><br>
        Jl. Pangeran Mangkubumi No. 18, Gowongan, Jetis, Kota Yogyakarta,<br>D.I. Yogyakarta 55232<br>
        Tunjukkan e-ticket ini kepada petugas acara.
    </div>
    <table class="header"><tr>
        <td style="width: 125pt"><img class="logo" src="{{ $logo }}" alt="Logo Grand Senyum Hotel"></td>
        <td class="brand"><div class="hotel">Grand Senyum Hotel Yogyakarta</div><h1>E-Ticket Social Event</h1></td>
    </tr></table>
    <p class="eyebrow">Acara Anda</p>
    <h2>{{ $reservation->schedule->title }}</h2>
    <div class="booking">
        <p class="eyebrow">Kode Reservasi</p><div class="booking-code">{{ $reservation->code }}</div>
        <div class="status">Lunas - Pembayaran terverifikasi</div>
        @if($sandbox)<div class="demo">Sandbox / Demo - Pembayaran uji</div>@endif
    </div>
    <table class="facts">
        <tr><th>Tanggal acara</th><td>{{ $reservation->schedule->date->locale('id')->translatedFormat('l, j F Y') }}</td></tr>
        <tr><th>Waktu</th><td>{{ substr($reservation->schedule->start_time, 0, 5) }} - {{ substr($reservation->schedule->end_time, 0, 5) }} WIB</td></tr>
        <tr><th>Lokasi</th><td>{{ $reservation->schedule->location }}</td></tr>
        <tr><th>Jumlah tiket</th><td>{{ $reservation->quantity }} tiket</td></tr>
        @if($reservation->special_requests)
        <tr><th>Catatan / Kebutuhan</th><td>{{ $reservation->special_requests }}</td></tr>
        @endif
    </table>
    <h3 class="section-title">Daftar Pemegang Tiket</h3>
    <table class="participants">
        <thead><tr><th class="number" style="width: 7%">No.</th><th style="width: 61%">Nama Pemegang Tiket</th><th class="code" style="width: 32%">Kode Tiket</th></tr></thead>
        <tbody>@foreach($reservation->tickets as $ticket)
            <tr><td class="number">{{ $loop->iteration }}</td><td>{{ $ticket->holder_name }}</td><td class="code">{{ $ticket->code }}</td></tr>
        @endforeach</tbody>
    </table>
</body>
</html>
