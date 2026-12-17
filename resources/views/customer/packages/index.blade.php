@extends('layouts.customer')
@section('title', __('Paket Banquet & Acara Khusus'))
@push('styles')
<style>
.packages-hero{text-align:center;max-width:850px;margin:0 auto 48px}
.packages-hero h1{font-size:clamp(34px,4vw,52px);line-height:1.2;margin:12px 0 16px}
.packages-hero .lead{font-size:16px;color:var(--muted);line-height:1.8}
.packages-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:28px;margin-bottom:65px}
.package-card{background:#fff;border:1px solid var(--line);border-radius:18px;overflow:hidden;display:flex;flex-direction:column;box-shadow:0 4px 14px rgba(40,35,29,.05);transition:transform .2s,box-shadow .2s}
.package-card:hover{transform:translateY(-4px);box-shadow:0 12px 28px rgba(40,35,29,.1)}
.package-card-img{height:220px;position:relative;overflow:hidden}
.package-card-img img{width:100%;height:100%;object-fit:cover}
.package-badge{position:absolute;top:14px;left:14px;background:#241e17cc;color:#f0d596;padding:4px 10px;border-radius:6px;font-size:11px;font-weight:600;letter-spacing:.05em;text-transform:uppercase}
.package-card-body{padding:24px;display:flex;flex-direction:column;flex:1}
.package-card-body h3{font:400 24px/1.3 var(--serif);margin-bottom:10px}
.package-desc{font-size:13px;color:var(--muted);line-height:1.7;margin-bottom:16px}
.package-highlights{list-style:none;padding:0;margin:0 0 20px;display:grid;gap:9px}
.package-highlights li{display:flex;align-items:flex-start;gap:8px;font-size:12px;color:var(--ink);line-height:1.6}
.package-highlights .icon{color:var(--dark-gold);flex-shrink:0;margin-top:2px}
.package-pricing{border-top:1px solid var(--line);padding-top:16px;margin-top:auto;display:flex;justify-content:space-between;align-items:center}
.package-pricing strong{font-size:20px;color:var(--dark-gold)}
.package-pricing span{font-size:11px;color:var(--muted)}

.estimator-section{background:#faf6ee;border:2px solid #ebd9b8;border-radius:22px;padding:40px;margin-bottom:50px}
.estimator-header{text-align:center;max-width:700px;margin:0 auto 32px}
.estimator-header h2{font-size:32px;margin:8px 0 10px}
.estimator-grid{display:grid;grid-template-columns:1fr 1.15fr;gap:36px;align-items:start}
.estimator-calc{background:#fff;border:1px solid var(--line);border-radius:16px;padding:28px}
.calc-result-box{background:#fdf8ef;border:2px solid #ecd8b3;border-radius:12px;padding:20px;margin-top:20px;text-align:center}
.calc-result-box small{font-size:12px;text-transform:uppercase;letter-spacing:.05em;color:var(--muted);display:block;margin-bottom:4px}
.calc-result-box .grand-total{font:700 32px var(--serif);color:var(--dark-gold)}
.inquiry-form{background:#fff;border:1px solid var(--line);border-radius:16px;padding:28px}
.inquiry-form h3{font-size:18px;margin-bottom:6px}
.inquiry-form p{font-size:12px;color:var(--muted);margin-bottom:20px}
.success-banner{background:#edf7ee;border:2px solid #84c88e;border-radius:14px;padding:24px;margin-bottom:32px;animation:fadeIn .3s ease}
@media(max-width:960px){.packages-grid{grid-template-columns:1fr}.estimator-grid{grid-template-columns:1fr}.estimator-section{padding:24px}}
</style>
@endpush
@section('content')
<section class="container section">
    <div class="packages-hero">
        <p class="eyebrow">{{ __('Layanan Banquet & Acara Khusus') }}</p>
        <h1>{{ __('Wujudkan Momen Bersejarah di Grand Senyum') }}</h1>
        <p class="lead">Bandingkan paket Banquet dan ajukan kebutuhan acara Anda. Harga bersifat indikatif; penawaran final, tanggal, dan venue dikonfirmasi oleh tim hotel.</p>
    </div>

    @if(session('success'))
        <div class="success-banner">
            <div style="display:flex;align-items:flex-start;gap:14px;">
                <span class="icon-tile" style="background:#2e7d32;color:#fff;"><x-icon name="check" size="24"/></span>
                <div style="flex:1;">
                    <h3 style="font-size:18px;color:#1e6b2c;margin-bottom:4px;">{{ session('success') }}</h3>
                    @if(session('submittedInquiry'))
                        @php $inq = session('submittedInquiry'); @endphp
                        <p style="font-size:13px;color:#2e7d32;margin-bottom:12px;">
                            Kode Pengajuan: <strong>{{ $inq['code'] }}</strong> · Paket: <strong>{{ $inq['package_name'] }}</strong> ({{ $inq['pax'] }} Pax) · Estimasi: <strong>Rp {{ $inq['estimated_cost'] }}</strong>
                        </p>
                        @php
                            $waMsg = urlencode("Halo Tim Sales Banquet Grand Senyum Hotel, saya sudah mengajukan proposal paket dengan kode *{$inq['code']}* ({$inq['package_name']} untuk {$inq['pax']} pax pada {$inq['event_date']}). Mohon informasi lebih lanjut.");
                        @endphp
                        <a href="https://wa.me/6282135477676?text={{ $waMsg }}" target="_blank" rel="noopener noreferrer" class="button small" style="background:#25d366;color:#fff;">
                            <x-icon name="whatsapp" size="16"/> Lanjutkan Chat dengan Sales Banquet via WhatsApp
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    @if($packages === [])
        <div class="empty-state"><h2>Belum ada paket Banquet tersedia</h2><p>Silakan hubungi tim hotel untuk informasi terbaru.</p></div>
    @endif
    @if($packages !== [])
    <div class="packages-grid">
        @foreach($packages as $pkg)
            <article class="package-card">
                <div class="package-card-img">
                    <img src="{{ asset($pkg['image']) }}" alt="{{ $pkg['name'] }}" loading="lazy">
                    <span class="package-badge">{{ $pkg['category'] }}</span>
                </div>
                <div class="package-card-body">
                    <p class="eyebrow" style="color:var(--dark-gold);margin-bottom:4px;"><x-icon name="pin" size="14"/> {{ $pkg['venue'] }}</p>
                    <h3>{{ $pkg['name'] }}</h3>
                    <p class="package-desc">{{ $pkg['description'] }}</p>
                    
                    @if($pkg['highlights'])<h4 style="font-size:12px;text-transform:uppercase;letter-spacing:.05em;color:var(--muted);margin-bottom:10px;">Fasilitas termasuk:</h4>@endif
                    <ul class="package-highlights">
                        @foreach($pkg['highlights'] as $item)
                            <li><x-icon name="check" size="15"/> <span>{{ $item }}</span></li>
                        @endforeach
                    </ul>

                    <div class="package-pricing">
                        <div>
                            <span>Mulai dari</span>
                            <strong>Rp {{ number_format($pkg['price_per_pax'], 0, ',', '.') }}</strong>
                            <span>/ pax (min. {{ $pkg['min_pax'] }} pax)</span>
                        </div>
                        <button type="button" class="button small outline" data-select-package="{{ $pkg['id'] }}">
                            Pilih Paket
                        </button>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    <!-- Simulator Estimasi Biaya & Pengajuan Penawaran -->
    <div id="simulator-section" class="estimator-section">
        <div class="estimator-header">
            <span class="badge demo"><x-icon name="spark" size="14"/> Simulator Interaktif</span>
            <h2>Estimasi Biaya Acara & Pengajuan Penawaran</h2>
            <p style="font-size:14px;color:var(--muted);">Sesuaikan paket, venue, dan jumlah undangan untuk melihat estimasi indikatif. Pengajuan tidak mengunci tanggal atau ruangan.</p>
        </div>

        <div class="estimator-grid">
            <!-- Kolom Kiri: Simulator Kalkulator -->
            <div class="estimator-calc">
                <h3 style="font-size:18px;margin-bottom:16px;"><x-icon name="balance" size="18"/> 1. Konfigurasi Acara</h3>
                
                <div class="form-field" style="margin-bottom:14px;">
                    <label for="calc-package">Pilih Jenis Paket</label>
                    <select id="calc-package" style="min-height:44px;width:100%;border:1px solid var(--line);border-radius:8px;padding:8px 12px;">
                        @foreach($packages as $pkg)<option value="{{ $pkg['id'] }}" @selected(old('package_type') === $pkg['id'])>{{ $pkg['name'] }} (Rp {{ number_format($pkg['price_per_pax'], 0, ',', '.') }} / pax; min. {{ $pkg['min_pax'] }})</option>@endforeach
                    </select>
                    @error('package_type')<small class="field-error">{{ $message }}</small>@enderror
                </div>

                <div class="form-field" style="margin-bottom:14px;">
                    <label for="calc-venue">Pilihan Ruangan / Venue</label>
                    <select id="calc-venue" style="min-height:44px;width:100%;border:1px solid var(--line);border-radius:8px;padding:8px 12px;"></select>
                    @error('venue_name')<small class="field-error">{{ $message }}</small>@enderror
                </div>

                <div class="form-field" style="margin-bottom:16px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                        <label for="calc-pax">Estimasi Jumlah Undangan (Pax)</label>
                        <span id="pax-badge" style="font-weight:700;color:var(--dark-gold);font-size:15px;">{{ old('pax', $packages[0]['min_pax']) }} Pax</span>
                    </div>
                    <input type="range" id="calc-pax-range" min="1" max="1000" step="1" value="{{ old('pax', $packages[0]['min_pax']) }}" style="width:100%;accent-color:var(--dark-gold);">
                    <input type="number" id="calc-pax" min="1" max="1000" value="{{ old('pax', $packages[0]['min_pax']) }}" style="min-height:40px;width:100%;border:1px solid var(--line);border-radius:8px;padding:6px 12px;margin-top:8px;">
                    @error('pax')<small class="field-error">{{ $message }}</small>@enderror
                </div>

                <div class="calc-result-box">
                    <small>Estimasi Total Investasi Acara</small>
                    <div id="calc-grand-total" class="grand-total"></div>
                    <p style="font-size:11px;color:var(--muted);margin:6px 0 0;">Perkiraan = jumlah peserta × tarif per pax. Bukan tagihan; fasilitas sesuai rincian paket, tanpa biaya tambahan yang belum disetujui.</p>
                </div>
            </div>

            <!-- Kolom Kanan: Form Pengajuan Proposal Resmi -->
            <div class="inquiry-form">
                <form method="POST" action="{{ route('packages.inquiry') }}">
                    @csrf
                    <h3><x-icon name="mail" size="18"/> 2. Data Penyelenggara & Jadwal</h3>
                    <p>Kirim permintaan penawaran. Admin akan mengonfirmasi harga final dan ketersediaan tanggal serta venue.</p>

                    <input type="hidden" name="form_token" value="{{ $formToken }}">
                    <input type="hidden" id="form-package-type" name="package_type" value="{{ old('package_type', $packages[0]['id']) }}">
                    <input type="hidden" id="form-venue-name" name="venue_name" value="{{ old('venue_name', $packages[0]['venues'][0]) }}">
                    <input type="hidden" id="form-pax" name="pax" value="{{ old('pax', $packages[0]['min_pax']) }}">
                    @error('form_token')<small class="field-error">{{ $message }}</small>@enderror

                    <div class="form-field" style="margin-bottom:12px;">
                        <label for="inq-date">Rencana Tanggal Acara</label>
                        <input type="date" id="inq-date" name="event_date" value="{{ old('event_date') }}" required min="{{ now('Asia/Jakarta')->format('Y-m-d') }}" style="min-height:44px;width:100%;border:1px solid var(--line);border-radius:8px;padding:8px 12px;">
                        @error('event_date')<small class="field-error">{{ $message }}</small>@enderror
                    </div>

                    <div class="form-field" style="margin-bottom:12px;">
                        <label for="inq-name">Nama Pemohon / Perusahaan</label>
                        <input type="text" id="inq-name" name="contact_name" value="{{ old('contact_name') }}" placeholder="Nama pemohon / perusahaan" required maxlength="150" style="min-height:44px;width:100%;border:1px solid var(--line);border-radius:8px;padding:8px 12px;">
                        @error('contact_name')<small class="field-error">{{ $message }}</small>@enderror
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                        <div class="form-field">
                            <label for="inq-whatsapp">WhatsApp</label>
                            <input type="tel" id="inq-whatsapp" name="contact_whatsapp" value="{{ old('contact_whatsapp') }}" placeholder="081234567890" required maxlength="30" style="min-height:44px;width:100%;border:1px solid var(--line);border-radius:8px;padding:8px 12px;">
                            @error('contact_whatsapp')<small class="field-error">{{ $message }}</small>@enderror
                        </div>
                        <div class="form-field">
                            <label for="inq-email">Email</label>
                            <input type="email" id="inq-email" name="contact_email" value="{{ old('contact_email') }}" placeholder="nama@email.com" required maxlength="255" style="min-height:44px;width:100%;border:1px solid var(--line);border-radius:8px;padding:8px 12px;">
                            @error('contact_email')<small class="field-error">{{ $message }}</small>@enderror
                        </div>
                    </div>

                    <div class="form-field" style="margin-bottom:18px;">
                        <label for="inq-notes">Catatan / Konsep Khusus (Opsional)</label>
                        <textarea id="inq-notes" name="notes" rows="2" placeholder="Kebutuhan khusus (opsional)" style="width:100%;border:1px solid var(--line);border-radius:8px;padding:8px 12px;">{{ old('notes') }}</textarea>
                        @error('notes')<small class="field-error">{{ $message }}</small>@enderror
                    </div>

                    <button type="submit" id="inquiry-submit" class="button full-width" style="min-height:48px;font-size:15px;font-weight:600;">
                        <x-icon name="arrow" size="18"/> Kirim Pengajuan
                    </button>
                    
                    <p style="text-align:center;font-size:11px;color:var(--muted);margin-top:12px;">
                        Atau hubungi tim Banquet langsung: <a href="https://wa.me/6282135477676" target="_blank" rel="noopener noreferrer" style="color:var(--dark-gold);font-weight:600;">WhatsApp CS: 0821-3547-7676</a>
                    </p>
                </form>
            </div>
        </div>
    </div>
    @endif
</section>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const packages = {{ Js::from($packages) }};
    if (!packages.length) return;
    const selected = document.getElementById('calc-package');
    const venue = document.getElementById('calc-venue');
    const pax = document.getElementById('calc-pax');
    const range = document.getElementById('calc-pax-range');
    const packageFor = () => packages.find(item => item.id === selected.value);
    function updateVenue(preferred = '') {
        const available = packageFor()?.venues || [];
        venue.replaceChildren(...available.map(name => new Option(name, name)));
        if (available.includes(preferred)) venue.value = preferred;
    }
    function updateCalc() {
        const item = packageFor();
        if (!item) return;
        const quantity = Math.max(item.min_pax, Math.min(1000, Number.parseInt(pax.value, 10) || item.min_pax));
        pax.value = range.value = quantity;
        pax.min = range.min = item.min_pax;
        document.getElementById('pax-badge').textContent = quantity + ' Pax';
        document.getElementById('calc-grand-total').textContent = 'Rp ' + (quantity * item.price_per_pax).toLocaleString('id-ID');
        document.getElementById('form-package-type').value = item.id;
        document.getElementById('form-venue-name').value = venue.value;
        document.getElementById('form-pax').value = quantity;
    }
    selected.addEventListener('change', () => { updateVenue(); pax.value = packageFor().min_pax; updateCalc(); });
    venue.addEventListener('change', updateCalc);
    pax.addEventListener('input', updateCalc);
    range.addEventListener('input', () => { pax.value = range.value; updateCalc(); });
    document.querySelectorAll('[data-select-package]').forEach(button => button.addEventListener('click', () => {
        selected.value = button.dataset.selectPackage;
        updateVenue();
        pax.value = packageFor().min_pax;
        updateCalc();
        document.getElementById('simulator-section').scrollIntoView({ behavior: 'smooth' });
    }));
    updateVenue(@json(old('venue_name', '')));
    updateCalc();
    document.querySelector('.inquiry-form form').addEventListener('submit', () => {
        const button = document.getElementById('inquiry-submit');
        button.disabled = true;
        button.textContent = 'Mengirim pengajuan...';
    });
});
</script>
@endpush
@endsection
