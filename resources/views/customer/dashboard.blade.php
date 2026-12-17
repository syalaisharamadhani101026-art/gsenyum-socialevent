@extends('layouts.customer')
@section('title', 'Dashboard Pelanggan')

@push('styles')
<style>
.customer-dashboard-section {
    padding-block: 48px;
}
.cust-welcome-card {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 16px;
    padding: 32px;
    margin-bottom: 28px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
    box-shadow: 0 4px 14px rgba(40, 35, 29, 0.03);
}
.cust-welcome-info h1 {
    font-size: 28px;
    color: var(--ink);
    margin: 4px 0 6px;
}
.cust-welcome-info p {
    color: var(--muted);
    font-size: 14.5px;
}
.cust-actions {
    display: flex;
    align-items: center;
    gap: 12px;
}
.cust-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 18px;
    margin-bottom: 36px;
}
.cust-stat-card {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 14px;
    padding: 22px;
    display: flex;
    align-items: center;
    gap: 16px;
}
.cust-stat-card .icon-tile {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    flex-shrink: 0;
}
.cust-stat-card h3 {
    font-size: 13px;
    font-family: var(--sans);
    font-weight: 500;
    color: var(--muted);
    margin-bottom: 4px;
}
.cust-stat-card strong {
    font-size: 24px;
    color: var(--ink);
    font-family: var(--sans);
}
.cust-panel {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 16px;
    padding: 28px;
    margin-bottom: 32px;
}
.cust-panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 14px;
    padding-bottom: 18px;
    border-bottom: 1px solid var(--line);
    margin-bottom: 20px;
}
.cust-panel-header h2 {
    font-size: 20px;
    color: var(--ink);
    margin: 0;
}
.cust-table-responsive {
    overflow-x: auto;
}
.cust-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
    text-align: left;
}
.cust-table th {
    background: #fbf9f4;
    padding: 12px 16px;
    font-weight: 600;
    color: var(--dark-gold);
    border-bottom: 1px solid var(--line);
    font-size: 12.5px;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.cust-table td {
    padding: 16px;
    border-bottom: 1px solid var(--line);
    vertical-align: middle;
}
.cust-table tr:last-child td {
    border-bottom: none;
}
.cust-empty-state {
    text-align: center;
    padding: 40px 20px;
    color: var(--muted);
}
.cust-empty-state .icon {
    margin-inline: auto;
    margin-bottom: 12px;
    color: var(--gold);
}
.cust-empty-state h3 {
    font-size: 18px;
    color: var(--ink);
    margin-bottom: 6px;
}
.badge-confirmed {
    background: #edf7ed;
    color: #286139;
    border: 1px solid #c4e5ca;
}
.badge-pending {
    background: #fff7e2;
    color: #805511;
    border: 1px solid #ebd591;
}
.badge-expired {
    background: #fff0ed;
    color: #a23f30;
    border: 1px solid #efc7bc;
}
</style>
@endpush

@section('content')
<div class="customer-dashboard-section">
    <div class="container">
        @if(session('status'))
            <div class="notice success-message" role="status" style="margin-bottom: 24px; padding: 14px 20px; border-radius: 10px; background: #edf7ed; color: #286139; display: flex; align-items: center; gap: 10px; border: 1px solid #c4e5ca;">
                <x-icon name="check"/>
                <p style="margin: 0; font-weight: 500;">{{ session('status') }}</p>
            </div>
        @endif

        <!-- Welcome Banner -->
        <div class="cust-welcome-card">
            <div class="cust-welcome-info">
                <span class="eyebrow">Grand Senyum Hotel · Portal Pelanggan</span>
                <h1>Halo, {{ $user->name }}</h1>
                <p>Email: <strong>{{ $user->email }}</strong> &bull; Terdaftar sejak {{ $user->created_at?->translatedFormat('d F Y') ?? 'Tamu Hotel' }}</p>
            </div>
            <div class="cust-actions">
                <a href="{{ route('events.index') }}" class="button small">
                    <x-icon name="ticket" size="16"/> Pesan Tiket Baru
                </a>
                <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
                    @csrf
                    <button type="submit" class="button outline small" style="color: #a23f30; border-color: #efc7bc;">
                        <x-icon name="logout" size="16"/> Keluar
                    </button>
                </form>
            </div>
        </div>

        <!-- Metrics Grid -->
        <div class="cust-stats-grid">
            <div class="cust-stat-card">
                <div class="icon-tile"><x-icon name="ticket" size="22"/></div>
                <div>
                    <h3>Total Reservasi</h3>
                    <strong>{{ $stats['total_reservations'] }}</strong>
                </div>
            </div>
            <div class="cust-stat-card">
                <div class="icon-tile" style="background: #edf7ed; color: #286139;"><x-icon name="check" size="22"/></div>
                <div>
                    <h3>Tiket Terkonfirmasi</h3>
                    <strong>{{ $stats['confirmed_tickets'] }} Kursi</strong>
                </div>
            </div>
            <div class="cust-stat-card">
                <div class="icon-tile" style="background: #fff7e2; color: #805511;"><x-icon name="clock" size="22"/></div>
                <div>
                    <h3>Menunggu Pembayaran</h3>
                    <strong>{{ $stats['pending_payment'] }}</strong>
                </div>
            </div>
            <div class="cust-stat-card">
                <div class="icon-tile"><x-icon name="building" size="22"/></div>
                <div>
                    <h3>Pengajuan Banquet</h3>
                    <strong>{{ $stats['total_inquiries'] }}</strong>
                </div>
            </div>
        </div>

        <!-- Panel 1: Daftar Reservasi & Tiket Saya -->
        <div class="cust-panel">
            <div class="cust-panel-header">
                <div>
                    <h2>Tiket & Reservasi Acara Saya</h2>
                    <p class="muted" style="font-size: 13.5px; margin-top: 2px;">Daftar tiket acara yang telah Anda pesan menggunakan email ini.</p>
                </div>
                <a href="{{ route('reservations.lookup') }}" class="text-link" style="font-size: 13.5px;">
                    <x-icon name="search" size="15"/> Cek Kode Reservasi Lain
                </a>
            </div>

            @if($reservations->isEmpty())
                <div class="cust-empty-state">
                    <x-icon name="ticket" size="38"/>
                    <h3>Belum Ada Tiket yang Dipesan</h3>
                    <p style="margin-bottom: 18px;">Anda belum memiliki reservasi tiket acara dengan email ini.</p>
                    <a href="{{ route('events.index') }}" class="button small">Jelajahi Acara Sekarang</a>
                </div>
            @else
                <div class="cust-table-responsive">
                    <table class="cust-table">
                        <thead>
                            <tr>
                                <th>Referensi / Tanggal Pengajuan</th>
                                <th>Acara</th>
                                <th>Jadwal & Lokasi</th>
                                <th>Jumlah</th>
                                <th>Total Biaya</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($reservations as $reservation)
                                <tr>
                                    <td>
                                        <strong style="font-family: monospace; font-size: 14px; color: var(--dark-gold);">
                                            {{ $reservation->code }}
                                        </strong>
                                        <br>
                                        <small class="muted">{{ $reservation->created_at->format('d/m/Y H:i') }}</small>
                                    </td>
                                    <td>
                                        <strong>{{ $reservation->schedule?->title ?? 'Acara Grand Senyum' }}</strong>
                                        <br>
                                        <span class="muted" style="font-size: 12.5px;">{{ $reservation->schedule?->category ?? 'Social Event' }}</span>
                                    </td>
                                    <td>
                                        <div><x-icon name="calendar" size="14"/> {{ $reservation->schedule?->date?->translatedFormat('d M Y') ?? '-' }}</div>
                                        <small class="muted">{{ $reservation->schedule?->location ?? 'Grand Senyum Hotel' }}</small>
                                    </td>
                                    <td>
                                        <strong>{{ $reservation->quantity }} tiket</strong>
                                    </td>
                                    <td>
                                        <strong>Rp {{ number_format($reservation->total, 0, ',', '.') }}</strong>
                                    </td>
                                    <td>
                                        @if($reservation->status === 'confirmed')
                                            <span class="badge badge-confirmed"><x-icon name="check" size="13"/> Terkonfirmasi</span>
                                        @elseif($reservation->status === \App\Models\Reservation::PENDING && $reservation->expires_at?->isFuture())
                                            <span class="badge badge-pending"><x-icon name="clock" size="13"/> Menunggu Bayar</span>
                                        @else
                                            <span class="badge badge-expired"><x-icon name="circle-x" size="13"/> {{ ucfirst($reservation->status) }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                            <a href="{{ route('customer.reservations.show', $reservation) }}" class="button outline small" style="padding: 6px 12px; font-size: 12px; gap: 6px;">Lihat Detail</a>
                                            @if($reservation->hasDownloadableTickets())
                                                <a href="{{ route('reservations.tickets.download', $reservation->id) }}" class="button small" style="padding: 6px 12px; font-size: 12px; gap: 6px;" target="_blank">
                                                    <x-icon name="document" size="14"/> E-Ticket (PDF)
                                                </a>
                                            @elseif($reservation->status === \App\Models\Reservation::PENDING && $reservation->expires_at?->isFuture())
                                                <a href="{{ route('payments.show', $reservation->id) }}" class="button small" style="padding: 6px 12px; font-size: 12px; gap: 6px; background: #805511; border-color: #805511;">
                                                    <x-icon name="card" size="14"/> Bayar
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Panel 2: Pengajuan Paket Perjamuan / Banquet -->
        <div class="cust-panel">
            <div class="cust-panel-header">
                <div>
                    <h2>Pengajuan Paket Banquet & Perjamuan</h2>
                    <p class="muted" style="font-size: 13.5px; margin-top: 2px;">Permintaan penawaran pesta, pernikahan, dan pertemuan bisnis Anda.</p>
                </div>
                <a href="{{ route('packages.index') }}" class="button outline small">
                    <x-icon name="building" size="15"/> Ajukan Paket Baru
                </a>
            </div>

            @if($inquiries->isEmpty())
                <div class="cust-empty-state">
                    <x-icon name="building" size="38"/>
                    <h3>Belum Ada Pengajuan Banquet</h3>
                    <p style="margin-bottom: 18px;">Ingin menyelenggarakan resepsi, arisan, atau seminar di ballroom kami?</p>
                    <a href="{{ route('packages.index') }}" class="button outline small">Lihat Pilihan Paket Banquet</a>
                </div>
            @else
                <div class="cust-table-responsive">
                    <table class="cust-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Paket Acara</th>
                                <th>Venue</th>
                                <th>Rencana Tanggal</th>
                                <th>Kapasitas Pax</th>
                                <th>Estimasi Biaya</th>
                                <th>Status Tim Hotel</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($inquiries as $inquiry)
                                <tr>
                                    <td>
                                        <a href="{{ route('customer.inquiries.show', $inquiry) }}">{{ $inquiry->code }}</a><br><small>{{ $inquiry->created_at->setTimezone('Asia/Jakarta')->format('d/m/Y') }}</small>
                                    </td>
                                    <td>
                                        <strong>{{ $inquiry->package_name }}</strong>
                                        <br>
                                        <small class="muted">{{ ucfirst($inquiry->package_type) }}</small>
                                    </td>
                                    <td>{{ $inquiry->venue_name }}</td>
                                    <td>
                                        <x-icon name="calendar" size="14"/> {{ $inquiry->event_date?->translatedFormat('d M Y') ?? '-' }}
                                    </td>
                                    <td>{{ $inquiry->pax }} Orang</td>
                                    <td>
                                        <strong>Rp {{ number_format($inquiry->estimated_cost, 0, ',', '.') }}</strong>
                                    </td>
                                    <td>
                                        <span class="badge {{ $inquiry->status === 'deal' ? 'badge-confirmed' : 'badge-warning' }}">{{ $inquiry->statusLabel() }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
