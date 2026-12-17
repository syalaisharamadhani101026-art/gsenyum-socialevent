@props(['title', 'filters', 'schedule' => null, 'dateBasis' => 'Tanggal efektif jurnal'])
<header class="financial-report-heading">
    <span class="report-readonly">Baca saja</span>
    <p class="report-hotel">Grand Senyum Hotel Yogyakarta</p>
    <h1>{{ $title }}</h1>
    <p class="report-period">Periode: <strong>{{ !empty($filters['from']) ? \Carbon\CarbonImmutable::parse($filters['from'])->format('d/m/Y') : 'Awal pencatatan' }} — {{ !empty($filters['to']) ? \Carbon\CarbonImmutable::parse($filters['to'])->format('d/m/Y') : 'Seluruh tanggal' }}</strong></p>
    <p class="report-context">{{ $schedule ? $schedule->title.' · '.$schedule->date->format('d/m/Y') : 'Semua Jadwal' }} <span>· {{ $dateBasis }}</span></p>
</header>
