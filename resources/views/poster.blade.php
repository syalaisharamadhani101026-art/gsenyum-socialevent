<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SenyumSpace — Poster TA A1 — SYALAISHA RAMADHANI — Telkom University</title>
    <link rel="icon" href="{{ asset('images/brand/logo-grand-senyum.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Outfit:wght@500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --navy-deep: #07192f;
            --navy-card: #0b2546;
            --blue-primary: #0256d0;
            --blue-gradient: linear-gradient(135deg, #0256d0 0%, #0099ff 100%);
            --cyan-accent: #00b4d8;
            --teal-accent: #0d9488;
            --teal-gradient: linear-gradient(135deg, #0f766e 0%, #14b8a6 100%);
            --green-accent: #00b87c;
            --green-gradient: linear-gradient(135deg, #00875a 0%, #00b87c 100%);
            --purple-accent: #6366f1;
            --purple-gradient: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            --amber-accent: #f59e0b;
            --amber-gradient: linear-gradient(135deg, #d97706 0%, #f59e0b 100%);
            --red-telkom: #bb162b;
            --gold-accent: #c5a059;
            --bg-page: #e8eff9;
            --card-white: #ffffff;
            --card-border: #dbe7f5;
            --text-dark: #0f172a;
            --text-muted: #475569;
            --font-sans: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            --font-display: 'Outfit', 'Plus Jakarta Sans', system-ui, sans-serif;
        }

        *, *::before, *::after { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            background: #232731;
            font-family: var(--font-sans);
            color: var(--text-dark);
            -webkit-font-smoothing: antialiased;
        }

        /* Toolbar Kontrol Skala & Cetak */
        .poster-toolbar {
            position: sticky;
            top: 0;
            z-index: 9999;
            background: #111827;
            color: #fff;
            padding: 10px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 20px rgba(0,0,0,.5);
            font-size: 13px;
        }
        .poster-toolbar h1 {
            margin: 0;
            font-size: 14px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
            color: #f1f5f9;
        }
        .toolbar-actions { display: flex; gap: 8px; align-items: center; }
        .toolbar-btn {
            background: var(--blue-primary);
            color: #fff;
            border: 0;
            padding: 7px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 700;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            transition: all .2s;
        }
        .toolbar-btn:hover { background: #0044a8; }
        .toolbar-btn.secondary { background: #1e293b; color: #cbd5e1; }
        .toolbar-btn.secondary:hover { background: #334155; color: #fff; }

        /* Container Kanvas Poster A1 Portrait (594mm x 841mm) */
        .poster-wrapper {
            padding: 24px 10px;
            display: flex;
            justify-content: center;
            width: 100%;
            overflow-x: auto;
        }
        .poster-a1 {
            width: 594mm;
            min-height: 841mm;
            height: 841mm;
            max-height: 841mm;
            background: linear-gradient(180deg, #edf4fd 0%, #ffffff 26%, #f5f9ff 68%, #ebf3fc 100%);
            box-shadow: 0 20px 60px rgba(0,0,0,.6);
            display: flex;
            flex-direction: column;
            padding: 5.5mm 11mm 5mm;
            gap: 3.2mm;
            position: relative;
            transform-origin: top center;
            overflow: hidden;
            justify-content: space-between;
        }

        /* Aksen Dekoratif Latar Belakang */
        .poster-a1::before {
            content: "";
            position: absolute;
            top: -60mm;
            right: -60mm;
            width: 220mm;
            height: 220mm;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(2,86,208,0.07) 0%, rgba(0,180,216,0.02) 60%, transparent 80%);
            pointer-events: none;
            z-index: 0;
        }
        .poster-a1::after {
            content: "";
            position: absolute;
            bottom: 60mm;
            left: -60mm;
            width: 200mm;
            height: 200mm;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(0,184,124,0.06) 0%, rgba(2,86,208,0.02) 60%, transparent 80%);
            pointer-events: none;
            z-index: 0;
        }

        /* HEADER HERO POSTER: LOGO, BRANDING & IDENTITAS */
        .poster-header-hero {
            position: relative;
            z-index: 1;
            background: #ffffff;
            border: 0.45mm solid var(--card-border);
            border-radius: 3.5mm;
            padding: 3.5mm 6.5mm 3mm;
            box-shadow: 0 1.8mm 7mm rgba(2,86,208,0.06);
            display: flex;
            flex-direction: column;
            gap: 1.8mm;
            flex-shrink: 0;
        }
        .header-topbar-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 0.35mm solid #edf2f9;
            padding-bottom: 1.8mm;
        }
        .logos-group-left {
            display: flex;
            align-items: center;
            gap: 3.8mm;
        }
        .logo-telkom-box {
            display: flex;
            align-items: center;
            gap: 3.2mm;
        }
        .logo-telkom-box img {
            height: 13.5mm;
            width: auto;
            object-fit: contain;
        }
        .univ-text {
            border-left: 0.4mm solid #e2e8f0;
            padding-left: 3.2mm;
            line-height: 1.25;
        }
        .univ-text strong {
            font-family: var(--font-display);
            font-size: 3.5mm;
            color: var(--red-telkom);
            display: block;
            font-weight: 800;
            letter-spacing: 0.2mm;
        }
        .univ-text span {
            font-size: 2.6mm;
            color: var(--text-muted);
            font-weight: 700;
            white-space: nowrap;
        }
        .logo-aisindo-box {
            border-left: 0.4mm solid #e2e8f0;
            padding-left: 3.2mm;
            display: flex;
            align-items: center;
        }
        .logo-aisindo-box img {
            height: 10.5mm;
            width: auto;
            object-fit: contain;
        }
        .logos-group-right {
            display: flex;
            align-items: center;
            gap: 4mm;
        }
        .logos-group-right img.logo-sms {
            height: 13mm;
            width: auto;
            object-fit: contain;
        }
        .logos-group-right img.logo-hotel {
            height: 14mm;
            width: auto;
            object-fit: contain;
        }
        .tagline-pill-corner {
            background: linear-gradient(135deg, #07192f 0%, #1e3a63 100%);
            color: #f8fafc;
            padding: 1.2mm 3.5mm;
            border-radius: 999px;
            font-size: 2.35mm;
            font-weight: 800;
            letter-spacing: 0.3mm;
            text-transform: uppercase;
            box-shadow: 0 1mm 3mm rgba(7,25,47,0.15);
        }

        /* Judul Inovasi Formula Dosen: Nama + Solusi + Dampak */
        .hero-title-area {
            text-align: center;
            padding: 0.3mm 0;
        }
        .brand-title-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 2.5mm;
            margin-bottom: 0.6mm;
        }
        .brand-badge-icon {
            background: var(--blue-gradient);
            color: #fff;
            width: 7mm;
            height: 7mm;
            border-radius: 1.8mm;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4mm;
            box-shadow: 0 1mm 3mm rgba(2,86,208,0.3);
        }
        .brand-name-giant {
            font-family: var(--font-display);
            font-size: 9mm;
            font-weight: 900;
            background: linear-gradient(135deg, #0256d0 0%, #00b4d8 50%, #07192f 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.3mm;
            line-height: 1;
        }
        .brand-subtitle-main {
            font-family: var(--font-display);
            font-size: 4.8mm;
            font-weight: 800;
            color: var(--navy-deep);
            margin: 0 0 0.8mm;
            letter-spacing: -0.1mm;
            line-height: 1.25;
        }
        .brand-tagline-text {
            font-size: 2.9mm;
            color: var(--text-muted);
            margin: 0;
            font-weight: 600;
            line-height: 1.3;
        }

        /* Glassmorphic Author Bar */
        .author-glass-bar {
            background: #f8fafc;
            border: 0.35mm solid #e2e8f0;
            border-radius: 2.2mm;
            padding: 1.6mm 4.5mm;
            display: grid;
            grid-template-columns: 1.15fr 1fr 1.35fr 1.3fr;
            gap: 2.5mm;
            font-size: 2.55mm;
            color: #334155;
            line-height: 1.35;
        }
        .author-glass-bar div strong {
            color: var(--blue-primary);
            display: block;
            font-size: 2.35mm;
            text-transform: uppercase;
            letter-spacing: 0.15mm;
            font-weight: 800;
        }

        /* PILL BADGE JUDUL SEKSI */
        .sec-pill-badge {
            display: inline-flex;
            align-items: center;
            gap: 1.6mm;
            padding: 1.1mm 4.2mm;
            border-radius: 999px;
            color: #ffffff;
            font-family: var(--font-display);
            font-weight: 800;
            font-size: 3.2mm;
            letter-spacing: 0.1mm;
            box-shadow: 0 1mm 3mm rgba(0,0,0,0.12);
            margin-bottom: 1.8mm;
            align-self: flex-start;
        }
        .sec-pill-badge.navy { background: linear-gradient(135deg, #0256d0 0%, #0077e6 100%); }
        .sec-pill-badge.green { background: var(--green-gradient); }
        .sec-pill-badge.purple { background: var(--purple-gradient); }
        .sec-pill-badge.amber { background: var(--amber-gradient); }
        .sec-pill-badge.teal { background: var(--teal-gradient); }

        /* BODY POSTER: MODULAR CARDS */
        .poster-body-grid {
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            gap: 3.2mm;
            flex: 1;
            justify-content: space-between;
        }

        /* KARTU PUTIH MODERN DENGAN SOFT SHADOW */
        .modern-card {
            background: var(--card-white);
            border: 0.4mm solid var(--card-border);
            border-radius: 3.5mm;
            padding: 3mm 4.5mm;
            box-shadow: 0 1.5mm 6mm rgba(11,37,70,0.04);
            display: flex;
            flex-direction: column;
            position: relative;
        }

        /* ROW 1: THE CHALLENGE + OUR SOLUTION + 3D LAPTOP MOCKUP */
        .hero-split-grid {
            display: grid;
            grid-template-columns: 1fr 1.05fr 1.25fr;
            gap: 3.2mm;
            align-items: stretch;
            height: 136mm;
            flex-shrink: 0;
        }
        .hero-col {
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        /* 1. The Challenge */
        .challenge-box {
            background: #f8fafc;
            border: 0.35mm solid #e2e8f0;
            border-radius: 2.2mm;
            padding: 2.5mm 3.5mm;
            font-size: 2.75mm;
            line-height: 1.4;
            color: #334155;
            display: flex;
            flex-direction: column;
            gap: 1.6mm;
            height: 100%;
        }
        .stat-highlight-pill {
            display: flex;
            align-items: center;
            gap: 2.8mm;
            background: #fee2e2;
            border: 0.35mm solid #fca5a5;
            padding: 1.8mm 2.8mm;
            border-radius: 1.8mm;
            color: #991b1b;
            font-size: 2.75mm;
            font-weight: 700;
        }
        .stat-highlight-pill .stat-big {
            font-family: var(--font-display);
            font-size: 5.5mm;
            font-weight: 900;
            line-height: 1;
            color: #b91c1c;
        }
        .challenge-bullet {
            padding-left: 3.5mm;
            position: relative;
            margin: 0.4mm 0;
            font-size: 2.75mm;
        }
        .challenge-bullet::before {
            content: "▪";
            position: absolute;
            left: 0;
            color: #ef4444;
            font-size: 3.5mm;
            line-height: 1;
            top: 0.3mm;
        }
        .challenge-summary-italic {
            font-size: 2.55mm;
            font-style: italic;
            color: var(--text-muted);
            border-top: 0.3mm dashed #cbd5e1;
            padding-top: 1.2mm;
            margin-top: auto;
        }

        /* 2. Our Solution */
        .solution-box {
            background: #f0fdf4;
            border: 0.35mm solid #bbf7d0;
            border-radius: 2.2mm;
            padding: 2.5mm 3.5mm;
            font-size: 2.75mm;
            line-height: 1.4;
            color: #14532d;
            display: flex;
            flex-direction: column;
            gap: 1.6mm;
            height: 100%;
        }
        .solution-lead-text {
            font-size: 2.8mm;
            line-height: 1.4;
        }
        .solution-pills-list {
            display: flex;
            flex-direction: column;
            gap: 1.3mm;
            margin-top: 0.8mm;
        }
        .sol-check-pill {
            background: #ffffff;
            border: 0.35mm solid #86efac;
            padding: 1.3mm 2.5mm;
            border-radius: 1.8mm;
            font-size: 2.65mm;
            font-weight: 700;
            color: #166534;
            display: flex;
            align-items: center;
            gap: 2mm;
            box-shadow: 0 0.6mm 1.8mm rgba(22,101,52,0.05);
        }
        .sol-check-pill span.icon-chk {
            background: var(--green-accent);
            color: #fff;
            width: 4.2mm;
            height: 4.2mm;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.6mm;
            font-weight: 900;
            flex-shrink: 0;
        }

        /* 3D LAPTOP MOCKUP (Fotorealistik CSS) */
        .laptop-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 0 2.5mm;
            height: 100%;
        }
        .laptop-mockup-wrapper {
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            filter: drop-shadow(0 4mm 14mm rgba(7,25,47,0.2));
        }
        .laptop-lid {
            width: 94%;
            background: #1e293b;
            border-radius: 2.8mm 2.8mm 0 0;
            padding: 1.3mm 1.3mm 0;
            box-shadow: inset 0 0.5mm 1mm rgba(255,255,255,0.25);
        }
        .laptop-camera {
            width: 0.9mm;
            height: 0.9mm;
            background: #64748b;
            border-radius: 50%;
            margin: 0.3mm auto 0.7mm;
        }
        .laptop-screen {
            width: 100%;
            aspect-ratio: 16 / 10;
            overflow: hidden;
            border-radius: 1mm;
            background: #0f172a;
        }
        .laptop-screen img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .laptop-base {
            width: 100%;
            height: 3mm;
            background: linear-gradient(to bottom, #e2e8f0 0%, #cbd5e1 50%, #94a3b8 100%);
            border-radius: 0 0 1.8mm 1.8mm;
            position: relative;
            display: flex;
            justify-content: center;
        }
        .laptop-notch {
            width: 16mm;
            height: 1mm;
            background: #64748b;
            border-radius: 0 0 1mm 1mm;
        }
        .laptop-shadow {
            width: 95%;
            height: 2.6mm;
            background: radial-gradient(ellipse at center, rgba(15,23,42,0.3) 0%, rgba(15,23,42,0) 70%);
            margin-top: 0.5mm;
        }

        /* ROW 2: KEY FEATURES + HOW IT WORKS PIPELINE */
        .features-workflow-grid {
            display: grid;
            grid-template-columns: 1.15fr 1.35fr;
            gap: 3.2mm;
            align-items: stretch;
            height: 98mm;
            flex-shrink: 0;
        }

        /* 3. Key Features Circular Cards */
        .features-circle-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2.5mm;
            height: 100%;
        }
        .feature-circle-card {
            background: #f8fafc;
            border: 0.35mm solid #e2e8f0;
            border-radius: 2.2mm;
            padding: 2.5mm 2.2mm;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1.3mm;
            box-shadow: 0 0.8mm 2.5mm rgba(0,0,0,0.03);
            justify-content: center;
        }
        .feature-circle-card .f-circle-icon {
            width: 11mm;
            height: 11mm;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 5mm;
            color: #fff;
            box-shadow: 0 1mm 3mm rgba(0,0,0,0.14);
        }
        .f-circle-icon.blue { background: var(--blue-gradient); }
        .f-circle-icon.green { background: var(--green-gradient); }
        .f-circle-icon.purple { background: var(--purple-gradient); }
        .feature-circle-card strong {
            font-family: var(--font-display);
            font-size: 3mm;
            color: var(--navy-deep);
            display: block;
            line-height: 1.2;
        }
        .feature-circle-card p {
            font-size: 2.55mm;
            color: var(--text-muted);
            margin: 0;
            line-height: 1.32;
        }

        /* 4. How It Works Pipeline Workflow */
        .workflow-pipeline-box {
            background: #f8fafc;
            border: 0.35mm solid #e2e8f0;
            border-radius: 2.2mm;
            padding: 2.8mm 3.5mm;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 100%;
            gap: 1.5mm;
        }
        .pipeline-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 1.3mm;
            flex: 1;
        }
        .step-bubble-num {
            width: 9.5mm;
            height: 9.5mm;
            border-radius: 50%;
            background: #ffffff;
            border: 0.5mm solid var(--blue-primary);
            color: var(--blue-primary);
            font-family: var(--font-display);
            font-weight: 900;
            font-size: 4.2mm;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 0.8mm 2.5mm rgba(2,86,208,0.14);
        }
        .pipeline-step:nth-child(3) .step-bubble-num { border-color: var(--green-accent); color: var(--green-accent); }
        .pipeline-step:nth-child(5) .step-bubble-num { border-color: var(--purple-accent); color: var(--purple-accent); }
        .pipeline-step:nth-child(7) .step-bubble-num { border-color: var(--amber-accent); color: var(--amber-accent); }
        .step-label-title {
            font-family: var(--font-display);
            font-size: 2.85mm;
            font-weight: 800;
            color: var(--navy-deep);
            line-height: 1.2;
        }
        .step-label-sub {
            font-size: 2.35mm;
            color: var(--text-muted);
            line-height: 1.25;
        }
        .step-arrow-divider {
            color: #94a3b8;
            font-size: 5mm;
            font-weight: 900;
            margin-bottom: 2.5mm;
        }

        /* ROW 3: APPLICATION SHOWCASE (HERO SECTION - BESAR, TAJAM & INFORMATIF) */
        .showcase-container-card {
            background: var(--card-white);
            border: 0.4mm solid var(--card-border);
            border-radius: 3.5mm;
            padding: 3.5mm 4.5mm;
            box-shadow: 0 1.5mm 6mm rgba(11,37,70,0.04);
            display: flex;
            flex-direction: column;
            height: 272mm;
            flex-shrink: 0;
            justify-content: space-between;
        }
        .showcase-header-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2mm;
        }
        .showcase-grid-6 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 3.2mm;
            flex: 1;
        }
        .showcase-card {
            background: #ffffff;
            border: 0.35mm solid #cbd5e1;
            border-radius: 2.4mm;
            padding: 2.2mm;
            display: flex;
            flex-direction: column;
            gap: 1.5mm;
            box-shadow: 0 1mm 3.5mm rgba(15,23,42,0.06);
            height: 100%;
        }
        .showcase-img-box {
            width: 100%;
            height: 52mm;
            border-radius: 1.8mm;
            overflow: hidden;
            background: #0f172a;
            border: 0.35mm solid #e2e8f0;
            box-shadow: inset 0 0.5mm 1mm rgba(0,0,0,0.1);
            flex-shrink: 0;
        }
        .showcase-img-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .showcase-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.3mm 0.6mm 0;
        }
        .showcase-lbl {
            font-family: var(--font-display);
            font-size: 2.85mm;
            font-weight: 800;
            color: var(--navy-deep);
            line-height: 1.2;
        }
        .showcase-tag {
            background: #e2e8f0;
            color: #334155;
            padding: 0.5mm 2.2mm;
            border-radius: 1.2mm;
            font-size: 2.2mm;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.15mm;
        }
        .showcase-bullets {
            list-style: none;
            padding: 0.8mm 0.6mm 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 1.1mm;
            border-top: 0.3mm dashed #e2e8f0;
            padding-top: 1.4mm;
            flex: 1;
            justify-content: space-around;
        }
        .showcase-bullets li {
            font-size: 2.65mm;
            line-height: 1.38;
            color: #334155;
            position: relative;
            padding-left: 3.2mm;
        }
        .showcase-bullets li::before {
            content: "•";
            position: absolute;
            left: 0;
            color: var(--blue-primary);
            font-size: 3.5mm;
            line-height: 1;
            top: -0.2mm;
        }

        /* ROW 4: TECHNOLOGY & QA + EVIDENCE & IMPACT + TRY APPLICATION */
        .bottom-three-grid {
            display: grid;
            grid-template-columns: 1fr 1.35fr 0.85fr;
            gap: 3.2mm;
            align-items: stretch;
            height: 135mm;
            flex-shrink: 0;
        }

        /* 6. Technology & QA */
        .tech-qa-card-body {
            background: #f8fafc;
            border: 0.35mm solid #e2e8f0;
            border-radius: 2.2mm;
            padding: 2.4mm 3mm;
            display: flex;
            flex-direction: column;
            gap: 1.8mm;
            height: 100%;
        }
        .tech-badges-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.4mm;
        }
        .tech-pill-item {
            background: #ffffff;
            border: 0.35mm solid #cbd5e1;
            border-radius: 1.8mm;
            padding: 1.4mm 2mm;
            font-size: 2.55mm;
            font-weight: 700;
            color: #1e293b;
            display: flex;
            align-items: center;
            gap: 1.6mm;
        }
        .qa-check-list {
            border-top: 0.3mm dashed #cbd5e1;
            padding-top: 1.6mm;
            display: flex;
            flex-direction: column;
            gap: 1.2mm;
            font-size: 2.55mm;
            color: #334155;
        }
        .qa-check-row {
            display: flex;
            align-items: center;
            gap: 1.8mm;
        }
        .qa-check-icon {
            color: var(--purple-accent);
            font-weight: 900;
            font-size: 2.8mm;
        }

        /* 7. Evidence & Impact */
        .impact-card-body {
            background: #f0fdf4;
            border: 0.35mm solid #bbf7d0;
            border-radius: 2.2mm;
            padding: 2.4mm 3.2mm;
            display: flex;
            flex-direction: column;
            gap: 1.8mm;
            height: 100%;
        }
        .impact-kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.8mm;
        }
        .kpi-mini-box {
            background: #ffffff;
            border: 0.35mm solid #86efac;
            border-radius: 1.8mm;
            padding: 2mm 0.8mm;
            text-align: center;
            box-shadow: 0 0.6mm 1.8mm rgba(22,101,52,0.06);
        }
        .kpi-mini-num {
            font-family: var(--font-display);
            font-size: 5.5mm;
            font-weight: 900;
            color: #047857;
            line-height: 1;
            margin-bottom: 0.5mm;
        }
        .kpi-mini-lbl {
            font-size: 2.25mm;
            color: #166534;
            font-weight: 700;
            line-height: 1.2;
            text-transform: uppercase;
        }
        .impact-quote-bubble {
            background: #ffffff;
            border-left: 1mm solid var(--green-accent);
            border-radius: 1.6mm;
            padding: 1.8mm 2.8mm;
            font-size: 2.55mm;
            font-style: italic;
            color: #166534;
            line-height: 1.38;
            margin-top: auto;
        }

        /* 8. Try Our Application */
        .try-app-body {
            background: #fffbeb;
            border: 0.35mm solid #fde68a;
            border-radius: 2.2mm;
            padding: 2.4mm 2.4mm;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 1.6mm;
            height: 100%;
            justify-content: center;
        }
        .qr-frame-box {
            background: #ffffff;
            border: 0.45mm solid #f59e0b;
            border-radius: 2mm;
            padding: 1.6mm;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 0.8mm 2.5mm rgba(217,119,6,0.15);
        }
        .qr-frame-box svg {
            width: 25mm;
            height: 25mm;
            display: block;
        }
        .scan-me-btn {
            background: var(--amber-gradient);
            color: #ffffff;
            padding: 1.3mm 3.8mm;
            border-radius: 999px;
            font-family: var(--font-display);
            font-weight: 800;
            font-size: 2.65mm;
            display: flex;
            align-items: center;
            gap: 1.5mm;
            box-shadow: 0 1mm 3mm rgba(217,119,6,0.25);
        }
        .try-app-text {
            font-size: 2.25mm;
            color: #92400e;
            margin: 0;
            line-height: 1.32;
        }

        /* ROW 5: LANDASAN TEORI & KONTRIBUSI ILMIAH SIA (TINGGI PROPORSIONAL RAPAT 74MM) */
        .theory-framework-card {
            background: #ffffff;
            border: 0.4mm solid var(--card-border);
            border-radius: 3.5mm;
            padding: 2.8mm 4.5mm;
            box-shadow: 0 1.5mm 6mm rgba(11,37,70,0.04);
            display: flex;
            flex-direction: column;
            height: 74mm;
            flex-shrink: 0;
            justify-content: space-between;
        }
        .theory-pillars-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 3.2mm;
            flex: 1;
        }
        .theory-item-box {
            background: #f8fafc;
            border: 0.35mm solid #e2e8f0;
            border-radius: 2.2mm;
            padding: 2.2mm 3mm;
            display: flex;
            flex-direction: column;
            gap: 1.2mm;
            height: 100%;
            justify-content: space-between;
        }
        .theory-item-title {
            font-family: var(--font-display);
            font-size: 2.85mm;
            font-weight: 800;
            color: var(--navy-deep);
            display: flex;
            align-items: center;
            gap: 1.8mm;
            line-height: 1.25;
            border-bottom: 0.3mm solid #e2e8f0;
            padding-bottom: 1mm;
        }
        .theory-item-bullets {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 0.9mm;
            flex: 1;
            justify-content: space-around;
        }
        .theory-item-bullets li {
            font-size: 2.5mm;
            color: #475569;
            line-height: 1.35;
            position: relative;
            padding-left: 3mm;
        }
        .theory-item-bullets li::before {
            content: "▪";
            position: absolute;
            left: 0;
            color: var(--teal-accent);
            font-size: 3.2mm;
            line-height: 1;
            top: 0.2mm;
        }

        /* BOTTOM HERO FOOTER (Navy Sesuai SmartEduCloud) */
        .bottom-hero-footer {
            background: linear-gradient(135deg, #07192f 0%, #0d2847 100%);
            color: #ffffff;
            border-radius: 3mm;
            padding: 2.8mm 6mm;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2mm 8mm rgba(7,25,47,0.25);
            flex-shrink: 0;
            border-top: 0.8mm solid #00b4d8;
        }
        .footer-brand-title {
            display: flex;
            align-items: center;
            gap: 3.2mm;
        }
        .trophy-icon-gold {
            font-size: 6.5mm;
            line-height: 1;
        }
        .footer-title-texts {
            line-height: 1.2;
        }
        .footer-title-texts strong {
            font-family: var(--font-display);
            font-size: 4.2mm;
            font-weight: 900;
            color: #ffffff;
            letter-spacing: 0.1mm;
        }
        .footer-title-texts span {
            font-size: 2.6mm;
            color: #94a3b8;
            display: block;
            margin-top: 0.5mm;
        }
        .footer-credits-right {
            text-align: right;
            line-height: 1.35;
            font-size: 2.6mm;
            color: #cbd5e1;
        }
        .footer-credits-right strong {
            color: #ffffff;
            font-weight: 800;
        }
        .footer-credits-right .inst-line {
            color: #38bdf8;
            font-weight: 700;
        }

        /* ATURAN CETAK / SIMPAN PDF (A1 594x841mm) */
        @page {
            size: 594mm 841mm;
            margin: 0;
        }
        @media print {
            body { background: none !important; }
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
    <h1><x-icon name="spark" size="18"/> Pratinjau Poster Ilmiah A1 (594 × 841 mm) — SenyumSpace (Telkom University)</h1>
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
        
        <!-- HEADER HERO: LOGOS RESMI, SENYUMSPACE BRAND & IDENTITAS -->
        <header class="poster-header-hero">
            <div class="header-topbar-row">
                <div class="logos-group-left">
                    <div class="logo-telkom-box">
                        <img src="{{ asset('images/brand/logo-telkom-university.png') }}" alt="Logo Telkom University">
                        <div class="univ-text">
                            <strong>TELKOM UNIVERSITY</strong>
                            <span>Program Studi Sistem Informasi Akuntansi</span>
                        </div>
                    </div>
                    <div class="logo-aisindo-box">
                        <img src="{{ asset('images/brand/logo-aisindo.png') }}" alt="Logo Resmi AISINDO">
                    </div>
                </div>

                <div class="logos-group-right">
                    <img src="{{ asset('images/brand/logo-pt-sumber-mulia-sakti.png') }}" class="logo-sms" alt="Logo PT. Sumber Mulia Sakti">
                    <img src="{{ asset('images/brand/logo-grand-senyum.png') }}" class="logo-hotel" alt="Logo Grand Senyum Hotel">
                    <span class="tagline-pill-corner">Innovate • Empower • Transform</span>
                </div>
            </div>

            <div class="hero-title-area">
                <div class="brand-title-row">
                    <span class="brand-badge-icon">✨</span>
                    <span class="brand-name-giant">SenyumSpace</span>
                </div>
                <h2 class="brand-subtitle-main">Transformasi Idle Assets Hotel Menjadi Lifestyle Hub Melalui Sistem Sosioteknis & Otomasi Akuntansi Terpadu</h2>
                <p class="brand-tagline-text">Smart Social Event Management, Real-Time Accounting ERP & Executive Decision Support System for Sustainable Hospitality Growth</p>
            </div>

            <!-- Glassmorphic Author Bar -->
            <div class="author-glass-bar">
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
                    1. RAHMADI, S.E., M.Ak. · 2. IRNA YUNIAR, S.T., MBA.
                </div>
                <div>
                    <strong>Perguruan Tinggi & Mitra:</strong>
                    TELKOM UNIVERSITY & PT. SUMBER MULIA SAKTI
                </div>
            </div>
        </header>

        <!-- KONTEN UTAMA POSTER: 5 BARIS MODULAR DENGAN GAYA VISUAL SMARTEDUCLOUD -->
        <div class="poster-body-grid">

            <!-- BARIS 1: THE CHALLENGE + OUR SOLUTION + 3D LAPTOP MOCKUP -->
            <div class="hero-split-grid">
                
                <!-- 1. The Challenge (Masalah) -->
                <div class="modern-card hero-col">
                    <span class="sec-pill-badge navy">1. The Challenge · The Problem</span>
                    <div class="challenge-box">
                        <div class="stat-highlight-pill">
                            <span class="stat-big">>60%</span>
                            <div><strong>Idle Capacity Venue Event</strong><br><small>Ballroom & Poolside kosong di luar jam sarapan</small></div>
                        </div>
                        <div class="challenge-bullet"><strong>Animo Event Sosial Tinggi:</strong> Komunitas urban & wisatawan mencari event kebugaran, musik, dan workshop kreatif di Yogyakarta.</div>
                        <div class="challenge-bullet"><strong>Manajemen Event Manual:</strong> Pemesanan via chat lambat, tanpa pemesanan instan, & tanpa preferensi makanan tamu (diet/alergi).</div>
                        <div class="challenge-bullet"><strong>Validasi Hari-H Rentan:</strong> Absensi kertas lambat (~3 menit/tamu), memicu antrean panjang & rawan tiket ganda/palsu.</div>
                        <div class="challenge-bullet"><strong>Kebocoran Kas Event (SIA):</strong> Kasir tiket acara terpisah dari Buku Besar; memicu selisih kas fisik & rekonsiliasi lambat (H+3).</div>
                        <div class="challenge-summary-italic">Ketiadaan sistem terpadu menghambat monetisasi venue sosial hotel dan memicu risiko kebocoran kas.</div>
                    </div>
                </div>

                <!-- 2. Our Solution (Solusi Inovatif) -->
                <div class="modern-card hero-col">
                    <span class="sec-pill-badge green">2. Our Solution · The Innovation</span>
                    <div class="solution-box">
                        <div class="solution-lead-text">
                            💡 <strong>SenyumSpace</strong> adalah platform manajemen event sosial terpadu berbasis web yang mentransformasi kapasitas fasilitas menganggur hotel menjadi sentra gaya hidup bernilai ekonomi tinggi.
                        </div>
                        <div class="solution-pills-list">
                            <div class="sol-check-pill">
                                <span class="icon-chk">✔</span>
                                <div><strong>Triad Sosioteknis Terpadu:</strong> Harmonisasi Manusia, Proses, & Teknologi.</div>
                            </div>
                            <div class="sol-check-pill">
                                <span class="icon-chk">✔</span>
                                <div><strong>Zero-Friction Hospitality:</strong> Guest checkout <90s & Chatbot AI Concierge 24/7.</div>
                            </div>
                            <div class="sol-check-pill">
                                <span class="icon-chk">✔</span>
                                <div><strong>Real-Time Accounting ERP:</strong> Jurnal double-entry instan tanpa selisih kas.</div>
                            </div>
                            <div class="sol-check-pill">
                                <span class="icon-chk">✔</span>
                                <div><strong>Executive DSS for GM:</strong> Analitik utilisasi aset & optimasi metrik RevPASF.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3D Laptop Mockup -->
                <div class="modern-card laptop-container">
                    <div class="laptop-mockup-wrapper">
                        <div class="laptop-lid">
                            <div class="laptop-camera"></div>
                            <div class="laptop-screen">
                                <img src="{{ asset('images/poster/screenshot-home.png') }}" alt="Antarmuka SenyumSpace Live">
                            </div>
                        </div>
                        <div class="laptop-base">
                            <div class="laptop-notch"></div>
                        </div>
                        <div class="laptop-shadow"></div>
                    </div>
                </div>

            </div>

            <!-- BARIS 2: KEY FEATURES + HOW IT WORKS PIPELINE -->
            <div class="features-workflow-grid">
                
                <!-- 3. Key Features -->
                <div class="modern-card">
                    <span class="sec-pill-badge navy">3. Key Features · Why Choose SenyumSpace?</span>
                    <div class="features-circle-row">
                        <div class="feature-circle-card">
                            <div class="f-circle-icon blue">⚡</div>
                            <strong>Zero-Friction Access</strong>
                            <p>Reservasi instan <90s tanpa login, bilingual ID/EN, opsi dietary F&B, & 1-klik Google Calendar.</p>
                        </div>
                        <div class="feature-circle-card">
                            <div class="f-circle-icon green">🛡️</div>
                            <strong>Anti-Fraud Security</strong>
                            <p>Pindai QR Gatekeeper <4s di venue hotel, proteksi tiket ganda otomatis, & live attendance tracker.</p>
                        </div>
                        <div class="feature-circle-card">
                            <div class="f-circle-icon purple">📊</div>
                            <strong>Real-Time Accounting</strong>
                            <p>Jurnal double-entry otomatis (Kas vs Pendapatan), posting Buku Besar, & nol selisih kasir.</p>
                        </div>
                    </div>
                </div>

                <!-- 4. How It Works Pipeline -->
                <div class="modern-card">
                    <span class="sec-pill-badge navy">4. How It Works? · Simple & Seamless Workflow</span>
                    <div class="workflow-pipeline-box">
                        <div class="pipeline-step">
                            <div class="step-bubble-num">1</div>
                            <span class="step-label-title">Pilih Acara</span>
                            <span class="step-label-sub">Katalog & Simulator</span>
                        </div>
                        <span class="step-arrow-divider">➔</span>
                        <div class="pipeline-step">
                            <div class="step-bubble-num">2</div>
                            <span class="step-label-title">Checkout Instan</span>
                            <span class="step-label-sub">Midtrans & E-Ticket</span>
                        </div>
                        <span class="step-arrow-divider">➔</span>
                        <div class="pipeline-step">
                            <div class="step-bubble-num">3</div>
                            <span class="step-label-title">Scan Gatekeeper</span>
                            <span class="step-label-sub">Validasi QR <4s Hari-H</span>
                        </div>
                        <span class="step-arrow-divider">➔</span>
                        <div class="pipeline-step">
                            <div class="step-bubble-num">4</div>
                            <span class="step-label-title">Jurnal ERP & DSS</span>
                            <span class="step-label-sub">Buku Besar & DSS GM</span>
                        </div>
                    </div>
                </div>

            </div>

            <!-- BARIS 3: APPLICATION SHOWCASE (HERO SECTION - BESAR, TAJAM & MEMENUHI SYARAT DOSEN) -->
            <div class="showcase-container-card">
                <div class="showcase-header-row">
                    <span class="sec-pill-badge navy" style="margin-bottom:0;">5. Application Showcase · Implementasi Antarmuka Sistem</span>
                    <span style="font-size:2.8mm;font-weight:700;color:var(--text-muted);">6 Modul Antarmuka Terintegrasi — Pemaparan Fitur Lengkap & Keunggulan Fungsional</span>
                </div>
                <div class="showcase-grid-6">
                    
                    <!-- Modul 1 -->
                    <div class="showcase-card">
                        <div class="showcase-img-box">
                            <img src="{{ asset('images/poster/screenshot-home.png') }}" alt="Katalog Acara Publik">
                        </div>
                        <div class="showcase-meta">
                            <span class="showcase-lbl">1. Katalog Acara Gaya Hidup Publik</span>
                            <span class="showcase-tag">Pilar Tamu</span>
                        </div>
                        <ul class="showcase-bullets">
                            <li>Kurasi event lifestyle terpadu (Wellness Yoga, Acoustic Sunset, Barista Workshop).</li>
                            <li>Detail rundown interaktif, kapasitas venue live, & profil instruktur profesional.</li>
                            <li>Didukung <strong>Chatbot AI Concierge 24/7</strong> untuk rekomendasi cepat & FAQ tamu.</li>
                        </ul>
                    </div>

                    <!-- Modul 2 -->
                    <div class="showcase-card">
                        <div class="showcase-img-box">
                            <img src="{{ asset('images/poster/screenshot-ticket.png') }}" alt="E-Ticket Tamu">
                        </div>
                        <div class="showcase-meta">
                            <span class="showcase-lbl">2. E-Ticket QR & Akses Reservasi Tamu</span>
                            <span class="showcase-tag">Pilar Tamu</span>
                        </div>
                        <ul class="showcase-bullets">
                            <li>Dynamic QR Code unik berenkripsi SHA-256 anti-pemalsuan & anti-duplikasi.</li>
                            <li>Kustomisasi preferensi makanan (Halal, Vegan, Alergi) terkirim otomatis ke F&B.</li>
                            <li>Fitur 1-klik unduh tiket PDF & integrasi jadwal ke Google Calendar / Apple iCal.</li>
                        </ul>
                    </div>

                    <!-- Modul 3 -->
                    <div class="showcase-card">
                        <div class="showcase-img-box">
                            <img src="{{ asset('images/poster/screenshot-banquet.png') }}" alt="Simulator Banquet">
                        </div>
                        <div class="showcase-meta">
                            <span class="showcase-lbl">3. Simulator Paket Banquet & Wedding</span>
                            <span class="showcase-tag">Pilar Organisasi</span>
                        </div>
                        <ul class="showcase-bullets">
                            <li>Simulasi anggaran interaktif: sewa ballroom, banquet set, lighting, & dekorasi.</li>
                            <li>Kalkulasi biaya otomatis berdasarkan jumlah pax & opsi paket katering pilihan.</li>
                            <li>Otomasi pembuatan formulir penawaran resmi (quotation) hotel untuk klien acara.</li>
                        </ul>
                    </div>

                    <!-- Modul 4 -->
                    <div class="showcase-card">
                        <div class="showcase-img-box">
                            <img src="{{ asset('images/poster/screenshot-gatekeeper.png') }}" alt="Terminal Gatekeeper">
                        </div>
                        <div class="showcase-meta">
                            <span class="showcase-lbl">4. Terminal Gatekeeper Check-In Hari-H</span>
                            <span class="showcase-tag">Pilar Organisasi</span>
                        </div>
                        <ul class="showcase-bullets">
                            <li>Pemindai QR kamera responsif via tablet/HP staf (<4 detik per pengunjung).</li>
                            <li>Validasi visual instan (Hijau: Tiket Valid, Merah: Tiket Kadaluarsa / Pernah Dipakai).</li>
                            <li>Live attendance tracker untuk pemantauan kapasitas dan kuota ruangan real-time.</li>
                        </ul>
                    </div>

                    <!-- Modul 5 -->
                    <div class="showcase-card">
                        <div class="showcase-img-box">
                            <img src="{{ asset('images/poster/screenshot-journal.png') }}" alt="Jurnal Umum ERP">
                        </div>
                        <div class="showcase-meta">
                            <span class="showcase-lbl">5. Penjurnalan Double-Entry ERP SIA</span>
                            <span class="showcase-tag">Pilar Teknologi</span>
                        </div>
                        <ul class="showcase-bullets">
                            <li>Otomasi jurnal: <strong>[D] Kas/Bank</strong> vs <strong>[K] Pendapatan Acara Sosial</strong> secara instan.</li>
                            <li>Posting Buku Besar & Neraca Saldo real-time tanpa input manual kasir.</li>
                            <li>Audit trail lengkap dengan timestamp dan integrasi settlement Midtrans payment.</li>
                        </ul>
                    </div>

                    <!-- Modul 6 -->
                    <div class="showcase-card">
                        <div class="showcase-img-box">
                            <img src="{{ asset('images/poster/screenshot-dss.png') }}" alt="Executive DSS GM">
                        </div>
                        <div class="showcase-meta">
                            <span class="showcase-lbl">6. Dashboard Executive DSS GM</span>
                            <span class="showcase-tag">Pilar Teknologi</span>
                        </div>
                        <ul class="showcase-bullets">
                            <li>Dashboard eksekutif GM: visualisasi okupansi venue, margin kontribusi, & tren sales.</li>
                            <li>Metrik <strong>RevPASF</strong> (Revenue per Available Square Foot) untuk evaluasi aset menganggur.</li>
                            <li>Rekomendasi taktis berbasis data historis untuk jadwal acara & strategi penetapan harga.</li>
                        </ul>
                    </div>

                </div>
            </div>

            <!-- BARIS 4: TECHNOLOGY & QA + EVIDENCE & IMPACT + TRY OUR APP -->
            <div class="bottom-three-grid">
                
                <!-- 6. Technology & QA -->
                <div class="modern-card">
                    <span class="sec-pill-badge purple">6. Technology & Agile QA</span>
                    <div class="tech-qa-card-body">
                        <div class="tech-badges-grid">
                            <div class="tech-pill-item">🐘 Laravel 11 / PHP 8.2</div>
                            <div class="tech-pill-item">🗄️ MySQL ACID Engine</div>
                            <div class="tech-pill-item">💳 Midtrans Snap API</div>
                            <div class="tech-pill-item">🤖 Chatbot AI Concierge</div>
                            <div class="tech-pill-item">🔒 SHA-256 / TLS 1.3</div>
                            <div class="tech-pill-item">📱 Mobile PWA Ready</div>
                        </div>
                        <div class="qa-check-list">
                            <div class="qa-check-row"><span class="qa-check-icon">✔</span> <strong>Agile Scrum 4-Sprint:</strong> Siklus rilis iteratif berbasis feedback mitra.</div>
                            <div class="qa-check-row"><span class="qa-check-icon">✔</span> <strong>Concurrency Test:</strong> Zero overbooking uji 50 user simultan.</div>
                            <div class="qa-check-row"><span class="qa-check-icon">✔</span> <strong>ACID Rollback:</strong> Konsistensi jurnal & kas 100% terjaga tanpa selisih.</div>
                            <div class="qa-check-row"><span class="qa-check-icon">✔</span> <strong>UAT Usability:</strong> Skor SUS 88.5 / Grade A (Staf Grand Senyum).</div>
                        </div>
                    </div>
                </div>

                <!-- 7. Evidence & Impact -->
                <div class="modern-card">
                    <span class="sec-pill-badge green">7. Evidence & Impact · Real Results</span>
                    <div class="impact-card-body">
                        <div class="impact-kpi-grid">
                            <div class="kpi-mini-box">
                                <div class="kpi-mini-num">+28%</div>
                                <div class="kpi-mini-lbl">Non-Room Revenue</div>
                            </div>
                            <div class="kpi-mini-box">
                                <div class="kpi-mini-num">>75%</div>
                                <div class="kpi-mini-lbl">Okupansi Weekend</div>
                            </div>
                            <div class="kpi-mini-box">
                                <div class="kpi-mini-num">< 4s</div>
                                <div class="kpi-mini-lbl">Scan Gatekeeper</div>
                            </div>
                            <div class="kpi-mini-box">
                                <div class="kpi-mini-num">100%</div>
                                <div class="kpi-mini-lbl">Akurasi Kas vs ERP</div>
                            </div>
                        </div>
                        <div class="impact-quote-bubble">
                            "SenyumSpace membuktikan pendekatan sosioteknis efektif mentransformasi fasilitas hotel yang menganggur menjadi lifestyle hub yang menguntungkan dan akuntabel."
                            <br><small style="font-weight:700;color:#047857;">— General Manager & Head of Finance, Grand Senyum Hotel Yogyakarta</small>
                        </div>
                    </div>
                </div>

                <!-- 8. Try Our Application -->
                <div class="modern-card">
                    <span class="sec-pill-badge amber">8. Try Our Application</span>
                    <div class="try-app-body">
                        <div class="qr-frame-box">
                            <!-- Clean Vector QR Code SVG -->
                            <svg viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <rect width="100" height="100" fill="#ffffff"/>
                                <!-- Top-Left Finder -->
                                <rect x="5" y="5" width="28" height="28" fill="#07192f" rx="3"/>
                                <rect x="9" y="9" width="20" height="20" fill="#ffffff" rx="2"/>
                                <rect x="13" y="13" width="12" height="12" fill="#0256d0" rx="1.5"/>
                                <!-- Top-Right Finder -->
                                <rect x="67" y="5" width="28" height="28" fill="#07192f" rx="3"/>
                                <rect x="71" y="9" width="20" height="20" fill="#ffffff" rx="2"/>
                                <rect x="75" y="13" width="12" height="12" fill="#0256d0" rx="1.5"/>
                                <!-- Bottom-Left Finder -->
                                <rect x="5" y="67" width="28" height="28" fill="#07192f" rx="3"/>
                                <rect x="9" y="71" width="20" height="20" fill="#ffffff" rx="2"/>
                                <rect x="13" y="75" width="12" height="12" fill="#0256d0" rx="1.5"/>
                                <!-- QR Data Pattern Modules -->
                                <rect x="37" y="7" width="5" height="5" fill="#07192f"/>
                                <rect x="47" y="7" width="5" height="5" fill="#07192f"/>
                                <rect x="57" y="7" width="5" height="5" fill="#07192f"/>
                                <rect x="37" y="17" width="5" height="5" fill="#07192f"/>
                                <rect x="42" y="22" width="5" height="5" fill="#0256d0"/>
                                <rect x="52" y="17" width="5" height="5" fill="#07192f"/>
                                <rect x="57" y="27" width="5" height="5" fill="#07192f"/>
                                <rect x="7" y="37" width="5" height="5" fill="#07192f"/>
                                <rect x="17" y="37" width="5" height="5" fill="#07192f"/>
                                <rect x="27" y="37" width="5" height="5" fill="#0256d0"/>
                                <rect x="37" y="37" width="5" height="5" fill="#07192f"/>
                                <rect x="47" y="37" width="5" height="5" fill="#07192f"/>
                                <rect x="57" y="37" width="5" height="5" fill="#0256d0"/>
                                <rect x="67" y="37" width="5" height="5" fill="#07192f"/>
                                <rect x="77" y="37" width="5" height="5" fill="#07192f"/>
                                <rect x="87" y="37" width="5" height="5" fill="#07192f"/>
                                <rect x="12" y="47" width="5" height="5" fill="#07192f"/>
                                <rect x="22" y="52" width="5" height="5" fill="#07192f"/>
                                <rect x="32" y="47" width="5" height="5" fill="#0256d0"/>
                                <rect x="42" y="47" width="5" height="5" fill="#07192f"/>
                                <rect x="52" y="52" width="5" height="5" fill="#07192f"/>
                                <rect x="62" y="47" width="5" height="5" fill="#07192f"/>
                                <rect x="72" y="52" width="5" height="5" fill="#0256d0"/>
                                <rect x="82" y="47" width="5" height="5" fill="#07192f"/>
                                <rect x="7" y="57" width="5" height="5" fill="#07192f"/>
                                <rect x="27" y="57" width="5" height="5" fill="#07192f"/>
                                <rect x="37" y="57" width="5" height="5" fill="#07192f"/>
                                <rect x="47" y="62" width="5" height="5" fill="#07192f"/>
                                <rect x="57" y="57" width="5" height="5" fill="#0256d0"/>
                                <rect x="77" y="57" width="5" height="5" fill="#07192f"/>
                                <rect x="37" y="67" width="5" height="5" fill="#07192f"/>
                                <rect x="47" y="72" width="5" height="5" fill="#0256d0"/>
                                <rect x="57" y="67" width="5" height="5" fill="#07192f"/>
                                <rect x="67" y="67" width="5" height="5" fill="#07192f"/>
                                <rect x="77" y="72" width="5" height="5" fill="#07192f"/>
                                <rect x="87" y="67" width="5" height="5" fill="#07192f"/>
                                <rect x="42" y="82" width="5" height="5" fill="#07192f"/>
                                <rect x="52" y="77" width="5" height="5" fill="#07192f"/>
                                <rect x="62" y="82" width="5" height="5" fill="#0256d0"/>
                                <rect x="72" y="82" width="5" height="5" fill="#07192f"/>
                                <rect x="82" y="77" width="5" height="5" fill="#07192f"/>
                                <rect x="37" y="87" width="5" height="5" fill="#07192f"/>
                                <rect x="57" y="87" width="5" height="5" fill="#07192f"/>
                                <rect x="67" y="87" width="5" height="5" fill="#07192f"/>
                                <rect x="87" y="87" width="5" height="5" fill="#07192f"/>
                            </svg>
                        </div>
                        <div class="scan-me-btn">📱 Scan Live Demo!</div>
                        <p class="try-app-text">Coba langsung katalog acara publik & simulasi reservasi tiket!</p>
                    </div>
                </div>

            </div>

            <!-- BARIS 5: LANDASAN TEORI & KONTRIBUSI ILMIAH SISTEM INFORMASI AKUNTANSI -->
            <div class="theory-framework-card">
                <span class="sec-pill-badge teal" style="margin-bottom:1.5mm;">9. Landasan Teori & Kontribusi Ilmiah SIA · Academic Framework</span>
                <div class="theory-pillars-grid">
                    
                    <div class="theory-item-box">
                        <div class="theory-item-title">🏛️ Model Sosioteknis Leavitt (1965)</div>
                        <ul class="theory-item-bullets">
                            <li><strong>Task:</strong> Optimalisasi idle assets (ballroom/poolside) menjadi sentra gaya hidup komersial.</li>
                            <li><strong>People:</strong> Peningkatan kapabilitas staf operasional hotel & pengalaman tamu zero-friction.</li>
                            <li><strong>Structure:</strong> SOP validasi gatekeeper hari-H & otorisasi kasir terintegrasi tanpa fraud.</li>
                            <li><strong>Technology:</strong> Platform web ERP adaptif dengan QR security & AI concierge 24/7.</li>
                        </ul>
                    </div>

                    <div class="theory-item-box">
                        <div class="theory-item-title">📑 Standar Akuntansi Keuangan (SAK ETAP)</div>
                        <ul class="theory-item-bullets">
                            <li><strong>Pengakuan Akrual:</strong> Pencatatan pendapatan real-time saat transaksi berhasil diverifikasi.</li>
                            <li><strong>Double-Entry Otomatis:</strong> Penjurnalan [D] Kas/Bank vs [K] Pendapatan Acara tanpa manual kasir.</li>
                            <li><strong>Integritas Audit Trail:</strong> Jejak waktu audit lengkap dan rekonsiliasi kasir otomatis tanpa selisih.</li>
                            <li><strong>Transparansi Tata Kelola:</strong> Penyajian Buku Besar & Neraca Saldo sesuai prinsip GCG.</li>
                        </ul>
                    </div>

                    <div class="theory-item-box">
                        <div class="theory-item-title">📈 Hospitality Revenue Management (Kimes)</div>
                        <ul class="theory-item-bullets">
                            <li><strong>Metrik RevPASF:</strong> Pengukuran Revenue per Available Square Foot ruang fasilitas hotel.</li>
                            <li><strong>Duration Control:</strong> Manajemen alokasi waktu dan rotasi okupansi di luar jam sarapan.</li>
                            <li><strong>Monetisasi Event Sosial:</strong> Membuka diversifikasi pendapatan baru melalui optimalisasi ruang acara.</li>
                            <li><strong>Sustainable Growth:</strong> Menciptakan ekosistem gaya hidup berkelanjutan bernilai ekonomi tinggi.</li>
                        </ul>
                    </div>

                </div>
            </div>

        </div>

        <!-- BOTTOM HERO FOOTER (Navy Sesuai SmartEduCloud) -->
        <footer class="bottom-hero-footer">
            <div class="footer-brand-title">
                <span class="trophy-icon-gold">🏆</span>
                <div class="footer-title-texts">
                    <strong>SenyumSpace</strong>
                    <span>Transformasi Ruangan Hotel Menjadi Lifestyle Hub Terpadu</span>
                </div>
            </div>
            <div class="footer-credits-right">
                <div>Penulis: <strong>SYALAISHA RAMADHANI (607032400089)</strong> · Dosen Pembimbing: <strong>1. RAHMADI, S.E., M.Ak. · 2. IRNA YUNIAR, S.T., MBA.</strong></div>
                <div class="inst-line">PROGRAM STUDI SISTEM INFORMASI AKUNTANSI · TELKOM UNIVERSITY & PT. SUMBER MULIA SAKTI</div>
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
    const winWidth = window.innerWidth;
    if (winWidth < 1200) {
        setScale(0.42);
    } else if (winWidth < 1600) {
        setScale(0.55);
    } else {
        setScale(0.7);
    }
});
</script>

</body>
</html>
