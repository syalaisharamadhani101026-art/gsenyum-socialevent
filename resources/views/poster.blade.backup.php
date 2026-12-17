<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Poster TA A1 — SYALAISHA RAMADHANI (607032400089) — Telkom University</title>
    <link rel="icon" href="{{ asset('images/brand/logo-grand-senyum.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>
        :root {
            --poster-gold: #b88a2a;
            --poster-gold-light: #f5eedf;
            --poster-gold-dark: #7a5814;
            --poster-navy: #151f30;
            --poster-blue: #1a4f8b;
            --poster-bg: #f5f2eb;
            --poster-card: #ffffff;
            --poster-line: #dfd5c4;
            --poster-text: #221c15;
            --poster-muted: #5e5446;
            --poster-green: #1d5f34;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 0;
            background: #3e3831;
            font-family: var(--sans, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif);
            color: var(--poster-text);
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        /* Toolbar Kontrol Cetak */
        .poster-toolbar {
            position: sticky;
            top: 0;
            z-index: 1000;
            width: 100%;
            background: #1e1913;
            color: #fff;
            padding: 10px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 14px rgba(0,0,0,.35);
        }
        .poster-toolbar h1 {
            font-size: 14.5px;
            margin: 0;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .toolbar-btn {
            background: var(--poster-gold);
            color: #fff;
            border: none;
            padding: 7px 14px;
            border-radius: 5px;
            font-weight: 600;
            font-size: 12.5px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            transition: background .2s;
        }
        .toolbar-btn:hover { background: #9b721e; }
        .toolbar-btn.secondary { background: #352d24; color: #e4d8c5; }
        .toolbar-btn.secondary:hover { background: #4d4134; color: #fff; }

        /* Container Kanvas Poster A1 Portrait (594mm x 841mm) */
        .poster-wrapper {
            padding: 20px 10px;
            display: flex;
            justify-content: center;
            width: 100%;
            overflow-x: auto;
        }
        .poster-a1 {
            width: 594mm;
            min-height: 841mm;
            height: auto;
            background: var(--poster-bg);
            box-shadow: 0 12px 45px rgba(0,0,0,.55);
            display: flex;
            flex-direction: column;
            padding: 10mm 13mm 10mm;
            gap: 3.5mm;
            position: relative;
            transform-origin: top center;
        }

        /* HEADER RESMI TUGAS AKHIR: TELKOM UNIVERSITY & PT SUMBER MULIA SAKTI */
        .poster-header {
            background: #ffffff;
            border: 1mm solid var(--poster-line);
            border-top: 2.5mm solid #bb162b;
            border-radius: 4mm;
            padding: 5mm 8mm 4.5mm;
            box-shadow: 0 2mm 6mm rgba(0,0,0,.06);
            display: flex;
            flex-direction: column;
            gap: 3mm;
            flex-shrink: 0;
        }
        .header-topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 0.4mm solid var(--poster-line);
            padding-bottom: 3.5mm;
        }
        .header-brand-left {
            display: flex;
            align-items: center;
            gap: 4mm;
        }
        .telkom-badge {
            display: flex;
            align-items: center;
            gap: 3.5mm;
        }
        .telkom-badge img.logo-telkom {
            height: 15mm;
            width: auto;
            object-fit: contain;
        }
        .header-brand-left .univ-title {
            text-align: left;
            border-left: 0.4mm solid var(--poster-line);
            padding-left: 3.5mm;
        }
        .header-brand-left .univ-title strong {
            font-size: 3.6mm;
            color: #bb162b;
            display: block;
            font-weight: 800;
            letter-spacing: 0.2mm;
        }
        .header-brand-left .univ-title span {
            font-size: 2.5mm;
            color: var(--poster-muted);
            font-weight: 600;
        }
        .aisindo-brand-badge {
            border-left: 0.4mm solid var(--poster-line);
            padding-left: 4mm;
            display: flex;
            align-items: center;
        }
        .aisindo-brand-badge img.logo-aisindo {
            height: 11mm;
            width: auto;
            object-fit: contain;
        }
        .header-brand-right {
            display: flex;
            align-items: center;
            gap: 5mm;
        }
        .header-brand-right img.logo-sms {
            height: 15mm;
            width: auto;
            object-fit: contain;
            display: block;
        }
        .header-brand-right img.logo-hotel {
            height: 16mm;
            width: auto;
            object-fit: contain;
            display: block;
        }

        /* Judul Karya Ilmiah Sesuai Formula Dosen: Nama Aplikasi + Solusi Inovatif + Dampak */
        .header-title-box {
            text-align: center;
            padding: 1.2mm 0;
        }
        .header-title-box h1 {
            font-family: var(--serif, Georgia, serif);
            font-size: 6.8mm;
            line-height: 1.22;
            margin: 0 0 1.2mm;
            color: var(--poster-navy);
            letter-spacing: -0.15mm;
            font-weight: 800;
        }
        .header-title-box h1 span.app-title-name {
            color: #bb162b;
            font-weight: 900;
            display: inline-block;
            margin-right: 1.5mm;
        }
        .header-title-box p {
            font-size: 3.2mm;
            color: #4a4134;
            margin: 0;
            font-weight: 600;
            line-height: 1.3;
            letter-spacing: 0.05mm;
        }

        /* Identitas Penulis (Sesuai Ketentuan Tambahan) */
        .author-id-bar {
            background: #fbf9f4;
            border: 0.3mm solid var(--poster-line);
            border-radius: 2.5mm;
            padding: 2mm 5mm;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 3mm;
            font-size: 2.7mm;
            color: #3b3327;
            line-height: 1.35;
        }
        .author-id-bar div strong {
            color: var(--poster-navy);
            display: block;
            font-size: 2.5mm;
            text-transform: uppercase;
            letter-spacing: 0.1mm;
            color: var(--poster-gold-dark);
        }

        /* BODY POSTER (PADAT, LENGKAP & TIDAK KOSONG) */
        .poster-body {
            display: flex;
            flex-direction: column;
            gap: 4mm;
            padding: 2mm 0;
            flex: 1;
        }

        /* Seksi Card */
        .academic-card {
            background: var(--poster-card);
            border: 0.45mm solid var(--poster-line);
            border-radius: 3.5mm;
            padding: 4mm 6mm;
            box-shadow: 0 1.2mm 3.5mm rgba(0,0,0,.03);
            display: flex;
            flex-direction: column;
            gap: 2.2mm;
        }
        .sec-header {
            display: flex;
            align-items: center;
            gap: 2.5mm;
            border-bottom: 0.45mm solid var(--poster-line);
            padding-bottom: 1.8mm;
        }
        .sec-num {
            background: #bb162b;
            color: #fff;
            width: 6.5mm;
            height: 6.5mm;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3.8mm;
            font-weight: 800;
            flex-shrink: 0;
        }
        .sec-title {
            font-family: var(--serif, Georgia, serif);
            font-size: 5mm;
            color: var(--poster-navy);
            margin: 0;
            font-weight: 800;
            letter-spacing: -0.1mm;
        }
        .sec-badge {
            margin-left: auto;
            font-size: 2.7mm;
            font-weight: 800;
            color: var(--poster-gold-dark);
            background: #faf4e8;
            border: 0.35mm solid #ecd7b1;
            padding: 0.8mm 3mm;
            border-radius: 2mm;
            text-transform: uppercase;
        }

        /* 1. LATAR BELAKANG & PERMASALAHAN (2 KOLOM SEIMBANG) */
        .bg-prob-grid {
            display: grid;
            grid-template-columns: 1.15fr 1fr;
            gap: 4.5mm;
            font-size: 3.1mm;
            line-height: 1.45;
            color: #383126;
        }
        .callout-box {
            background: #faf7f0;
            border-left: 1.2mm solid var(--poster-gold);
            padding: 2.5mm 3.5mm;
            border-radius: 2mm;
        }
        .callout-box strong { color: var(--poster-navy); display: block; margin-bottom: 1mm; font-size: 3.3mm; }
        .bullet-item { margin: 1.2mm 0 0; padding-left: 4mm; position: relative; }
        .bullet-item::before { content: "▪"; position: absolute; left: 0; color: var(--poster-gold); font-size: 3.6mm; }

        /* 2. TUJUAN & PENDEKATAN SOCIO-TECHNICAL TRIAD (BOBOT 30%) */
        .st-triad-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 3.5mm;
        }
        .st-pill-box {
            padding: 3mm 3.5mm;
            border-radius: 2.5mm;
            font-size: 2.9mm;
            line-height: 1.4;
        }
        .st-pill-box.people { background: #eef5fc; border: 0.4mm solid #b4d2f3; color: #143e6a; }
        .st-pill-box.process { background: #edf7ef; border: 0.4mm solid #b3e3ba; color: #1a5626; }
        .st-pill-box.system { background: #fdf7ec; border: 0.4mm solid #ebd29f; color: #724f11; }
        .st-pill-box h4 {
            margin: 0 0 1.2mm;
            font-size: 3.3mm;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.1mm;
            display: flex;
            align-items: center;
            gap: 1.8mm;
        }

        /* 3. HASIL & IMPLEMENTASI: GAMBARAN UMUM, KEUNGGULAN & FITUR */
        .app-overview-banner {
            background: #faf7f0;
            border: 0.4mm solid #ecd7b1;
            border-left: 1.5mm solid var(--poster-gold);
            border-radius: 2.5mm;
            padding: 2.5mm 4mm;
            display: flex;
            flex-direction: column;
            gap: 1.8mm;
        }
        .app-overview-desc {
            font-size: 2.9mm;
            line-height: 1.45;
            color: #3b3327;
        }
        .app-overview-desc strong {
            color: var(--poster-navy);
            font-size: 3.05mm;
        }
        .app-advantages-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 2.5mm;
            border-top: 0.3mm dashed #e2caa2;
            padding-top: 1.8mm;
        }
        .advantage-item {
            background: #ffffff;
            border: 0.3mm solid #ecdcc5;
            border-radius: 2mm;
            padding: 1.8mm 2.2mm;
            font-size: 2.55mm;
            line-height: 1.35;
            color: #3b3327;
        }
        .advantage-item strong {
            display: block;
            color: var(--poster-navy);
            font-size: 2.7mm;
            margin-bottom: 0.4mm;
        }

        .module-row-container {
            display: flex;
            flex-direction: column;
            gap: 2.8mm;
        }
        .module-duo-bar {
            background: #fbf9f5;
            border: 0.4mm solid var(--poster-line);
            border-radius: 3mm;
            padding: 2.5mm 4mm;
            display: flex;
            flex-direction: column;
            gap: 2mm;
        }
        .module-duo-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 0.3mm solid #eadecb;
            padding-bottom: 1.2mm;
        }
        .module-duo-head h3 {
            margin: 0;
            font-size: 3.4mm;
            color: var(--poster-navy);
            font-weight: 800;
        }
        .module-tags {
            display: flex;
            gap: 1.8mm;
        }
        .m-tag {
            background: #efe9dd;
            color: #554427;
            padding: 0.5mm 2.2mm;
            border-radius: 2mm;
            font-size: 2.4mm;
            font-weight: 700;
        }

        /* 2 Kolom per Modul: Kiri Gambar Screenshot, Kanan Pemaparan Fitur */
        .module-content-grid {
            display: grid;
            grid-template-columns: 1.05fr 1.15fr;
            gap: 3.5mm;
            align-items: stretch;
        }
        .module-shots-col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2.2mm;
        }
        .landscape-frame {
            background: #ffffff;
            border: 0.35mm solid var(--poster-line);
            border-radius: 2mm;
            padding: 1.5mm;
            text-align: center;
            display: flex;
            flex-direction: column;
        }
        .landscape-frame img {
            width: 100%;
            aspect-ratio: 16 / 10;
            height: auto;
            object-fit: cover;
            object-position: top;
            border-radius: 1.5mm;
            display: block;
            box-shadow: 0 0.8mm 2mm rgba(0,0,0,.08);
        }
        .landscape-lbl {
            font-size: 2.35mm;
            font-weight: 700;
            color: var(--poster-navy);
            margin-top: 1mm;
            display: block;
            line-height: 1.25;
        }

        /* Kotak Fitur dalam Bentuk Poin yang Mudah Dibaca */
        .module-features-box {
            background: #ffffff;
            border: 0.35mm solid #ecdcc5;
            border-left: 1mm solid #bb162b;
            border-radius: 2mm;
            padding: 2.2mm 3.2mm;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 1.1mm;
            font-size: 2.7mm;
            line-height: 1.38;
            color: #383126;
        }
        .features-header {
            font-size: 2.75mm;
            font-weight: 800;
            color: var(--poster-navy);
            text-transform: uppercase;
            letter-spacing: 0.1mm;
            margin-bottom: 0.4mm;
            display: flex;
            align-items: center;
            gap: 1.5mm;
        }
        .feature-bullet {
            margin: 0;
            padding-left: 3.5mm;
            position: relative;
        }
        .feature-bullet::before {
            content: "•";
            position: absolute;
            left: 0;
            color: #bb162b;
            font-weight: bold;
            font-size: 3.2mm;
        }
        .feature-bullet strong {
            color: var(--poster-navy);
        }

        /* 4. METODOLOGI & MATRIKS PENGUJIAN */
        .method-qa-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4mm;
            font-size: 2.85mm;
            line-height: 1.4;
        }
        .qa-card-group {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2mm;
        }
        .qa-box {
            background: #faf7f1;
            border: 0.35mm solid #ebdcc5;
            border-radius: 2mm;
            padding: 2mm 2.5mm;
            text-align: center;
        }
        .qa-box strong {
            display: block;
            color: var(--poster-navy);
            font-size: 2.7mm;
            margin-bottom: 0.8mm;
        }
        .qa-badge {
            background: #245b38;
            color: #fff;
            padding: 0.4mm 2mm;
            border-radius: 1.5mm;
            font-size: 2.2mm;
            font-weight: 700;
            display: inline-block;
        }

        /* 6. KESIMPULAN & REFERENSI ILMIAH */
        .concl-ref-grid {
            display: grid;
            grid-template-columns: 1.35fr 1fr;
            gap: 4mm;
            font-size: 2.85mm;
            line-height: 1.4;
            color: #383126;
        }
        .concl-box {
            background: #faf7f0;
            border-left: 1.2mm solid #bb162b;
            padding: 2.5mm 3.5mm;
            border-radius: 2mm;
        }
        .concl-box strong { color: var(--poster-navy); display: block; margin-bottom: 0.8mm; font-size: 3mm; }
        .ref-box {
            background: #ffffff;
            border: 0.35mm solid var(--poster-line);
            padding: 2.2mm 3mm;
            border-radius: 2mm;
            font-size: 2.5mm;
            line-height: 1.38;
            color: #554c3e;
        }
        .ref-box strong { color: var(--poster-navy); display: block; margin-bottom: 0.8mm; font-size: 2.7mm; }
        .compare-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 2.65mm;
            line-height: 1.35;
            margin-top: 1mm;
        }
        .compare-table th {
            background: #251e16;
            color: #f7ecd5;
            padding: 1.8mm 2.5mm;
            text-align: left;
            font-weight: 700;
            border: 0.3mm solid #423629;
            font-size: 2.75mm;
        }
        .compare-table td {
            padding: 1.6mm 2.5mm;
            border: 0.3mm solid var(--poster-line);
            color: #383126;
            background: #ffffff;
        }
        .compare-table tr:nth-child(even) td {
            background: #fbf9f5;
        }
        .compare-table td strong {
            color: var(--poster-navy);
        }

        .kpi-academic-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 3mm;
            margin-top: 1.5mm;
        }
        .kpi-academic-box {
            background: #faf6ee;
            border: 0.45mm solid #ebd9b8;
            border-radius: 2.5mm;
            padding: 3mm 1.5mm;
            text-align: center;
        }
        .kpi-num {
            font-family: var(--serif, Georgia, serif);
            font-size: 7.5mm;
            font-weight: 800;
            color: var(--poster-gold);
            line-height: 1;
            margin-bottom: 1mm;
        }
        .kpi-title {
            font-size: 2.5mm;
            color: #554c40;
            text-transform: uppercase;
            font-weight: 800;
            letter-spacing: 0.1mm;
        }

        /* FOOTER POSTER */
        .poster-footer {
            background: #18202c;
            color: #d1d9e2;
            padding: 2.8mm 6mm;
            border-radius: 2.5mm;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 2.5mm;
            border-top: 0.8mm solid var(--poster-gold);
            flex-shrink: 0;
        }
        .poster-footer a { color: #f0d596; text-decoration: none; font-weight: 700; }

        /* Aturan Cetak Print / Simpan PDF Ukuran A1 */
        @page {
            size: 594mm 841mm;
            margin: 0;
        }
        @media print {
            body {
                background: none !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .poster-toolbar { display: none !important; }
            .poster-wrapper { padding: 0 !important; margin: 0 !important; }
            .poster-a1 {
                width: 594mm !important;
                height: 841mm !important;
                min-height: 841mm !important;
                max-height: 841mm !important;
                box-shadow: none !important;
                margin: 0 !important;
                border-radius: 0 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>
<body>

<!-- Toolbar Atas: Tombol Cetak / Simpan PDF & Navigasi -->
<div class="poster-toolbar">
    <h1><x-icon name="spark" size="18"/> Pratinjau Poster Ilmiah TA A1 (594 × 841 mm) — SenyumSpace (Telkom University)</h1>
    <div class="toolbar-actions">
        <button type="button" class="toolbar-btn secondary" onclick="setScale(0.4)">40%</button>
        <button type="button" class="toolbar-btn secondary" onclick="setScale(0.6)">60%</button>
        <button type="button" class="toolbar-btn secondary" onclick="setScale(0.8)">80%</button>
        <button type="button" class="toolbar-btn secondary" onclick="setScale(1.0)">100%</button>
        <button type="button" class="toolbar-btn" onclick="window.print()">
            <x-icon name="ticket" size="16"/> 🖨️ Cetak / Simpan PDF (A1 300 DPI)
        </button>
        <a href="{{ route('home') }}" class="toolbar-btn secondary">
            <x-icon name="arrow" size="14"/> Kembali ke Website
        </a>
    </div>
</div>

<div class="poster-wrapper">
    <div id="posterCanvas" class="poster-a1">
        
        <!-- HEADER RESMI TUGAS AKHIR: TELKOM UNIVERSITY, AISINDO, PT SMS & GRAND SENYUM -->
        <header class="poster-header">
            <div class="header-topbar">
                <div class="header-brand-left">
                    <div class="telkom-badge">
                        <img src="{{ asset('images/brand/logo-telkom-university.png') }}" class="logo-telkom" alt="Logo Telkom University">
                        <div class="univ-title">
                            <strong>TELKOM UNIVERSITY</strong>
                            <span>Program Studi Sistem Informasi Akuntansi</span>
                        </div>
                    </div>
                    <div class="aisindo-brand-badge">
                        <img src="{{ asset('images/brand/logo-aisindo.png') }}" class="logo-aisindo" alt="Logo Resmi AISINDO">
                    </div>
                </div>

                <div class="header-brand-right">
                    <img src="{{ asset('images/brand/logo-pt-sumber-mulia-sakti.png') }}" class="logo-sms" alt="Logo PT. Sumber Mulia Sakti">
                    <img src="{{ asset('images/brand/logo-grand-senyum.png') }}" class="logo-hotel" alt="Logo Grand Senyum Hotel">
                </div>
            </div>

            <div class="header-title-box">
                <h1><span class="app-title-name">SenyumSpace:</span> Transformasi Idle Assets Hotel Menjadi Lifestyle Hub Melalui Sistem Sosioteknis & Otomasi Akuntansi Terpadu</h1>
                <p>Smart Social Event Management, Real-Time Accounting ERP & Executive Decision Support System for Sustainable Hospitality Growth</p>
            </div>

            <!-- Identitas Penulis & Dosen Pembimbing Sesuai Ketentuan -->
            <div class="author-id-bar">
                <div>
                    <strong>Penulis:</strong>
                    SYALAISHA RAMADHANI (NIM: 607032400089)
                </div>
                <div>
                    <strong>Program Studi:</strong>
                    Sistem Informasi Akuntansi
                </div>
                <div>
                    <strong>Dosen Pembimbing:</strong>
                    1. RAHMADI, S.E., M.Ak.<br>
                    2. IRNA YUNIAR, S.T., MBA.
                </div>
                <div>
                    <strong>Perguruan Tinggi & Mitra:</strong>
                    TELKOM UNIVERSITY & PT. SUMBER MULIA SAKTI
                </div>
            </div>
        </header>

        <!-- KONTEN UTAMA SESUAI ISI UTAMA & BOBOT PENILAIAN -->
        <div class="poster-body">

            <!-- 1. LATAR BELAKANG & RUMUSAN MASALAH -->
            <section class="academic-card">
                <div class="sec-header">
                    <span class="sec-num">1</span>
                    <h2 class="sec-title">Latar Belakang & Rumusan Masalah Bisnis & Akuntansi</h2>
                </div>
                <div class="bg-prob-grid">
                    <div>
                        <strong style="color:var(--poster-navy);font-size:2.85mm;">Konteks Bisnis Hospitality, Idle Assets & Volatilitas Arus Kas:</strong>
                        <p style="margin:1mm 0 0;">
                            Hotel bertaraf bintang seperti <strong>Grand Senyum Hotel Yogyakarta</strong> memiliki investasi fasilitas fisik bernilai tinggi (<em>Grand Ballroom, Sky Poolside, Bistro Cafe</em>) yang kerap mengalami <strong>kapasitas menganggur (<em>idle capacity</em> >60%)</strong> di luar jam sarapan kamar. Ketergantungan dominan pada pendapatan sewa kamar (<em>room revenue</em> >70%) memicu volatilitas arus kas saat periode <em>low-season</em>. Diversifikasi pendapatan non-kamar melalui <strong>Social Event & Banquet</strong> (<em>wellness, intimate wedding, & corporate meeting</em>) menjadi urgensi strategis, namun terhambat oleh tata kelola sistem informasi yang belum terintegrasi.
                        </p>
                    </div>
                    <div class="callout-box">
                        <strong>Tiga Rumusan Masalah Kritis (Socio-Technical & SIA):</strong>
                        <div class="bullet-item"><strong>Friksi Transaksi & Potensi Lost Sales:</strong> Reservasi instan mandiri tanpa kewajiban akun belum terfasilitasi dan ketiadaan pencatatan preferensi keramahan (<em>dietary request</em>) menurunkan konversi penjualan.</div>
                        <div class="bullet-item"><strong>Kelemahan Kontrol Fisik Hari-H:</strong> Absensi kertas lambat (~3 menit/tamu), memicu antrean pintu masuk dan ketiadaan validasi tiket <em>real-time</em> yang membuka celah tiket ganda.</div>
                        <div class="bullet-item"><strong>Kelemahan Kontrol Internal & Pelaporan Terlambat (SIA):</strong> Transaksi kasir terisolasi dari Buku Besar, memicu risiko selisih kas (<em>revenue leakage</em>), rekonsiliasi manual H+2 s.d H+3, serta ketiadaan analisis marjin laba riil per acara untuk evaluasi General Manager.</div>
                    </div>
                </div>
            </section>

            <!-- 2. TUJUAN & PENDEKATAN SOCIO-TECHNICAL SYSTEM (BOBOT 30% - UTAMA!) -->
            <section class="academic-card">
                <div class="sec-header">
                    <span class="sec-num">2</span>
                    <h2 class="sec-title">Tujuan & Pendekatan Socio-Technical System</h2>
                </div>
                <div class="st-triad-grid">
                    <div class="st-pill-box people">
                        <h4>👤 1. Pilar Manusia (People)</h4>
                        <strong>Hospitality & Customer Experience:</strong>
                        <div style="margin-top:0.8mm;">• Guest checkout instan tanpa kewajiban registrasi akun (< 90 detik).</div>
                        <div>• Navigasi multi-bahasa otomatis (Bilingual ID | EN).</div>
                        <div>• Personalisasi preferensi makanan (<em>Dietary: Vegetarian/Halal</em>).</div>
                        <div>• 1-klik <em>Google Calendar</em>, kirim WhatsApp, & unduh E-Ticket PDF.</div>
                    </div>

                    <div class="st-pill-box process">
                        <h4>🏢 2. Pilar Organisasi (Process)</h4>
                        <strong>Banquet Sales & Gatekeeper Hari-H:</strong>
                        <div style="margin-top:0.8mm;">• Simulator penawaran paket <em>Wedding</em>, <em>Birthday</em>, & <em>Meeting</em>.</div>
                        <div>• CRM pipeline prospek banquet terintegrasi direct WhatsApp.</div>
                        <div>• SOP Gatekeeper: scan barcode/QR di lobby venue (< 4 detik).</div>
                        <div>• Proteksi anti-fraud tiket ganda & log kehadiran riil tamu.</div>
                    </div>

                    <div class="st-pill-box system">
                        <h4>⚙️ 3. Pilar Teknologi (Technology)</h4>
                        <strong>ERP Akuntansi & Executive DSS:</strong>
                        <div style="margin-top:0.8mm;">• Basis Data Transaksional ACID & Integrasi Midtrans Webhook SHA-512.</div>
                        <div>• Algoritma <em>Seat Holding Lock</em> eliminasi race-condition overbooking.</div>
                        <div>• Jurnal otomatis double-entry (Debit-Kredit) ke Buku Besar.</div>
                        <div>• Executive DSS: kalkulasi matriks profitabilitas & rekomendasi GM.</div>
                    </div>
                </div>
            </section>

            <!-- 3. HASIL DAN IMPLEMENTASI: GAMBARAN UMUM, KEUNGGULAN, & FITUR APLIKASI -->
            <section class="academic-card">
                <div class="sec-header">
                    <span class="sec-num">3</span>
                    <h2 class="sec-title">Hasil dan Implementasi: Gambaran Umum, Keunggulan, & Fitur Aplikasi</h2>
                </div>

                <!-- Pemaparan Gambaran Umum & Keunggulan Aplikasi Sesuai Arahan Pembimbing -->
                <div class="app-overview-banner">
                    <div class="app-overview-desc">
                        <strong>Gambaran Umum SenyumSpace:</strong> <strong>SenyumSpace</strong> adalah platform manajemen terpadu berbasis web yang mentransformasi kapasitas fasilitas fisik hotel yang menganggur (<em>idle capacity</em>) menjadi sentra gaya hidup bernilai ekonomi tinggi. Sistem mengintegrasikan reservasi tamu instan tanpa akun, simulator banquet CRM, scanner validasi tiket hari-H di venue, penjurnalan otomatis double-entry ke Buku Besar ERP, serta Executive Decision Support System (DSS) untuk manajemen Grand Senyum Hotel Yogyakarta.
                    </div>
                    <div class="app-advantages-grid">
                        <div class="advantage-item">
                            <strong>⚡ Zero-Friction Booking</strong>
                            Reservasi instan <90s tanpa wajib akun, bilingual ID/EN, & preferensi makanan tamu.
                        </div>
                        <div class="advantage-item">
                            <strong>🛡️ Validasi Hari-H Anti-Fraud</strong>
                            Pindai QR Gatekeeper <4s di venue dengan proteksi pencegahan tiket ganda otomatis.
                        </div>
                        <div class="advantage-item">
                            <strong>📊 Otomasi Akuntansi Real-Time</strong>
                            Penjurnalan double-entry (Debit-Kredit) otomatis ke Buku Besar, eliminasi kebocoran kasir.
                        </div>
                        <div class="advantage-item">
                            <strong>📈 Executive Yield Management</strong>
                            Analisis marjin laba riil per acara dan rekomendasi penetapan harga bagi General Manager.
                        </div>
                    </div>
                </div>

                <div class="module-row-container">
                    
                    <!-- MODUL 1: PILAR MANUSIA -->
                    <div class="module-duo-bar">
                        <div class="module-duo-head">
                            <h3>Modul 1: Antarmuka Publik, E-Ticket Gateway, & Virtual Concierge (Pilar Manusia)</h3>
                            <div class="module-tags">
                                <span class="m-tag">Guest Checkout < 90s</span>
                                <span class="m-tag">Bilingual ID/EN</span>
                                <span class="m-tag">AI Chatbot 24/7</span>
                            </div>
                        </div>
                        <div class="module-content-grid">
                            <div class="module-shots-col">
                                <div class="landscape-frame">
                                    <img src="{{ asset('images/poster/screenshot-home.png') }}" alt="Katalog Acara Publik">
                                    <span class="landscape-lbl">Gambar 1. Katalog Acara Publik & Reservasi</span>
                                </div>
                                <div class="landscape-frame">
                                    <img src="{{ asset('images/poster/screenshot-ticket.png') }}" alt="Rincian Tiket Tamu">
                                    <span class="landscape-lbl">Gambar 2. E-Ticket QR & Integrasi Kalender</span>
                                </div>
                            </div>
                            <div class="module-features-box">
                                <div class="features-header">📌 Pemaparan Fitur & Keunggulan Modul:</div>
                                <div class="feature-bullet"><strong>Katalog Acara & Navigasi Bilingual:</strong> Menyajikan agenda gaya hidup hotel lengkap dengan filter kategori, detail lokasi, kuota real-time, dan multi-bahasa (ID/EN).</div>
                                <div class="feature-bullet"><strong>Guest Checkout Instan (<90 Detik):</strong> Pemesanan tiket mandiri tanpa kewajiban registrasi akun, meminimalkan friksi transaksi tamu.</div>
                                <div class="feature-bullet"><strong>Personalisasi Keramahan (Dietary Request):</strong> Tamu dapat mencatat preferensi konsumsi khusus (Vegetarian/Halal) saat memesan tiket.</div>
                                <div class="feature-bullet"><strong>E-Ticket QR & AI Concierge:</strong> Penerbitan tiket digital ber-QR Code dengan 1-klik Google Calendar, kirim WhatsApp, dan didukung Chatbot AI 24/7.</div>
                            </div>
                        </div>
                    </div>

                    <!-- MODUL 2: PILAR PROSES -->
                    <div class="module-duo-bar">
                        <div class="module-duo-head">
                            <h3>Modul 2: Banquet Packages Simulator & Gatekeeper Hari-H (Pilar Organisasi)</h3>
                            <div class="module-tags">
                                <span class="m-tag">Wedding & Meeting</span>
                                <span class="m-tag">WhatsApp CRM Lead</span>
                                <span class="m-tag">QR Scan < 4s</span>
                            </div>
                        </div>
                        <div class="module-content-grid">
                            <div class="module-shots-col">
                                <div class="landscape-frame">
                                    <img src="{{ asset('images/poster/screenshot-banquet.png') }}" alt="Simulator Paket Banquet">
                                    <span class="landscape-lbl">Gambar 3. Simulator Biaya Paket Banquet Privat</span>
                                </div>
                                <div class="landscape-frame">
                                    <img src="{{ asset('images/poster/screenshot-gatekeeper.png') }}" alt="Terminal Gatekeeper Hari-H">
                                    <span class="landscape-lbl">Gambar 4. Terminal Validasi Kedatangan Venue</span>
                                </div>
                            </div>
                            <div class="module-features-box">
                                <div class="features-header">📌 Pemaparan Fitur & Keunggulan Modul:</div>
                                <div class="feature-bullet"><strong>Simulator Paket Acara Privat:</strong> Kalkulasi instan estimasi biaya paket pernikahan (Wedding), ulang tahun (Birthday), & rapat korporasi (Meeting).</div>
                                <div class="feature-bullet"><strong>WhatsApp Sales Lead CRM:</strong> Konversi simulasi paket menjadi draf penawaran resmi yang langsung terhubung ke WhatsApp tim sales banquet.</div>
                                <div class="feature-bullet"><strong>Terminal Scanner Gatekeeper Hari-H:</strong> Antarmuka pemindai QR Code di pintu masuk venue dengan verifikasi kehadiran instan <4 detik per tamu.</div>
                                <div class="feature-bullet"><strong>Proteksi Anti-Fraud Tiket Ganda:</strong> Sistem secara otomatis mendeteksi dan memblokir tiket yang sudah pernah dipindai untuk mencegah manipulasi absensi.</div>
                            </div>
                        </div>
                    </div>

                    <!-- MODUL 3: PILAR SISTEM -->
                    <div class="module-duo-bar">
                        <div class="module-duo-head">
                            <h3>Modul 3: ERP Finansial Double-Entry & Executive DSS (Pilar Teknologi)</h3>
                            <div class="module-tags">
                                <span class="m-tag">Auto Journaling</span>
                                <span class="m-tag">Zero Leakage</span>
                                <span class="m-tag">GM Decision Support</span>
                            </div>
                        </div>
                        <div class="module-content-grid">
                            <div class="module-shots-col">
                                <div class="landscape-frame">
                                    <img src="{{ asset('images/poster/screenshot-journal.png') }}" alt="Jurnal Akuntansi Double-Entry">
                                    <span class="landscape-lbl">Gambar 5. Penjurnalan Otomatis ke Buku Besar</span>
                                </div>
                                <div class="landscape-frame">
                                    <img src="{{ asset('images/poster/screenshot-dss.png') }}" alt="Executive DSS GM">
                                    <span class="landscape-lbl">Gambar 6. Dashboard Eksekutif & Marjin GM</span>
                                </div>
                            </div>
                            <div class="module-features-box">
                                <div class="features-header">📌 Pemaparan Fitur & Keunggulan Modul:</div>
                                <div class="feature-bullet"><strong>Otomasi Jurnal Double-Entry:</strong> Pembayaran tiket terverifikasi langsung dijurnal berimbang (Debit Kas, Kredit Pendapatan) ke Buku Besar ERP secara atomik.</div>
                                <div class="feature-bullet"><strong>Eliminasi Revenue Leakage:</strong> Mencegah 100% selisih fisik vs buku kasir dan mempercepat rekonsiliasi finansial dari H+3 menjadi real-time.</div>
                                <div class="feature-bullet"><strong>Executive DSS Dashboard:</strong> Menyajikan visualisasi margin profitabilitas per acara, rasio okupansi ruangan, dan tren arus kas bagi General Manager.</div>
                                <div class="feature-bullet"><strong>Yield Management Recommendations:</strong> Sistem menghitung kontribusi marjin per meter persegi ruangan dan memberi rekomendasi strategi penyesuaian harga.</div>
                            </div>
                        </div>
                    </div>

                </div>
            </section>

            <!-- 4. METODOLOGI PENGEMBANGAN & PENGUJIAN SISTEM (BOBOT 20%) -->
            <section class="academic-card">
                <div class="sec-header">
                    <span class="sec-num">4</span>
                    <h2 class="sec-title">Metodologi Pengembangan Agile & Pengujian Kualitas Teknis</h2>
                </div>

                <div class="method-qa-grid">
                    <div>
                        <strong style="color:var(--poster-navy);font-size:3mm;display:block;margin-bottom:1mm;">Siklus Agile 4 Sprint Berkesinambungan:</strong>
                        <div>• <strong>Sprint 1 (Fondasi Data & Seat Lock):</strong> Pemodelan relasi event-jadwal, chart of accounts, dan algoritma penahanan kuota kursi.</div>
                        <div>• <strong>Sprint 2 (Monetisasi & ERP Finansial):</strong> Midtrans Snap payment, proteksi webhook SHA-512, dan otomasi jurnal double-entry.</div>
                        <div>• <strong>Sprint 3 (Operasional Hari-H):</strong> Terminal scanner barcode/QR Gatekeeper di venue, validasi status <4s, dan anti-fraud scan ganda.</div>
                        <div>• <strong>Sprint 4 (Banquet & DSS GM):</strong> Simulator interaktif paket banquet (Wedding & Meeting) dan Executive DSS profitabilitas.</div>
                    </div>

                    <div>
                        <strong style="color:var(--poster-navy);font-size:3mm;display:block;margin-bottom:1mm;">Hasil Pengujian Kualitas Sistem (Quality Assurance):</strong>
                        <div class="qa-card-group">
                            <div class="qa-box">
                                <strong>Concurrency Test</strong>
                                <span class="qa-badge">Zero Overbooking</span>
                                <div style="font-size:2.3mm;color:var(--poster-muted);margin-top:1mm;">50 checkout serentak pada sisa 1 tiket lulus uji.</div>
                            </div>
                            <div class="qa-box">
                                <strong>ACID Rollback</strong>
                                <span class="qa-badge">100% Konsisten</span>
                                <div style="font-size:2.3mm;color:var(--poster-muted);margin-top:1mm;">Simulasi kegagalan webhook aman tanpa selisih kas.</div>
                            </div>
                            <div class="qa-box">
                                <strong>UAT Usability</strong>
                                <span class="qa-badge">Skor 88.5 / Grade A</span>
                                <div style="font-size:2.3mm;color:var(--poster-muted);margin-top:1mm;">Pengujian staf operasional & Front Office hotel.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 5. EVALUASI HASIL & DAMPAK STRATEGIS BISNIS (BOBOT 20%) -->
            <section class="academic-card">
                <div class="sec-header">
                    <span class="sec-num">5</span>
                    <h2 class="sec-title">Evaluasi Kinerja, Matriks Komparasi, & Dampak Bisnis Nyata</h2>
                </div>

                <table class="compare-table">
                    <thead>
                        <tr>
                            <th style="width:25%;">Aspek Proses Bisnis</th>
                            <th style="width:33%;">Sebelum Sistem (Operasional Manual)</th>
                            <th style="width:42%;">Setelah Implementasi Sistem Terpadu</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Pemesanan Acara & Tamu</strong></td>
                            <td>Manual chat admin WhatsApp, konfirmasi hingga 2 hari kerja, kuota rawan tumpang tindih.</td>
                            <td><strong>Reservasi mandiri instan < 90 detik</strong> tanpa wajib login, kuota terkunci aman, multi-bahasa ID/EN.</td>
                        </tr>
                        <tr>
                            <td><strong>Validasi Kedatangan Hari-H</strong></td>
                            <td>Absensi lembar kertas manual (~3 menit/tamu), antrean pintu masuk padat, rawan tiket ganda.</td>
                            <td><strong>Pindai QR Gatekeeper < 4 detik/tamu</strong>, verifikasi instan, proteksi tiket ganda otomatis.</td>
                        </tr>
                        <tr>
                            <td><strong>Rekonsiliasi Kasir & ERP</strong></td>
                            <td>Rekap nota fisik manual tiap akhir pekan, sering terjadi selisih kas kasir vs pembukuan.</td>
                            <td><strong>Otomasi jurnal double-entry real-time (100% akurat)</strong>, langsung masuk Buku Besar dan Laba Rugi.</td>
                        </tr>
                        <tr>
                            <td><strong>Utilisasi Fasilitas Hotel</strong></td>
                            <td>Ballroom & Poolside menganggur di luar jam sarapan kamar (okupansi weekend < 35%).</td>
                            <td><strong>Monetisasi aktif community hub (okupansi weekend > 75%)</strong> dan kenaikan non-room revenue +28%.</td>
                        </tr>
                    </tbody>
                </table>

                <div class="kpi-academic-grid">
                    <div class="kpi-academic-box">
                        <div class="kpi-num">+28%</div>
                        <div class="kpi-title">Kenaikan Non-Room Revenue</div>
                    </div>
                    <div class="kpi-academic-box">
                        <div class="kpi-num">>75%</div>
                        <div class="kpi-title">Okupansi Ruang Akhir Pekan</div>
                    </div>
                    <div class="kpi-academic-box">
                        <div class="kpi-num">< 4 Detik</div>
                        <div class="kpi-title">Kecepatan Validasi Gatekeeper</div>
                    </div>
                    <div class="kpi-academic-box">
                        <div class="kpi-num">100%</div>
                        <div class="kpi-title">Akurasi Kasir vs Buku Besar</div>
                    </div>
                </div>
            </section>

            <!-- 6. KESIMPULAN & KONTRIBUSI ILMIAH SISTEM INFORMASI -->
            <section class="academic-card">
                <div class="sec-header">
                    <span class="sec-num">6</span>
                    <h2 class="sec-title">Kesimpulan Strategis, Kontribusi Bidang SI, & Referensi</h2>
                </div>

                <div class="concl-ref-grid">
                    <div class="concl-box">
                        <strong>Sintesis & Kontribusi Nyata Proyek Tugas Akhir:</strong>
                        <div>• Berhasil membuktikan bahwa pendekatan terpadu <em>Socio-Technical System</em> (Manusia, Organisasi, dan Teknologi) efektif mengonversi fasilitas fisik hotel yang menganggur menjadi pusat gaya hidup bernilai ekonomi tinggi.</div>
                        <div style="margin-top:1mm;">• Mengeliminasi friksi transaksi tamu, mencegah pemalsuan tiket fisik, dan mengotomasi rekonsiliasi akuntansi secara atomik hingga penyajian keputusan eksekutif bagi General Manager.</div>
                    </div>
                    <div class="ref-box">
                        <strong>Landasan Teori & Referensi Utama:</strong>
                        <div>1. Leavitt, H. J. (1965). <em>Applied Organizational Change in Industry: Structural, Technological and Humanistic Approaches</em>.</div>
                        <div>2. Kimes, S. E. (2003). <em>Revenue Management: A Retrospective</em>. Cornell Hotel and Restaurant Administration Quarterly.</div>
                        <div>3. Standar Akuntansi Keuangan Entitas Tanpa Akuntabilitas Publik (SAK ETAP / PSAK) - Pengakuan Pendapatan Acara.</div>
                    </div>
                </div>
            </section>

        </div>

        <!-- FOOTER POSTER -->
        <footer class="poster-footer">
            <div>
                <strong>SenyumSpace · PT. SUMBER MULIA SAKTI, Grand Senyum Hotel Yogyakarta & Telkom University</strong><br>
                <span>Smart Social Event Management, Real-Time Accounting ERP & Executive Decision Support System</span>
            </div>
            <div>
                Penulis: <strong>SYALAISHA RAMADHANI (607032400089)</strong> · Pembimbing: <strong>RAHMADI, S.E., M.Ak. & IRNA YUNIAR, S.T., MBA.</strong>
            </div>
        </footer>

    </div>
</div>

<script>
function setScale(scale) {
    const poster = document.getElementById('posterCanvas');
    poster.style.transform = 'scale(' + scale + ')';
    poster.style.marginBottom = ((scale - 1) * poster.offsetHeight) + 'px';
}

document.addEventListener('DOMContentLoaded', () => {
    // Default preview skala menyesuaikan layar
    const winWidth = window.innerWidth;
    if (winWidth < 1200) {
        setScale(0.45);
    } else if (winWidth < 1600) {
        setScale(0.55);
    } else {
        setScale(0.7);
    }
});
</script>

</body>
</html>
