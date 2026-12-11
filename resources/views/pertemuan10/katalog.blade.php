<!DOCTYPE html>
<html lang="id" data-tema="{{ $tema }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ringkasan Fasilitas — {{ config('app.name', 'CampusSpace') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <style>
        /* Token Warm Academic Emerald (DESIGN.md): canvas hangat, emerald dalam, border stone 1px, radius 10px. */
        :root {
            --primary: #005d42;
            --primary-container: #047857;
            --primary-hover: #065f46;
            --accent: #39684a;
            --bg: #fbf9f6;
            --surface: #ffffff;
            --surface-alt: #f5f3f0;
            --surface-chip: #efeeeb;
            --surface-hover: #faf8f5;
            --border: #e7e5e4;
            --text: #1c1917;
            --muted: #57534e;
            --input-bg: #ffffff;
            --input-border: #d6d3d1;
            --focus-ring: rgba(4, 120, 87, 0.15);
            --ok-bg: #bbefc9;
            --ok-text: #215034;
            --warn-bg: #ffdcc3;
            --warn-text: #6e3900;
            --danger-bg: #ffdad6;
            --danger-text: #93000a;
            --flash-ok-bg: #e2f5e9;
            --flash-ok-border: #9cc7a8;
            --flash-ok-text: #00210f;
            --flash-galat-bg: #ffdad6;
            --flash-galat-border: #ffb77d;
            --flash-galat-text: #93000a;
            --selected-bg: rgba(187, 239, 201, 0.45);
        }
        [data-tema="gelap"] {
            --primary: #7bd8b1;
            --primary-container: #047857;
            --primary-hover: #065f46;
            --accent: #a0d2ae;
            --bg: #1b1c1a;
            --surface: #30312f;
            --surface-alt: #3a3b38;
            --surface-chip: #464743;
            --surface-hover: #3a3b38;
            --border: #57534e;
            --text: #f2f0ed;
            --muted: #bdc9c1;
            --input-bg: #30312f;
            --input-border: #6e7a73;
            --focus-ring: rgba(123, 216, 177, 0.25);
            --ok-bg: #215034;
            --ok-text: #bbefc9;
            --warn-bg: #6e3900;
            --warn-text: #ffdcc3;
            --danger-bg: #93000a;
            --danger-text: #ffdad6;
            --flash-ok-bg: #215034;
            --flash-ok-border: #39684a;
            --flash-ok-text: #bbefc9;
            --flash-galat-bg: #93000a;
            --flash-galat-border: #ba1a1a;
            --flash-galat-text: #ffdad6;
            --selected-bg: rgba(57, 104, 74, 0.45);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }
        .material-symbols-outlined {
            font-family: 'Material Symbols Outlined';
            font-weight: normal;
            font-style: normal;
            line-height: 1;
            letter-spacing: normal;
            text-transform: none;
            display: inline-block;
            white-space: nowrap;
            word-wrap: normal;
            direction: ltr;
            -webkit-font-smoothing: antialiased;
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        header.top {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 40;
        }
        .wrap { width: 100%; max-width: 1280px; margin: 0 auto; padding: 0 24px; }
        .nav { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 12px 0; flex-wrap: wrap; }
        .nav-main { display: flex; align-items: center; gap: 32px; flex-wrap: wrap; }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
            color: var(--text);
            text-decoration: none;
            font-size: 18px;
            letter-spacing: -0.01em;
        }
        .brand-ikon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: var(--primary-container);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .brand-ikon .material-symbols-outlined { font-size: 20px; }
        .nav-links { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
        .nav a.link {
            color: var(--muted);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            padding: 4px 8px;
            border-radius: 8px;
            transition: background-color 150ms ease, color 150ms ease;
        }
        .nav a.link:hover { background: var(--surface-alt); color: var(--text); }
        .nav a.link.aktif {
            color: var(--primary);
            font-weight: 600;
            border-bottom: 2px solid var(--primary);
            border-radius: 0;
            padding-bottom: 6px;
        }
        .auth-bar { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .user-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 500;
            color: var(--ok-text);
            background: var(--ok-bg);
            padding: 6px 12px;
            border-radius: 999px;
        }
        .user-pill .titik { width: 6px; height: 6px; border-radius: 999px; background: var(--primary); flex-shrink: 0; }
        main.wrap { flex: 1; width: 100%; padding-top: 32px; padding-bottom: 32px; }
        .head-row { display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 24px; }
        h1 { margin: 0; font-size: 32px; font-weight: 600; letter-spacing: -0.015em; line-height: 40px; }
        .subtitle { margin: 4px 0 0; color: var(--muted); font-size: 14px; }
        .flash {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 24px;
            font-size: 14px;
            font-weight: 500;
            border: 1px solid transparent;
        }
        .flash .isi { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .flash .material-symbols-outlined { font-size: 20px; flex-shrink: 0; }
        .flash.sukses { background: var(--flash-ok-bg); color: var(--flash-ok-text); border-color: var(--flash-ok-border); }
        .flash.sukses .material-symbols-outlined { color: var(--primary); }
        .flash.galat { background: var(--flash-galat-bg); color: var(--flash-galat-text); border-color: var(--flash-galat-border); }
        .tutup-flash {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 4px;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: inherit;
            cursor: pointer;
            flex-shrink: 0;
        }
        .tutup-flash:hover { background: rgba(28, 25, 23, 0.08); }
        .tutup-flash .material-symbols-outlined { font-size: 18px; }
        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 24px; }
        .stat { background: var(--surface); border: 1px solid var(--border); border-radius: 10px; padding: 20px; }
        .stat .atas { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .stat .label { font-size: 12px; font-weight: 500; color: var(--muted); }
        .stat .material-symbols-outlined { font-size: 20px; }
        .ikon-primary { color: var(--primary); }
        .ikon-secondary { color: var(--accent); }
        .ikon-muted { color: var(--muted); }
        .ikon-amber { color: #a05600; }
        [data-tema="gelap"] .ikon-amber { color: #ffb77d; }
        .stat .value {
            font-size: 24px;
            font-weight: 600;
            line-height: 32px;
            letter-spacing: -0.01em;
            margin-top: 8px;
            font-variant-numeric: tabular-nums;
        }
        .stat .value.berwarna { color: var(--primary); }
        .stat .keterangan { font-size: 13px; color: var(--muted); margin-top: 4px; }
        form.filter {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 20px;
            display: grid;
            grid-template-columns: repeat(12, 1fr);
            gap: 12px;
            align-items: end;
            margin-bottom: 24px;
        }
        form.filter .kol-search { grid-column: span 3; }
        form.filter .kol-2 { grid-column: span 2; }
        form.filter .kol-1 { grid-column: span 1; }
        form.filter label { display: block; font-size: 12px; font-weight: 500; color: var(--muted); margin-bottom: 6px; }
        form.filter input,
        form.filter select {
            width: 100%;
            height: 40px;
            padding: 0 12px;
            border: 1px solid var(--input-border);
            border-radius: 10px;
            font: inherit;
            font-size: 14px;
            background: var(--input-bg);
            color: var(--text);
            outline: none;
            transition: border-color 150ms ease, box-shadow 150ms ease;
        }
        form.filter input:focus,
        form.filter select:focus {
            border-color: var(--primary-container);
            box-shadow: 0 0 0 3px var(--focus-ring);
        }
        form.filter input[type="number"] { font-variant-numeric: tabular-nums; }
        .filter-aksi { grid-column: 1 / -1; display: flex; align-items: center; justify-content: flex-end; gap: 8px; padding-top: 4px; }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 10px 16px;
            border-radius: 10px;
            border: 0;
            background: var(--primary-container);
            color: #ffffff;
            font: inherit;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: background-color 150ms ease, transform 150ms ease;
        }
        .btn:hover { background: var(--primary-hover); }
        .btn:active { transform: scale(0.95); }
        .btn .material-symbols-outlined { font-size: 16px; }
        .btn.ghost { background: transparent; color: var(--muted); font-weight: 500; }
        .btn.ghost:hover { background: var(--surface-alt); color: var(--text); }
        .btn.ghost:active { transform: none; }
        .btn.kerangka { background: var(--surface); color: var(--text); border: 1px solid var(--border); font-size: 12px; font-weight: 500; padding: 6px 12px; }
        .btn.kerangka:hover { background: var(--surface-alt); }
        .btn.kerangka:active { transform: scale(0.95); }
        .btn.sm { padding: 8px 14px; font-size: 14px; }
        .btn.sm.kerangka { padding: 6px 12px; font-size: 12px; }
        .btn:focus-visible,
        a.link:focus-visible,
        .brand:focus-visible {
            outline: 2px solid var(--primary-container);
            outline-offset: 2px;
        }
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 10px; overflow: hidden; margin-bottom: 24px; }
        .card.simulasi { max-width: 672px; padding: 24px; }
        .card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 16px 24px;
            border-bottom: 1px solid var(--border);
            flex-wrap: wrap;
        }
        .card-head .info { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .card-head .material-symbols-outlined { font-size: 20px; color: var(--primary); flex-shrink: 0; }
        .simulasi-atas { display: flex; align-items: center; gap: 10px; }
        .simulasi-atas .material-symbols-outlined { flex-shrink: 0; }
        .card h2 { font-size: 18px; font-weight: 600; line-height: 26px; margin: 0; }
        .card h3 { font-size: 16px; font-weight: 600; line-height: 24px; margin: 0; }
        .card-head .ringkas { font-size: 12px; font-weight: 500; color: var(--muted); }
        .scroll { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        table.penuh { min-width: 1060px; }
        th, td { padding: 14px 16px; text-align: left; white-space: nowrap; }
        thead th {
            background: var(--surface-alt);
            border-bottom: 1px solid var(--border);
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--muted);
        }
        tbody td { border-bottom: 1px solid var(--border); color: var(--text); }
        tbody tr:last-child td { border-bottom: 0; }
        tbody tr { transition: background-color 150ms ease; }
        tbody tr:hover { background: var(--surface-hover); }
        tbody tr.terpilih { background: var(--selected-bg); }
        tbody tr.terpilih td { color: var(--primary); font-weight: 600; }
        td.num, th.num { text-align: right; }
        td.tabel-numerik { font-variant-numeric: tabular-nums; }
        td.kode { font-weight: 600; color: var(--primary); font-variant-numeric: tabular-nums; }
        td.nama { font-weight: 500; }
        td.redup { color: var(--muted); }
        td.biaya { font-weight: 600; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 600; line-height: 16px; }
        .badge.tersedia { background: var(--ok-bg); color: var(--ok-text); }
        .badge.dipakai { background: var(--warn-bg); color: var(--warn-text); }
        .badge.perawatan { background: var(--danger-bg); color: var(--danger-text); }
        .daftar-chip { display: flex; flex-wrap: wrap; gap: 4px; }
        .chip {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            line-height: 16px;
            background: var(--surface-chip);
            color: var(--muted);
            white-space: nowrap;
        }
        td.sel-chip { white-space: normal; min-width: 168px; }
        .empty { padding: 40px 24px; text-align: center; color: var(--muted); font-size: 14px; }
        .empty .material-symbols-outlined { display: block; font-size: 28px; margin-bottom: 8px; }
        .note {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            padding: 13px 24px;
            background: var(--surface-alt);
            border-top: 1px solid var(--border);
            font-size: 13px;
            color: var(--muted);
        }
        .note code {
            padding: 1px 6px;
            border-radius: 6px;
            background: var(--surface-chip);
            color: var(--text);
            font-size: 11px;
            font-family: inherit;
            font-weight: 600;
        }
        .simulasi-tabel { border: 1px solid var(--border); border-radius: 10px; overflow: hidden; margin-top: 16px; }
        .simulasi-tabel th, .simulasi-tabel td { padding: 10px 16px; }
        footer.bawah { background: var(--surface-alt); border-top: 1px solid var(--border); }
        .footer-dalam {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            padding-top: 24px;
            padding-bottom: 24px;
            font-size: 13px;
            color: var(--muted);
        }
        .footer-dalam p { margin: 0 0 4px; }
        .footer-dalam p:last-child { margin-bottom: 0; }
        .footer-nav { display: flex; align-items: center; gap: 24px; flex-wrap: wrap; }
        .footer-nav a { color: var(--muted); text-decoration: none; font-size: 12px; font-weight: 500; transition: color 150ms ease; }
        .footer-nav a:hover { color: var(--text); }
        .footer-nav a.aktif { color: var(--primary); font-weight: 600; }
        @media (max-width: 1023px) {
            .stats { grid-template-columns: repeat(2, 1fr); }
            form.filter { grid-template-columns: repeat(2, 1fr); }
            form.filter .kol-search,
            form.filter .kol-2,
            form.filter .kol-1 { grid-column: span 1; }
        }
        @media (max-width: 767px) {
            .nav-main { gap: 16px; }
        }
        @media (max-width: 639px) {
            .wrap { padding: 0 16px; }
            .stats { grid-template-columns: 1fr; }
            form.filter { grid-template-columns: 1fr; padding: 16px; }
            h1 { font-size: 28px; line-height: 36px; }
            .card.simulasi { padding: 20px; }
            .card-head, .note { padding-left: 16px; padding-right: 16px; }
        }
        @media (prefers-reduced-motion: reduce) {
            * { transition-duration: 0.01ms !important; }
            .btn:active, .btn.kerangka:active { transform: none; }
        }
    </style>
</head>
<body>
<header class="top">
    <div class="wrap nav">
        <div class="nav-main">
            <a class="brand" href="{{ route('home') }}">
                <span class="brand-ikon"><span class="material-symbols-outlined" aria-hidden="true">apartment</span></span>
                <span>{{ config('app.name', 'CampusSpace') }}</span>
            </a>
            <nav class="nav-links" aria-label="Navigasi utama">
                <a class="link" href="{{ route('home') }}">Beranda</a>
                <a class="link" href="{{ route('facilities.index') }}">Katalog Ruangan</a>
                <a class="link" href="{{ route('canteens.index') }}">Kantin</a>
                <a class="link aktif" href="{{ route('pertemuan10.katalog') }}" aria-current="page">Ringkasan P10</a>
            </nav>
        </div>
        <div class="auth-bar">
            <form method="post" action="{{ route('pertemuan10.preferensi') }}" style="margin:0;">
                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                <input type="hidden" name="csrf_token_p10" value="{!! amankanTeks($csrfTokenP10) !!}">
                <input type="hidden" name="tema" value="{{ $tema === 'gelap' ? 'terang' : 'gelap' }}">
                <button class="btn kerangka" type="submit">
                    <span class="material-symbols-outlined" aria-hidden="true">{{ $tema === 'gelap' ? 'light_mode' : 'dark_mode' }}</span>
                    <span>Tema: {{ $tema === 'gelap' ? 'Gelap' : 'Terang' }} (Ubah)</span>
                </button>
            </form>

            @if ($pengguna !== null)
                <span class="user-pill"><span class="titik" aria-hidden="true"></span><span>Masuk: <strong>{!! amankanTeks($pengguna['name']) !!}</strong></span></span>
                <a class="btn sm" href="{{ route('pertemuan10.tambah') }}">+ Tambah Fasilitas</a>
                <form method="post" action="{{ route('pertemuan10.logout') }}" style="margin:0;">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <input type="hidden" name="csrf_token_p10" value="{!! amankanTeks($csrfTokenP10) !!}">
                    <button class="btn ghost sm" type="submit">Logout</button>
                </form>
            @else
                <a class="btn sm" href="{{ route('pertemuan10.login') }}">Login</a>
            @endif
        </div>
    </div>
</header>

<main class="wrap">
    <div class="head-row">
        <div>
            <h1>Ringkasan Fasilitas Kampus</h1>
            <p class="subtitle">Kelola ketersediaan ruangan, kapasitas, dan simulasi tarif sewa fasilitas kampus.</p>
        </div>
        <div>
            <a class="btn" href="{{ route('pertemuan10.tambah') }}">+ Tambah Fasilitas Baru</a>
        </div>
    </div>

    @if ($flash !== null && $flash['pesan'] !== '')
        <div class="flash {{ $flash['tipe'] === 'sukses' ? 'sukses' : 'galat' }}" role="status">
            <div class="isi">
                <span class="material-symbols-outlined" aria-hidden="true">{{ $flash['tipe'] === 'sukses' ? 'check_circle' : 'error' }}</span>
                <span>{!! amankanTeks($flash['pesan']) !!}</span>
            </div>
            <button class="tutup-flash" type="button" data-tutup-flash aria-label="Tutup notifikasi">
                <span class="material-symbols-outlined" aria-hidden="true">close</span>
            </button>
        </div>
    @endif

    <section class="stats" aria-label="Statistik fasilitas">
        <div class="stat">
            <div class="atas">
                <span class="label">Fasilitas ditampilkan</span>
                <span class="material-symbols-outlined ikon-primary" aria-hidden="true">domain</span>
            </div>
            <div class="value">{{ $statistik['jumlah'] }} dari {{ $totalData }}</div>
            <div class="keterangan">Seluruh unit aktif terdaftar</div>
        </div>
        <div class="stat">
            <div class="atas">
                <span class="label">Tersedia</span>
                <span class="material-symbols-outlined ikon-secondary" aria-hidden="true">event_available</span>
            </div>
            <div class="value berwarna">{{ $statistik['jumlah_tersedia'] }}</div>
            <div class="keterangan">Siap dipesan hari ini</div>
        </div>
        <div class="stat">
            <div class="atas">
                <span class="label">Total kapasitas</span>
                <span class="material-symbols-outlined ikon-muted" aria-hidden="true">groups</span>
            </div>
            <div class="value">{{ number_format($statistik['total_kapasitas'], 0, ',', '.') }} orang</div>
            <div class="keterangan">Akumulasi daya tampung</div>
        </div>
        <div class="stat">
            <div class="atas">
                <span class="label">Rata-rata tarif/jam</span>
                <span class="material-symbols-outlined ikon-amber" aria-hidden="true">payments</span>
            </div>
            <div class="value">{!! amankanTeks(formatRupiah($statistik['rata_rata_tarif'])) !!}</div>
            <div class="keterangan">Estimasi sewa per jam</div>
        </div>
    </section>

    <form class="filter" method="get" action="{{ route('pertemuan10.katalog') }}">
        <div class="kol-search">
            <label for="q">Cari nama / kode</label>
            <input type="text" id="q" name="q" maxlength="60" value="{!! $parameter['q'] !!}" placeholder="mis. lab, aula, A-201">
        </div>
        <div class="kol-2">
            <label for="tipe">Tipe fasilitas</label>
            <select id="tipe" name="tipe">
                <option value="">Semua tipe</option>
                @foreach ($daftarTipe as $namaTipe)
                    <option value="{!! amankanTeks($namaTipe) !!}" @selected($parameter['tipe'] === amankanTeks($namaTipe))>{!! amankanTeks($namaTipe) !!}</option>
                @endforeach
            </select>
        </div>
        <div class="kol-2">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Semua status</option>
                @foreach (['tersedia', 'dipakai', 'perawatan'] as $kodeStatus)
                    <option value="{{ $kodeStatus }}" @selected($parameter['status'] === $kodeStatus)>{!! amankanTeks(labelStatus($kodeStatus)) !!}</option>
                @endforeach
            </select>
        </div>
        <div class="kol-2">
            <label for="kapasitas_min">Kapasitas minimum</label>
            <select id="kapasitas_min" name="kapasitas_min">
                @for ($batas = 0; $batas <= 300; $batas += 50)
                    <option value="{{ $batas }}" @selected($parameter['kapasitas_min'] === $batas)>{{ $batas === 0 ? 'Berapa pun' : '≥ '.$batas.' orang' }}</option>
                @endfor
            </select>
        </div>
        <div class="kol-1">
            <label for="durasi">Durasi (jam)</label>
            <input type="number" id="durasi" name="durasi" min="1" max="8" value="{{ $parameter['durasi'] }}">
        </div>
        <div class="kol-2">
            <label for="urut">Urutkan</label>
            <select id="urut" name="urut">
                <option value="nama" @selected($parameter['urut'] === 'nama')>Nama (A–Z)</option>
                <option value="kapasitas" @selected($parameter['urut'] === 'kapasitas')>Kapasitas terbesar</option>
                <option value="tarif" @selected($parameter['urut'] === 'tarif')>Tarif termurah</option>
            </select>
        </div>
        <div class="filter-aksi">
            <a class="btn ghost" href="{{ route('pertemuan10.katalog') }}">Reset</a>
            <button class="btn" type="submit">Terapkan</button>
        </div>
    </form>

    <section class="card">
        <div class="card-head">
            <h2>Daftar fasilitas @if ($parameter['q'] !== '')— hasil pencarian “{!! $parameter['q'] !!}”@endif</h2>
            <span class="ringkas">Menampilkan {{ count($fasilitas) }} fasilitas terpilih</span>
        </div>
        @if (count($fasilitas) === 0)
            <div class="empty">
                <span class="material-symbols-outlined" aria-hidden="true">search_off</span>
                Tidak ada fasilitas yang cocok dengan filter. Coba ubah kata kunci atau kapasitas minimum.
            </div>
        @else
            <div class="scroll">
                <table class="penuh">
                    <thead>
                    <tr>
                        <th>No</th><th>Kode</th><th>Nama</th><th>Tipe</th><th>Gedung</th>
                        <th class="num">Kapasitas</th><th>Ukuran</th>
                        <th class="num">Tarif/jam</th><th class="num">Biaya {{ $parameter['durasi'] }} jam</th>
                        <th>Perlengkapan</th><th>Approval</th><th>Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($fasilitas as $indeks => $item)
                        <tr>
                            <td class="tabel-numerik redup">{{ $indeks + 1 }}</td>
                            <td class="kode">{!! amankanTeks((string) $item['kode']) !!}</td>
                            <td class="nama">{!! amankanTeks((string) $item['nama']) !!}</td>
                            <td class="redup">{!! amankanTeks((string) $item['tipe']) !!}</td>
                            <td class="redup">{!! amankanTeks((string) $item['gedung']) !!}</td>
                            <td class="num tabel-numerik">{{ $item['kapasitas'] }}</td>
                            <td class="redup">{!! amankanTeks(tentukanKategoriKapasitas((int) $item['kapasitas'])) !!}</td>
                            <td class="num tabel-numerik">{!! amankanTeks(formatRupiah((int) $item['tarif_per_jam'])) !!}</td>
                            <td class="num tabel-numerik biaya">{!! amankanTeks(formatRupiah(hitungBiayaSewa((int) $item['tarif_per_jam'], $parameter['durasi']))) !!}</td>
                            <td class="sel-chip">
                                <div class="daftar-chip">
                                    @foreach (($item['perlengkapan'] ?? []) as $alat)
                                        <span class="chip">{!! amankanTeks((string) $alat) !!}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="redup">{{ ! empty($item['perlu_approval']) ? 'Perlu' : 'Otomatis' }}</td>
                            <td><span class="badge {{ amankanTeks((string) $item['status']) }}">{!! amankanTeks(labelStatus((string) $item['status'])) !!}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        <div class="note">
            <span>Data disimpan sementara di <code>$_SESSION</code>; pada pertemuan berikutnya diganti dengan tabel basis data.</span>
            @if ($pengguna !== null)
                <form method="post" action="{{ route('pertemuan10.reset') }}" style="margin:0;">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <input type="hidden" name="csrf_token_p10" value="{!! amankanTeks($csrfTokenP10) !!}">
                    <button class="btn ghost sm" type="submit"><span class="material-symbols-outlined" aria-hidden="true">restart_alt</span><span>Reset Data Session</span></button>
                </form>
            @endif
        </div>
    </section>

    @if (count($simulasiBiaya) > 0)
        <section class="card simulasi">
            <div class="simulasi-atas">
                <span class="material-symbols-outlined ikon-primary" aria-hidden="true">calculate</span>
                <h3>Simulasi biaya fasilitas termurah: {!! amankanTeks($namaTermurah) !!} ({!! amankanTeks(formatRupiah($statistik['tarif_termurah'])) !!}/jam)</h3>
            </div>
            <div class="scroll simulasi-tabel">
                <table>
                    <thead><tr><th>Durasi (jam)</th><th class="num">Total biaya</th></tr></thead>
                    <tbody>
                    @foreach ($simulasiBiaya as $baris)
                        <tr @if ($baris['jam'] === $parameter['durasi']) class="terpilih" @endif>
                            <td class="tabel-numerik">{{ $baris['jam'] }} jam</td>
                            <td class="num tabel-numerik">{!! amankanTeks(formatRupiah($baris['biaya'])) !!}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</main>

<footer class="bawah">
    <div class="wrap footer-dalam">
        <div>
            <p>© 2025 CampusSpace. Sistem Manajemen Fasilitas Kampus.</p>
            <p>Dibuat untuk tugas Pemrograman Web — Pertemuan 10: Form, Session, dan Cookie PHP.</p>
        </div>
        <nav class="footer-nav" aria-label="Navigasi kaki halaman">
            <a href="{{ route('home') }}">Beranda</a>
            <a href="{{ route('facilities.index') }}">Katalog Ruangan</a>
            <a href="{{ route('canteens.index') }}">Kantin</a>
            <a class="aktif" href="{{ route('pertemuan10.katalog') }}" aria-current="page">Ringkasan P10</a>
        </nav>
    </div>
</footer>

<script>
    document.querySelectorAll('[data-tutup-flash]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var flash = tombol.closest('.flash');
            if (flash) {
                flash.remove();
            }
        });
    });
</script>
</body>
</html>
