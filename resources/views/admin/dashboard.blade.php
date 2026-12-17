@extends('layouts.admin')
@section('title', 'Dashboard')
@section('hide-admin-title', '1')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
@endpush
@push('scripts')
<script src="{{ asset('js/dashboard.js') }}" defer></script>
@endpush
@section('content')
<div class="admin-dashboard">
    <div class="dashboard-welcome"><p class="eyebrow">Grand Senyum · Social Event</p><h1>Dashboard Social Event</h1><p>Selamat datang, {{ auth()->user()->name }}. Kondisi keuangan, tiket, dan kehadiran berdasarkan sumber yang tercatat.</p></div>
    <section class="panel dashboard-period" aria-label="Filter periode dashboard">
        <form method="GET" action="{{ route('admin.dashboard') }}" data-dashboard-period>
            <div class="form-field"><label for="dashboard-period">Periode</label><select id="dashboard-period" name="period"><option value="this_month" @selected($filters['period'] === 'this_month')>Bulan Ini</option><option value="last_month" @selected($filters['period'] === 'last_month')>Bulan Lalu</option><option value="custom" @selected($filters['period'] === 'custom')>Rentang Tanggal</option></select></div>
            <div class="form-field"><label for="dashboard-schedule">Acara / Jadwal</label><select id="dashboard-schedule" name="schedule_id"><option value="">Semua Jadwal</option>@foreach($schedules as $schedule)<option value="{{ $schedule->id }}" @selected((int) ($filters['schedule_id'] ?? 0) === $schedule->id)>{{ $schedule->title }} · {{ $schedule->date->format('d/m/Y') }}</option>@endforeach</select></div>
            <div class="dashboard-date-range" data-dashboard-dates @if($filters['period'] !== 'custom') hidden @endif>
                <div class="form-field"><label for="dashboard-from">Dari</label><input type="date" id="dashboard-from" name="from" value="{{ old('from', $filters['from']) }}" required min="1900-01-01" max="9999-12-31"></div>
                <div class="form-field"><label for="dashboard-to">Sampai</label><input type="date" id="dashboard-to" name="to" value="{{ old('to', $filters['to']) }}" required min="1900-01-01" max="9999-12-31"></div>
            </div>
            <div class="dashboard-filter-actions"><button class="button" type="submit">Terapkan</button><a class="button outline" href="{{ route('admin.dashboard') }}">Reset</a></div>
        </form>
        <div class="dashboard-active-period"><x-icon name="calendar" size="18"/><p><strong>{{ $periodLabel }}</strong><span>WIB · {{ $selectedSchedule ? $selectedSchedule->title.' · '.$selectedSchedule->date->format('d/m/Y') : 'Semua Jadwal' }}</span></p></div>
    </section>
    <div class="dashboard-scope-guide" role="note" aria-label="Dasar perhitungan dashboard">
        <p><strong>Keuangan periode</strong><span>Jurnal sah bertanggal dalam periode terpilih; pembayaran Sandbox tidak masuk.</span></p>
        <p><strong>Pelaksanaan dan tiket</strong><span>Acara dikonfirmasi menurut tanggal efektif; tiket sah Sandbox termasuk untuk demo.</span></p>
        <p><strong>Rincian per acara</strong><span>Acara dipilih menurut tanggal efektif atau rencana; keuangannya mencakup seluruh riwayat jurnal acara.</span></p>
    </div>
    <div class="stats-grid dashboard-stats">
        <article class="panel stat"><span class="icon-tile"><x-icon name="calendar" size="24"/></span><div><h3>Pelaksanaan Acara</h3><strong>{{ number_format($tickets['performances'], 0, ',', '.') }}</strong><small>Jadwal dikonfirmasi · tanggal efektif</small><a class="dashboard-stat-link" href="{{ route('admin.schedules.index') }}">Lihat jadwal</a></div></article>
        <article class="panel stat"><span class="icon-tile"><x-icon name="trend" size="24"/></span><div><h3>Pendapatan Diakui</h3><strong>Rp {{ number_format($financials['revenue'], 0, ',', '.') }}</strong><small>Jurnal pengakuan · tanggal jurnal · tanpa Sandbox</small><a class="dashboard-stat-link" href="{{ route('admin.reports.revenue', ['from' => $filters['from'], 'to' => $filters['to'], 'schedule_id' => $filters['schedule_id'] ?? null]) }}">Lihat Laporan Pendapatan</a></div></article>
        <article class="panel stat"><span class="icon-tile"><x-icon name="receipt" size="24"/></span><div><h3>Total Beban Aktual</h3><strong>Rp {{ number_format($financials['expenses'], 0, ',', '.') }}</strong><small>Realisasi Diposting · tanggal jurnal · tanpa Draf</small><a class="dashboard-stat-link" href="{{ route('admin.reports.profit-loss', ['from' => $filters['from'], 'to' => $filters['to'], 'schedule_id' => $filters['schedule_id'] ?? null]) }}">Lihat Laba Rugi</a></div></article>
        <article @class(['panel stat', 'dashboard-profit-incomplete' => ! $financials['complete']])><span class="icon-tile"><x-icon name="balance" size="24"/></span><div><h3>Laba Operasional</h3><strong>{{ $financials['complete'] ? 'Rp '.number_format($financials['operating_profit'], 0, ',', '.') : 'Belum lengkap' }}</strong><small>{{ $financials['complete'] ? 'Sesuai Laba Rugi · tanggal jurnal' : 'Ada akun beban belum dipetakan' }}</small><a class="dashboard-stat-link" href="{{ route('admin.reports.profit-loss', ['from' => $filters['from'], 'to' => $filters['to'], 'schedule_id' => $filters['schedule_id'] ?? null]) }}">Lihat Laba Rugi</a></div></article>
    </div>
    @unless($financials['complete'])<div class="notice dashboard-warning" role="status"><x-icon name="info"/><p>Laba belum lengkap. Beban jurnal belum terpetakan Rp {{ number_format($financials['unmapped'], 0, ',', '.') }}; periksa <a href="{{ route('admin.reports.profit-loss', ['from' => $filters['from'], 'to' => $filters['to'], 'schedule_id' => $filters['schedule_id'] ?? null]) }}">Laba Rugi pada periode ini</a>.</p></div>@endunless
    <p class="dashboard-basis-note">Kartu keuangan memakai tanggal jurnal agar sebanding dengan Laba Rugi. <a href="{{ route('admin.reports.expenses', ['from' => $filters['from'], 'to' => $filters['to'], 'schedule_id' => $filters['schedule_id'] ?? null]) }}">Laporan Beban</a> memakai tanggal pembayaran aktual; total kedua halaman dapat berbeda jika tanggalnya berbeda.</p>
    <div class="dashboard-widgets">
        <section class="panel dashboard-widget dashboard-trend" aria-labelledby="trend-heading">
            <div class="dashboard-widget-heading"><div><p class="eyebrow">Keuangan operasional</p><h2 id="trend-heading">Tren Keuangan</h2><p>{{ $trend['grouping'] }} · {{ $periodLabel }}</p></div></div>
            <div class="dashboard-legend"><span><i class="legend-line revenue-line" aria-hidden="true"></i>Pendapatan Diakui</span><span><i class="legend-line expense-line" aria-hidden="true"></i>Beban Menurut Jurnal</span></div>
            @if($trend['empty'])
                <div class="dashboard-chart-empty"><x-icon name="trend" size="32"/><strong>Belum ada transaksi pada periode ini.</strong><p>Grafik akan terisi dari jurnal pendapatan diakui dan beban Diposting.</p></div>
            @else
                <figure class="dashboard-line-figure">
                    <div class="dashboard-chart-scroll" tabindex="0" role="region" aria-label="Grafik garis keuangan; geser mendatar pada layar kecil">
                        <svg class="dashboard-line-chart" viewBox="0 0 910 295" role="img" aria-labelledby="trend-title trend-description">
                            <title id="trend-title">Pendapatan Diakui dan Beban Menurut Jurnal</title><desc id="trend-description">{{ $periodLabel }}. Garis utuh bertitik bulat adalah pendapatan; garis putus-putus bertitik kotak adalah beban. Nominal setiap periode tersedia di bawah grafik.</desc>
                            @foreach($trend['axis'] as $tick)<line x1="110" x2="870" y1="{{ $tick['y'] }}" y2="{{ $tick['y'] }}" class="chart-grid"/><text x="98" y="{{ $tick['y'] + 4 }}" text-anchor="end" class="chart-axis">{{ $tick['label'] }}</text>@endforeach
                            <polyline points="{{ $trend['paths']['revenue'] }}" class="chart-series chart-revenue"/><polyline points="{{ $trend['paths']['expenses'] }}" class="chart-series chart-expenses"/>
                            @foreach($trend['buckets'] as $bucket)
                                <circle cx="{{ $bucket['x'] }}" cy="{{ $bucket['revenue_y'] }}" r="4.5" class="chart-dot-revenue"><title>{{ $bucket['label'] }} · Pendapatan Diakui Rp {{ number_format($bucket['revenue'], 0, ',', '.') }}</title></circle>
                                <rect x="{{ $bucket['x'] - 4 }}" y="{{ $bucket['expenses_y'] - 4 }}" width="8" height="8" rx="1" class="chart-dot-expenses"><title>{{ $bucket['label'] }} · Beban Menurut Jurnal Rp {{ number_format($bucket['expenses'], 0, ',', '.') }}</title></rect>
                                <text x="{{ $bucket['x'] }}" y="270" text-anchor="middle" class="chart-axis">{{ $bucket['label'] }}</text>
                            @endforeach
                        </svg>
                    </div>
                    <figcaption>Nominal per periode · Rupiah</figcaption>
                    <ul class="dashboard-trend-values">
                        @foreach($trend['buckets'] as $bucket)<li><strong>{{ $bucket['label'] }}</strong><span>Pendapatan <b>Rp {{ number_format($bucket['revenue'], 0, ',', '.') }}</b></span><span>Beban <b>Rp {{ number_format($bucket['expenses'], 0, ',', '.') }}</b></span></li>@endforeach
                    </ul>
                </figure>
            @endif
            <p class="dashboard-source">Kedua seri memakai tanggal jurnal dan sumber yang sama dengan Laba Rugi. Pendapatan mengikuti jurnal pengakuan B3; beban mengikuti jurnal realisasi Diposting. Sandbox tidak masuk keuangan operasional.</p>
        </section>
        <section class="panel dashboard-widget dashboard-capacity" aria-labelledby="capacity-heading">
            <div class="dashboard-widget-heading"><div><p class="eyebrow">Penjualan tiket</p><h2 id="capacity-heading">Tiket dan Kapasitas</h2><p>Pelaksanaan efektif dalam periode terpilih</p></div></div>
            @if($tickets['capacity'] > 0)
                <figure class="dashboard-donut-figure">
                    <div class="dashboard-donut">
                        <svg viewBox="0 0 180 180" aria-hidden="true"><circle cx="90" cy="90" r="70" class="donut-track"/><circle cx="90" cy="90" r="70" class="donut-sold" pathLength="100" stroke-dasharray="{{ min(100, $tickets['occupancy']) }} 100" transform="rotate(-90 90 90)"/></svg>
                        <div class="dashboard-donut-center"><strong>{{ number_format($tickets['occupancy'], 1, ',', '.') }}%</strong><span>Keterisian</span></div>
                    </div>
                    <figcaption><strong>{{ number_format($tickets['sold'], 0, ',', '.') }} dari {{ number_format($tickets['capacity'], 0, ',', '.') }}</strong><span>tiket terjual dari kapasitas pelaksanaan</span></figcaption>
                </figure>
                <dl class="dashboard-capacity-values"><div><dt><i class="legend-dot sold-dot" aria-hidden="true"></i>Tiket Sah Terjual</dt><dd>{{ number_format($tickets['sold'], 0, ',', '.') }}</dd></div><div><dt><i class="legend-dot unfilled-dot" aria-hidden="true"></i>Kapasitas Tidak Terisi</dt><dd>{{ number_format($tickets['unfilled'], 0, ',', '.') }}</dd></div><div><dt>Check-in Saat Ini</dt><dd>{{ number_format($tickets['checked_in'], 0, ',', '.') }} dari {{ number_format($tickets['sold'], 0, ',', '.') }} · {{ number_format($tickets['attendance'], 1, ',', '.') }}%</dd></div></dl>
                @if($tickets['sold'] > $tickets['capacity'])<p class="dashboard-warning">Tiket terjual melebihi kapasitas tercatat. Periksa data jadwal dan reservasi.</p>@endif
            @else
                <div class="dashboard-chart-empty"><x-icon name="calendar" size="32"/><strong>Belum ada pelaksanaan dengan kapasitas pada periode ini.</strong><p>Pilih periode lain untuk melihat keterisian tiket.</p></div>
            @endif
            @if($tickets['sandbox'] > 0)<p class="dashboard-sandbox-label"><x-icon name="info" size="16"/> Termasuk {{ number_format($tickets['sandbox'], 0, ',', '.') }} tiket Sandbox; hanya pada statistik tiket.</p>@endif
            <p class="dashboard-source">Jadwal dikonfirmasi terlaksana pada periode ini; satu kuota per jadwal. Tiket sah mengikuti verifikasi pembayaran dan penerbitan kode B2. Check-in menghitung status tiket saat ini, bukan baris riwayat. Kursi tertahan sementara tidak dihitung.</p>
        </section>
    </div>

    <section class="dss-container" aria-labelledby="dss-heading">
        <div class="dss-header">
            <div>
                <p class="eyebrow">Alat bantu keputusan · tanpa skor atau pemeringkatan</p>
                <h2 id="dss-heading">Evaluasi Acara per Jadwal</h2>
                <p>Jadwal mengikuti tanggal pelaksanaan efektif jika sudah dikonfirmasi, atau tanggal rencana jika belum. Keuangan per baris mencakup seluruh riwayat jurnal sah jadwal tersebut. Hasil akhir memerlukan peninjauan admin; keputusan pengulangan tetap dibuat manusia.</p>
            </div>
            <a class="button small outline" href="{{ route('admin.checkin.index') }}">Buka Check-in</a>
        </div>
        <div class="dss-factual-note" role="status">
            <x-icon name="info" size="18"/>
            <p>@if($dss['totalSoldTickets'] > 0)Pada jadwal yang telah dimulai dalam periode ini, {{ number_format($dss['totalCheckedInTickets'], 0, ',', '.') }} dari {{ number_format($dss['totalSoldTickets'], 0, ',', '.') }} tiket sah sedang berstatus check-in ({{ number_format($dss['overallAttendanceRate'], 1, ',', '.') }}%).@else Belum ada tiket sah pada jadwal yang telah dimulai dalam periode ini; rasio kehadiran 0%. @endif Pembatalan check-in mengurangi jumlah saat ini. Tiket Sandbox yang sah termasuk dalam statistik tiket dan kehadiran, tetapi tidak masuk pembukuan operasional.</p>
        </div>
        <section class="panel dss-matrix" aria-labelledby="dss-table-heading">
            <div class="dss-matrix-heading"><div><h3 id="dss-table-heading">Rincian Acara</h3><p>{{ number_format($dss['schedules'], 0, ',', '.') }} jadwal sesuai filter. Target 70% okupansi dan 80% kehadiran adalah parameter prototipe yang disetujui, bukan kebijakan resmi hotel.</p></div></div>
            @if($dss['eventMetrics']->isEmpty())
                <div class="empty-state"><h3>Belum ada jadwal pada periode dan filter ini.</h3><p>Coba rentang lain atau pilih Semua Jadwal. Data keuangan periode tetap mengikuti tanggal jurnal pada kartu di atas.</p></div>
            @else
                <div class="table-scroll" role="region" aria-label="Rincian faktual acara" tabindex="0">
                    <table class="dss-matrix-table">
                        <thead><tr><th scope="col">Acara / Jadwal</th><th scope="col">Tahap</th><th scope="col">Peninjauan Data</th><th scope="col">Okupansi Operasional</th><th scope="col">Kehadiran Operasional</th><th scope="col">Pendapatan Diakui</th><th scope="col">Beban Jurnal</th><th scope="col">Laba Operasional</th><th scope="col">Hasil Evaluasi</th><th scope="col">Aksi</th></tr></thead>
                        <tbody>
                            @foreach($dss['eventMetrics'] as $m)
                                <tr>
                                    <td><span class="dss-event-name">{{ $m['title'] }}</span><small>{{ $m['date'] }} · {{ $m['category'] }} · {{ $m['location'] }}</small></td>
                                    <td><span class="dss-state">{{ $m['state'] }}</span></td>
                                    <td><span class="dss-state">{{ $m['evaluation']['review_status'] }}</span></td>
                                    <td><strong>{{ number_format($m['evaluation']['sold'], 0, ',', '.') }} / {{ number_format($m['capacity'], 0, ',', '.') }}</strong><small>{{ $m['evaluation']['occupancy'] === null ? 'Tidak dapat dihitung' : number_format($m['evaluation']['occupancy'], 1, ',', '.').'% operasional' }}</small><small>Statistik demo: {{ number_format($m['sold'], 0, ',', '.') }} tiket sah @if($m['sandbox'] > 0)(termasuk {{ number_format($m['sandbox'], 0, ',', '.') }} Sandbox)@endif</small></td>
                                    <td>@if($m['evaluation']['attendance'] === null)<span class="dss-muted">{{ $m['attendance'] === null ? 'Belum dimulai' : 'Belum dapat dihitung' }}</span>@else <strong>{{ number_format($m['evaluation']['checked_in'], 0, ',', '.') }} / {{ number_format($m['evaluation']['sold'], 0, ',', '.') }}</strong><small>{{ number_format($m['evaluation']['attendance'], 1, ',', '.') }}% operasional</small>@endif</td>
                                    <td><a href="{{ route('admin.reports.revenue', ['schedule_id' => $m['id'], 'from' => '1900-01-01', 'to' => '9999-12-31']) }}">Rp {{ number_format($m['revenue'], 0, ',', '.') }}</a></td>
                                    <td><a href="{{ route('admin.reports.profit-loss', ['schedule_id' => $m['id'], 'from' => '1900-01-01', 'to' => '9999-12-31']) }}">Rp {{ number_format($m['expenses'], 0, ',', '.') }}</a></td>
                                    <td><strong>Rp {{ number_format($m['evaluation']['profit'], 0, ',', '.') }}</strong><small>{{ $m['evaluation']['review_status'] === 'Sudah ditinjau' ? 'Jurnal sepanjang riwayat' : 'Sementara; belum final' }}</small></td>
                                    <td><span class="dss-state">{{ $m['evaluation']['result'] }}</span></td>
                                    <td><a class="icon-button record-action" href="{{ route('admin.schedules.show', $m['id']) }}#evaluasi-acara" title="Lihat alasan evaluasi" aria-label="Lihat alasan evaluasi {{ $m['title'] }}"><x-icon name="eye" size="16"/></a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="dss-pagination"><x-pagination :paginator="$dss['eventMetrics']"/></div>
            @endif
        </section>
        <p class="dss-source">Evaluasi operasional memakai tiket sah dengan pembayaran Production; statistik demo tiket di atas tetap dapat memuat Sandbox. Kehadiran memakai status check-in saat ini. Keuangan berasal dari jurnal pengakuan dan jurnal beban Diposting yang memenuhi Laba Rugi sepanjang riwayat jadwal, tanpa Sandbox. Tanpa peninjauan kelengkapan, selisih jurnal belum menjadi laba final. Hasil adalah alat bantu keputusan, bukan tindakan otomatis.</p>
    </section>
    @if($dashboardDemo)<p class="dashboard-demo-note"><x-icon name="info" size="17"/> Database demo terpisah. Angka keuangan mengikuti jurnal fixture yang memenuhi aturan laporan, bukan pembayaran Sandbox.</p>@endif
</div>
@endsection
