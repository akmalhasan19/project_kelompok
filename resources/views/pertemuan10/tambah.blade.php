<!DOCTYPE html>
<html lang="id" data-tema="{{ $tema }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tambah Fasilitas — {{ config('app.name', 'CampusSpace') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=2">
    <script>
        (function () {
            try {
                var temaServer = document.documentElement.dataset.tema;
                if (temaServer === 'terang' || temaServer === 'gelap') {
                    window.localStorage.setItem('p10_tema', temaServer);
                } else {
                    var temaLokal = window.localStorage.getItem('p10_tema');
                    if (temaLokal === 'terang' || temaLokal === 'gelap') {
                        document.documentElement.dataset.tema = temaLokal;
                    }
                }
            } catch (e) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&icon_names=apartment,arrow_back,calculate,check_circle,close,dark_mode,domain,error,event_available,expand_less,expand_more,groups,info,light_mode,payments,restart_alt,search_off,shield,visibility,visibility_off&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/pertemuan10.css') }}?v={{ filemtime(public_path('css/pertemuan10.css')) }}">
    <script type="speculationrules">
    {
        "prefetch": [
            { "source": "document", "where": { "href_matches": "/pertemuan10" }, "eagerness": "moderate" },
            { "source": "document", "where": { "href_matches": "/pertemuan10/tambah" }, "eagerness": "moderate" },
            { "source": "document", "where": { "href_matches": "/pertemuan10/login" }, "eagerness": "moderate" },
            { "source": "document", "where": { "href_matches": "/" }, "eagerness": "moderate" },
            { "source": "document", "where": { "href_matches": "/facilities" }, "eagerness": "moderate" },
            { "source": "document", "where": { "href_matches": "/canteens" }, "eagerness": "moderate" }
        ]
    }
    </script>
    <style>
        /* Sisa CSS spesifik halaman ini; aturan bersama dimuat dari css/pertemuan10.css. */
        :root {
            --accent: #39684a;
            --surface-hover: #faf8f5;
            --ok-bg: #bbefc9;
            --ok-text: #215034;
            --danger: #ba1a1a;
            --danger-border: #ffb4ab;
            --danger-ring: rgba(186, 26, 26, 0.15);
            --selected-item-bg: rgba(4, 120, 87, 0.10);
            --checked-tint: rgba(4, 120, 87, 0.06);
            --checked-border: rgba(4, 120, 87, 0.45);
        }
        [data-tema="gelap"] {
            --accent: #a0d2ae;
            --surface-hover: #3a3b38;
            --ok-bg: #215034;
            --ok-text: #bbefc9;
            --danger: #ffb4ab;
            --danger-border: #ba1a1a;
            --danger-ring: rgba(255, 180, 171, 0.22);
            --selected-item-bg: rgba(123, 216, 177, 0.18);
            --checked-tint: rgba(123, 216, 177, 0.12);
            --checked-border: rgba(123, 216, 177, 0.45);
        }
        body {
            flex-direction: column;
        }
        .wrap {
            max-width: 1360px;
            margin: 0 auto;
            padding: 0 56px;
        }
        .brand-ikon {
            width: 32px;
            height: 32px;
        }
        .user-pill {
            padding: 5px 12px;
            background: var(--surface-alt);
            border: 1px solid var(--border);
            color: var(--muted);
        }
        .user-pill strong {
            color: var(--text);
            font-weight: 600;
        }
        .ikon-btn .material-symbols-outlined {
            font-size: 20px;
        }
        .card {
            padding: 24px;
        }
        .card-head {
            flex-direction: column;
            gap: 16px;
            padding-bottom: 24px;
        }
        h1 {
            margin: 0;
            font-size: 24px;
            line-height: 32px;
            letter-spacing: -0.01em;
        }
        .sub {
            margin: 6px 0 0;
            line-height: 20px;
        }
        .sub strong {
            color: var(--text);
            font-weight: 600;
        }
        .sub code {
            padding: 1px 6px;
            border-radius: 6px;
            background: var(--surface-chip);
            color: var(--text);
            font-family: inherit;
            font-size: 12px;
            font-weight: 600;
        }
        .flash {
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-top: 24px;
            border: 1px solid transparent;
        }
        .flash .material-symbols-outlined {
            font-size: 20px;
            flex-shrink: 0;
        }
        .flash.galat {
            background: var(--danger-bg);
            color: var(--danger-text);
            border-color: var(--danger-border);
        }
        .tutup-flash .material-symbols-outlined {
            font-size: 18px;
        }
        .field {
            min-width: 0;
        }
        input[type="text"] {
            width: 100%;
            height: 40px;
            padding: 0 12px;
            border: 1px solid var(--input-border);
            border-radius: 10px;
            font: inherit;
            font-size: 14px;
            line-height: 20px;
            background: var(--input-bg);
            color: var(--text);
            outline: none;
            transition: border-color 150ms ease, box-shadow 150ms ease, background-color 150ms ease;
        }
        input[type="number"] {
            width: 100%;
            height: 40px;
            padding: 0 12px;
            border: 1px solid var(--input-border);
            border-radius: 10px;
            font: inherit;
            font-size: 14px;
            line-height: 20px;
            background: var(--input-bg);
            color: var(--text);
            outline: none;
            transition: border-color 150ms ease, box-shadow 150ms ease, background-color 150ms ease;
            font-variant-numeric: tabular-nums;
            -moz-appearance: textfield;
            appearance: textfield;
        }
        select {
            width: 100%;
            height: 40px;
            padding: 0 12px;
            border: 1px solid var(--input-border);
            border-radius: 10px;
            font: inherit;
            font-size: 14px;
            line-height: 20px;
            background: var(--input-bg);
            color: var(--text);
            outline: none;
            transition: border-color 150ms ease, box-shadow 150ms ease, background-color 150ms ease;
        }
        input[type="text"]::placeholder {
            color: var(--muted);
            opacity: 0.75;
        }
        input[type="number"]::placeholder {
            color: var(--muted);
            opacity: 0.75;
        }
        input[type="text"]:focus {
            border-color: var(--primary-container);
            box-shadow: 0 0 0 3px var(--focus-ring);
        }
        input[type="number"]:focus {
            border-color: var(--primary-container);
            box-shadow: 0 0 0 3px var(--focus-ring);
        }
        select:focus {
            border-color: var(--primary-container);
            box-shadow: 0 0 0 3px var(--focus-ring);
        }
        input[type="number"]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        input.is-invalid:focus {
            border-color: var(--danger);
            box-shadow: 0 0 0 3px var(--danger-ring);
        }
        .err {
            align-items: center;
            gap: 4px;
            margin-top: 6px;
        }
        .err .material-symbols-outlined {
            font-size: 16px;
            flex-shrink: 0;
        }
        .autocomplete input[type="text"] {
            padding-right: 36px;
        }
        .saran li .kode {
            font-weight: 600;
            color: var(--primary);
            flex-shrink: 0;
        }
        .pilihan-baris label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: var(--text);
            cursor: pointer;
        }
        input[type="radio"] {
            appearance: none;
            -webkit-appearance: none;
            width: 16px;
            height: 16px;
            margin: 0;
            flex-shrink: 0;
            border: 1px solid var(--input-border);
            background: var(--input-bg);
            display: inline-grid;
            place-content: center;
            cursor: pointer;
            transition: background-color 120ms ease, border-color 120ms ease;
            border-radius: 999px;
        }
        input[type="checkbox"] {
            appearance: none;
            -webkit-appearance: none;
            width: 16px;
            height: 16px;
            margin: 0;
            flex-shrink: 0;
            border: 1px solid var(--input-border);
            background: var(--input-bg);
            display: inline-grid;
            place-content: center;
            cursor: pointer;
            transition: background-color 120ms ease, border-color 120ms ease;
            border-radius: 4px;
        }
        input[type="radio"]:checked {
            background: var(--primary-container);
            border-color: var(--primary-container);
        }
        input[type="checkbox"]:checked {
            background: var(--primary-container);
            border-color: var(--primary-container);
        }
        input[type="radio"]:hover {
            border-color: var(--primary-container);
        }
        input[type="checkbox"]:hover {
            border-color: var(--primary-container);
        }
        .actions {
            flex-wrap: wrap;
            align-items: center;
            margin-top: 32px;
            padding-top: 24px;
            border-top: 1px solid var(--border);
        }
        .btn {
            padding: 10px 20px;
            line-height: 20px;
        }
        .btn:active {
            transform: scale(0.95);
        }
        .btn .material-symbols-outlined {
            font-size: 18px;
        }
        .btn.ghost {
            padding: 10px 16px;
        }
        .btn.sm {
            padding: 8px 14px;
        }
        .btn.kerangka {
            font-size: 14px;
        }
        .brand:focus-visible {
            outline-offset: 2px;
        }
        .footer-dalam p {
            margin: 0;
        }
        .footer-nav a {
            color: var(--muted);
            text-decoration: none;
            font-size: 12px;
            font-weight: 500;
            transition: color 150ms ease;
        }
        .footer-nav a:hover {
            color: var(--text);
        }
        @media (min-width: 640px) {
            .card {
                padding: 32px;
            }
            .card-head {
                flex-direction: row;
                align-items: flex-start;
                justify-content: space-between;
            }
        }
        @media (max-width: 767px) {
            .user-pill {
                display: none;
            }
        }
        @media (max-width: 1023px) {
            .wrap {
                padding: 0 32px;
            }
        }
        @media (max-width: 639px) {
            .wrap {
                padding: 0 20px;
            }
            .card {
                padding: 20px;
            }
            .kembali {
                align-self: stretch;
                justify-content: center;
            }
            .btn {
                padding-left: 16px;
                padding-right: 16px;
                min-height: 44px;
            }
            .btn.ghost {
                padding-left: 16px;
                padding-right: 16px;
            }
            input[type="text"],
            input[type="number"],
            select {
                font-size: 16px;
                height: 44px;
            }
            .pilihan-baris label {
                min-height: 40px;
            }
            .actions {
                flex-direction: column;
                align-items: stretch;
            }
            .actions .btn {
                width: 100%;
                justify-content: center;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .btn:active {
                transform: none;
            }
        }
    </style>
</head>
<body>
<header class="top">
    <div class="wrap nav">
        <div class="nav-main">
            <a class="brand" href="{{ route('home') }}">
                <span class="brand-ikon"><img class="brand-ikon-img" src="{{ asset('favicon.png') }}?v=2" alt="" aria-hidden="true"></span>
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
            <span class="user-pill">Masuk: <strong>{!! amankanTeks((string) ($pengguna['name'] ?? 'Admin')) !!}</strong></span>

            <form method="post" action="{{ route('pertemuan10.preferensi') }}" style="margin:0;" data-theme-toggle-form>
                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                <input type="hidden" name="csrf_token_p10" value="{!! amankanTeks($csrfTokenP10) !!}">
                <input type="hidden" name="tema" value="{{ $tema === 'gelap' ? 'terang' : 'gelap' }}" data-theme-input>
                <input type="hidden" name="kembali" value="tambah">
                <button class="ikon-btn" type="submit" title="Ubah ke tema {{ $tema === 'gelap' ? 'terang' : 'gelap' }}" aria-label="Ubah ke tema {{ $tema === 'gelap' ? 'terang' : 'gelap' }}">
                    <span class="material-symbols-outlined" aria-hidden="true" data-theme-icon>{{ $tema === 'gelap' ? 'light_mode' : 'dark_mode' }}</span>
                </button>
            </form>

            <a class="btn sm" href="{{ route('pertemuan10.tambah') }}" aria-current="page">+ Tambah Fasilitas</a>

            <form method="post" action="{{ route('pertemuan10.logout') }}" style="margin:0;">
                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                <input type="hidden" name="csrf_token_p10" value="{!! amankanTeks($csrfTokenP10) !!}">
                <button class="btn ghost sm" type="submit">Logout</button>
            </form>
        </div>
    </div>
</header>

<main class="halaman">
    <section class="card">
        <div class="card-head">
            <div>
                <h1>Tambah Fasilitas Baru</h1>
                <p class="sub">
                    Masuk sebagai <strong>{!! amankanTeks((string) ($pengguna['name'] ?? 'Admin')) !!}</strong>. Data baru disimpan sementara ke <code>$_SESSION</code> dengan pola PRG.
                </p>
            </div>
            <a class="btn ghost kembali" href="{{ route('pertemuan10.katalog') }}">
                <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
                <span>Kembali ke Daftar</span>
            </a>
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

        <form class="tambah" method="post" action="{{ route('pertemuan10.tambah.simpan') }}" novalidate>
            <input type="hidden" name="_token" value="{{ csrf_token() }}">
            <input type="hidden" name="csrf_token_p10" value="{!! amankanTeks($csrfTokenP10) !!}">

            <div class="grid">
                {{-- 1. Kode Fasilitas (combobox autocomplete) --}}
                <div class="field">
                    <label class="lbl" for="kode">Kode Fasilitas</label>
                    <div class="autocomplete" data-autocomplete="kode">
                        <input
                            type="text" id="kode" name="kode"
                            value="{!! amankanTeks((string) ($lama['kode'] ?? '')) !!}"
                            placeholder="Contoh: A-201"
                            class="{{ isset($galat['kode']) ? 'is-invalid' : '' }}"
                            autocomplete="off" role="combobox" aria-autocomplete="list"
                            aria-expanded="false" aria-controls="saran-kode"
                            aria-describedby="petunjuk-kode{{ isset($galat['kode']) ? ' galat-kode' : '' }}"
                            aria-invalid="{{ isset($galat['kode']) ? 'true' : 'false' }}"
                        >
                        <span class="ikon-medan material-symbols-outlined" aria-hidden="true">expand_more</span>
                        <ul class="saran" id="saran-kode" role="listbox" aria-label="Saran kode fasilitas" hidden></ul>
                    </div>
                    <p class="hint" id="petunjuk-kode">Ketik huruf untuk mencari kode ruangan yang sudah ada.</p>
                    @if (isset($galat['kode']))
                        <p class="err" id="galat-kode">
                            <span class="material-symbols-outlined" aria-hidden="true">error</span>
                            <span>{!! amankanTeks($galat['kode']) !!}</span>
                        </p>
                    @endif
                </div>

                {{-- 2. Nama Fasilitas (combobox autocomplete) --}}
                <div class="field">
                    <label class="lbl" for="nama">Nama Fasilitas</label>
                    <div class="autocomplete" data-autocomplete="nama">
                        <input
                            type="text" id="nama" name="nama"
                            value="{!! amankanTeks((string) ($lama['nama'] ?? '')) !!}"
                            placeholder="Contoh: Ruang Kelas A-202"
                            class="{{ isset($galat['nama']) ? 'is-invalid' : '' }}"
                            autocomplete="off" role="combobox" aria-autocomplete="list"
                            aria-expanded="false" aria-controls="saran-nama"
                            aria-describedby="petunjuk-nama{{ isset($galat['nama']) ? ' galat-nama' : '' }}"
                            aria-invalid="{{ isset($galat['nama']) ? 'true' : 'false' }}"
                        >
                        <span class="ikon-medan material-symbols-outlined" aria-hidden="true">expand_more</span>
                        <ul class="saran" id="saran-nama" role="listbox" aria-label="Saran nama fasilitas" hidden></ul>
                    </div>
                    <p class="hint" id="petunjuk-nama">Ketik huruf untuk mencari nama fasilitas yang sudah ada.</p>
                    @if (isset($galat['nama']))
                        <p class="err" id="galat-nama">
                            <span class="material-symbols-outlined" aria-hidden="true">error</span>
                            <span>{!! amankanTeks($galat['nama']) !!}</span>
                        </p>
                    @endif
                </div>

                {{-- 3. Tipe Fasilitas --}}
                <div class="field">
                    <label class="lbl" for="tipe">Tipe Fasilitas</label>
                    <div class="autocomplete" data-pilihan="tipe">
                        <input
                            type="text" id="tipe" name="tipe"
                            value="{!! amankanTeks((string) ($lama['tipe'] ?? '')) !!}"
                            placeholder="Pilih tipe fasilitas"
                            class="{{ isset($galat['tipe']) ? 'is-invalid' : '' }}"
                            autocomplete="off" role="combobox" aria-autocomplete="list"
                            aria-expanded="false" aria-controls="saran-tipe"
                            aria-invalid="{{ isset($galat['tipe']) ? 'true' : 'false' }}"
                        >
                        <span class="ikon-medan material-symbols-outlined" aria-hidden="true">expand_more</span>
                        <ul class="saran" id="saran-tipe" role="listbox" aria-label="Pilihan tipe fasilitas" hidden></ul>
                    </div>
                    @if (isset($galat['tipe']))
                        <p class="err">
                            <span class="material-symbols-outlined" aria-hidden="true">error</span>
                            <span>{!! amankanTeks($galat['tipe']) !!}</span>
                        </p>
                    @endif
                </div>

                {{-- 4. Gedung --}}
                <div class="field">
                    <label class="lbl" for="gedung">Gedung</label>
                    <div class="autocomplete" data-pilihan="gedung">
                        <input
                            type="text" id="gedung" name="gedung"
                            value="{!! amankanTeks((string) ($lama['gedung'] ?? '')) !!}"
                            placeholder="Pilih gedung"
                            class="{{ isset($galat['gedung']) ? 'is-invalid' : '' }}"
                            autocomplete="off" role="combobox" aria-autocomplete="list"
                            aria-expanded="false" aria-controls="saran-gedung"
                            aria-invalid="{{ isset($galat['gedung']) ? 'true' : 'false' }}"
                        >
                        <span class="ikon-medan material-symbols-outlined" aria-hidden="true">expand_more</span>
                        <ul class="saran" id="saran-gedung" role="listbox" aria-label="Pilihan gedung" hidden></ul>
                    </div>
                    @if (isset($galat['gedung']))
                        <p class="err">
                            <span class="material-symbols-outlined" aria-hidden="true">error</span>
                            <span>{!! amankanTeks($galat['gedung']) !!}</span>
                        </p>
                    @endif
                </div>

                {{-- 5. Kapasitas --}}
                <div class="field">
                    <label class="lbl" for="kapasitas">Kapasitas (Orang)</label>
                    <input
                        type="number" id="kapasitas" name="kapasitas"
                        value="{!! amankanTeks((string) ($lama['kapasitas'] ?? '')) !!}"
                        placeholder="0" min="1" step="1" inputmode="numeric"
                        class="{{ isset($galat['kapasitas']) ? 'is-invalid' : '' }}"
                        aria-describedby="{{ isset($galat['kapasitas']) ? 'galat-kapasitas' : '' }}"
                        aria-invalid="{{ isset($galat['kapasitas']) ? 'true' : 'false' }}"
                    >
                    @if (isset($galat['kapasitas']))
                        <p class="err" id="galat-kapasitas">
                            <span class="material-symbols-outlined" aria-hidden="true">error</span>
                            <span>{!! amankanTeks($galat['kapasitas']) !!}</span>
                        </p>
                    @endif
                </div>

                {{-- 6. Tarif sewa per jam --}}
                <div class="field">
                    <label class="lbl" for="tarif_per_jam">Tarif Sewa per Jam (Rp)</label>
                    <input
                        type="number" id="tarif_per_jam" name="tarif_per_jam"
                        value="{!! amankanTeks((string) ($lama['tarif_per_jam'] ?? '')) !!}"
                        placeholder="0" min="0" step="10000" inputmode="numeric"
                        class="{{ isset($galat['tarif_per_jam']) ? 'is-invalid' : '' }}"
                        aria-describedby="{{ isset($galat['tarif_per_jam']) ? 'galat-tarif' : '' }}"
                        aria-invalid="{{ isset($galat['tarif_per_jam']) ? 'true' : 'false' }}"
                    >
                    @if (isset($galat['tarif_per_jam']))
                        <p class="err" id="galat-tarif">
                            <span class="material-symbols-outlined" aria-hidden="true">error</span>
                            <span>{!! amankanTeks($galat['tarif_per_jam']) !!}</span>
                        </p>
                    @endif
                </div>

                {{-- 7. Status ketersediaan --}}
                @php($statusLama = (string) ($lama['status'] ?? ''))
                @php($labelStatusLama = $statusLama !== '' ? (in_array($statusLama, $daftarStatus, true) ? labelStatus($statusLama) : $statusLama) : '')
                <div class="field">
                    <label class="lbl" for="status_label">Status Ketersediaan</label>
                    <div class="autocomplete" data-pilihan="status">
                        <input type="hidden" id="status" name="status" value="{!! amankanTeks($statusLama) !!}">
                        <input
                            type="text" id="status_label"
                            value="{!! amankanTeks($labelStatusLama) !!}"
                            placeholder="Pilih status ketersediaan"
                            class="{{ isset($galat['status']) ? 'is-invalid' : '' }}"
                            autocomplete="off" role="combobox" aria-autocomplete="list"
                            aria-expanded="false" aria-controls="saran-status"
                            aria-invalid="{{ isset($galat['status']) ? 'true' : 'false' }}"
                        >
                        <span class="ikon-medan material-symbols-outlined" aria-hidden="true">expand_more</span>
                        <ul class="saran" id="saran-status" role="listbox" aria-label="Pilihan status ketersediaan" hidden></ul>
                    </div>
                    @if (isset($galat['status']))
                        <p class="err">
                            <span class="material-symbols-outlined" aria-hidden="true">error</span>
                            <span>{!! amankanTeks($galat['status']) !!}</span>
                        </p>
                    @endif
                </div>

                {{-- 8. Kebijakan approval (radio) --}}
                <div class="field">
                    <span class="lbl">Kebijakan Approval</span>
                    <div class="pilihan-baris">
                        <label><input type="radio" name="perlu_approval" value="1" @checked(($lama['perlu_approval'] ?? '1') === '1')> Perlu Approval</label>
                        <label><input type="radio" name="perlu_approval" value="0" @checked(($lama['perlu_approval'] ?? '') === '0')> Otomatis</label>
                    </div>
                    @if (isset($galat['perlu_approval']))
                        <p class="err">
                            <span class="material-symbols-outlined" aria-hidden="true">error</span>
                            <span>{!! amankanTeks($galat['perlu_approval']) !!}</span>
                        </p>
                    @endif
                </div>

                {{-- 9. Perlengkapan (checkbox array, selebar kartu) --}}
                <div class="field span-2">
                    <span class="lbl">Perlengkapan Tersedia</span>
                    <div class="pilihan-alat">
                        @php($terpilih = is_array($lama['perlengkapan'] ?? null) ? $lama['perlengkapan'] : [])
                        @foreach ($daftarPerlengkapan as $alat)
                            <label class="alat">
                                <input type="checkbox" name="perlengkapan[]" value="{!! amankanTeks($alat) !!}" @checked(in_array($alat, $terpilih, true))>
                                <span>{!! amankanTeks($alat) !!}</span>
                            </label>
                        @endforeach
                    </div>
                    @if (isset($galat['perlengkapan']))
                        <p class="err">
                            <span class="material-symbols-outlined" aria-hidden="true">error</span>
                            <span>{!! amankanTeks($galat['perlengkapan']) !!}</span>
                        </p>
                    @endif
                </div>
            </div>

            <div class="actions">
                <button class="btn" type="submit">Simpan ke Session</button>
                <a class="btn ghost" href="{{ route('pertemuan10.katalog') }}">Batal</a>
            </div>
        </form>
    </section>
</main>

<footer class="bawah">
    <div class="wrap footer-dalam">
        <p>© 2025 CampusSpace. Sistem Manajemen Fasilitas Kampus.</p>
        <nav class="footer-nav" aria-label="Navigasi kaki halaman">
            <a href="{{ route('home') }}">Beranda</a>
            <a href="{{ route('facilities.index') }}">Katalog Ruangan</a>
            <a href="{{ route('canteens.index') }}">Kantin</a>
            <a href="{{ route('pertemuan10.katalog') }}">Ringkasan P10</a>
        </nav>
    </div>
</footer>

<?php
$dataPilihanDropdown = [
    'tipe' => array_map(static fn (string $v): array => ['nilai' => $v, 'label' => $v], $daftarTipe),
    'gedung' => array_map(static fn (string $v): array => ['nilai' => $v, 'label' => $v], $daftarGedung),
    'status' => array_map(static fn (string $v): array => ['nilai' => $v, 'label' => labelStatus($v)], $daftarStatus),
];
?>
<script id="data-ruangan" type="application/json">@json($daftarRuangan ?? [])</script>
<script id="data-pilihan" type="application/json">@json($dataPilihanDropdown)</script>
<script>
    (function () {
        var sumberData = document.getElementById('data-ruangan');
        var semuaRuangan = sumberData ? JSON.parse(sumberData.textContent) : [];
        var inputKode = document.getElementById('kode');
        var inputNama = document.getElementById('nama');

        function setIkon(kotak, terbuka) {
            var ikon = kotak.querySelector('.ikon-medan');
            if (ikon) {
                ikon.textContent = terbuka ? 'expand_less' : 'expand_more';
            }
        }

        document.querySelectorAll('[data-autocomplete]').forEach(function (kotak) {
            var input = kotak.querySelector('input');
            var daftar = kotak.querySelector('.saran');
            var kolom = kotak.getAttribute('data-autocomplete');
            var indeksAktif = -1;
            var saranAktif = [];

            function tutup() {
                daftar.hidden = true;
                daftar.innerHTML = '';
                input.setAttribute('aria-expanded', 'false');
                input.removeAttribute('aria-activedescendant');
                indeksAktif = -1;
                saranAktif = [];
                setIkon(kotak, false);
            }

            function tandaiAktif() {
                Array.prototype.forEach.call(daftar.children, function (butir, posisi) {
                    if (butir.classList.contains('kosong')) {
                        return;
                    }
                    butir.setAttribute('aria-selected', posisi === indeksAktif ? 'true' : 'false');
                });
                if (indeksAktif >= 0 && daftar.children[indeksAktif]) {
                    var butirAktif = daftar.children[indeksAktif];
                    input.setAttribute('aria-activedescendant', butirAktif.id);
                    butirAktif.scrollIntoView({ block: 'nearest' });
                } else {
                    input.removeAttribute('aria-activedescendant');
                }
            }

            function pilih(ruangan) {
                inputKode.value = ruangan.kode;
                inputNama.value = ruangan.nama;
                tutup();
                input.focus();
            }

            function tampilkan() {
                var kata = input.value.trim().toLowerCase();

                if (kata === '') {
                    tutup();
                    return;
                }

                saranAktif = semuaRuangan.filter(function (ruangan) {
                    return String(ruangan[kolom] || '').toLowerCase().indexOf(kata) !== -1;
                }).slice(0, 8);

                daftar.innerHTML = '';
                indeksAktif = -1;

                if (saranAktif.length === 0) {
                    var kosong = document.createElement('li');
                    kosong.className = 'kosong';
                    kosong.textContent = 'Tidak ada ruangan yang cocok.';
                    daftar.appendChild(kosong);
                } else {
                    saranAktif.forEach(function (ruangan, posisi) {
                        var butir = document.createElement('li');
                        butir.id = 'saran-' + kolom + '-' + posisi;
                        butir.setAttribute('role', 'option');
                        butir.setAttribute('aria-selected', 'false');

                        var kode = document.createElement('span');
                        kode.className = 'kode';
                        kode.textContent = ruangan.kode;

                        var pemisah = document.createElement('span');
                        pemisah.className = 'pemisah';
                        pemisah.textContent = '·';

                        var nama = document.createElement('span');
                        nama.className = 'nama-ruang';
                        nama.textContent = ruangan.nama;

                        butir.appendChild(kode);
                        butir.appendChild(pemisah);
                        butir.appendChild(nama);
                        butir.addEventListener('mousedown', function (peristiwa) {
                            peristiwa.preventDefault();
                            pilih(ruangan);
                        });
                        daftar.appendChild(butir);
                    });
                }

                daftar.hidden = false;
                input.setAttribute('aria-expanded', 'true');
                setIkon(kotak, true);
            }

            input.addEventListener('input', tampilkan);
            input.addEventListener('focus', tampilkan);
            input.addEventListener('keydown', function (peristiwa) {
                if (daftar.hidden || saranAktif.length === 0) {
                    if (peristiwa.key === 'Escape') {
                        tutup();
                    }
                    return;
                }

                if (peristiwa.key === 'ArrowDown') {
                    peristiwa.preventDefault();
                    indeksAktif = (indeksAktif + 1) % saranAktif.length;
                    tandaiAktif();
                } else if (peristiwa.key === 'ArrowUp') {
                    peristiwa.preventDefault();
                    indeksAktif = indeksAktif <= 0 ? saranAktif.length - 1 : indeksAktif - 1;
                    tandaiAktif();
                } else if (peristiwa.key === 'Enter' && indeksAktif >= 0) {
                    peristiwa.preventDefault();
                    pilih(saranAktif[indeksAktif]);
                } else if (peristiwa.key === 'Escape') {
                    tutup();
                }
            });
            input.addEventListener('blur', function () {
                window.setTimeout(tutup, 120);
            });
        });

        var sumberPilihan = document.getElementById('data-pilihan');
        var semuaPilihan = sumberPilihan ? JSON.parse(sumberPilihan.textContent) : {};

        document.querySelectorAll('[data-pilihan]').forEach(function (kotak) {
            var input = kotak.querySelector('input[type="text"]');
            var hiddenInput = kotak.querySelector('input[type="hidden"]');
            var daftar = kotak.querySelector('.saran');
            var kolom = kotak.getAttribute('data-pilihan');
            var daftarOpsi = Array.isArray(semuaPilihan[kolom]) ? semuaPilihan[kolom] : [];
            var indeksAktif = -1;
            var saranAktif = [];

            function tutup() {
                daftar.hidden = true;
                daftar.innerHTML = '';
                input.setAttribute('aria-expanded', 'false');
                input.removeAttribute('aria-activedescendant');
                indeksAktif = -1;
                saranAktif = [];
                setIkon(kotak, false);
            }

            function tandaiAktif() {
                Array.prototype.forEach.call(daftar.children, function (butir, posisi) {
                    if (butir.classList.contains('kosong')) {
                        return;
                    }
                    butir.setAttribute('aria-selected', posisi === indeksAktif ? 'true' : 'false');
                });
                if (indeksAktif >= 0 && daftar.children[indeksAktif]) {
                    var butirAktif = daftar.children[indeksAktif];
                    input.setAttribute('aria-activedescendant', butirAktif.id);
                    butirAktif.scrollIntoView({ block: 'nearest' });
                } else {
                    input.removeAttribute('aria-activedescendant');
                }
            }

            function pilih(opsi) {
                input.value = opsi.label;
                if (hiddenInput) {
                    hiddenInput.value = opsi.nilai;
                }
                tutup();
                input.focus();
            }

            function sinkronHidden() {
                if (!hiddenInput) {
                    return;
                }
                var kata = input.value.trim().toLowerCase();
                if (kata === '') {
                    hiddenInput.value = '';
                    return;
                }
                var cocok = daftarOpsi.find(function (opsi) {
                    return opsi.label.toLowerCase() === kata || opsi.nilai.toLowerCase() === kata;
                });
                hiddenInput.value = cocok ? cocok.nilai : input.value.trim();
            }

            function tampilkan(tampilkanSemua) {
                var kata = tampilkanSemua ? '' : input.value.trim().toLowerCase();

                saranAktif = kata === ''
                    ? daftarOpsi.slice()
                    : daftarOpsi.filter(function (opsi) {
                        return opsi.label.toLowerCase().indexOf(kata) !== -1
                            || opsi.nilai.toLowerCase().indexOf(kata) !== -1;
                    });

                daftar.innerHTML = '';
                indeksAktif = -1;

                if (saranAktif.length === 0) {
                    var kosong = document.createElement('li');
                    kosong.className = 'kosong';
                    kosong.textContent = 'Tidak ada pilihan yang cocok.';
                    daftar.appendChild(kosong);
                } else {
                    saranAktif.forEach(function (opsi, posisi) {
                        var butir = document.createElement('li');
                        butir.id = 'saran-' + kolom + '-' + posisi;
                        butir.setAttribute('role', 'option');
                        butir.setAttribute('aria-selected', 'false');

                        var teks = document.createElement('span');
                        teks.textContent = opsi.label;

                        butir.appendChild(teks);
                        butir.addEventListener('mousedown', function (peristiwa) {
                            peristiwa.preventDefault();
                            pilih(opsi);
                        });
                        daftar.appendChild(butir);
                    });
                }

                daftar.hidden = false;
                input.setAttribute('aria-expanded', 'true');
                setIkon(kotak, true);
            }

            input.addEventListener('input', function () {
                sinkronHidden();
                tampilkan(false);
            });
            input.addEventListener('focus', function () {
                tampilkan(true);
            });
            input.addEventListener('click', function () {
                if (daftar.hidden) {
                    tampilkan(true);
                }
            });
            input.addEventListener('keydown', function (peristiwa) {
                if (daftar.hidden || saranAktif.length === 0) {
                    if (peristiwa.key === 'Escape') {
                        tutup();
                    } else if (peristiwa.key === 'ArrowDown') {
                        peristiwa.preventDefault();
                        tampilkan(true);
                    }
                    return;
                }

                if (peristiwa.key === 'ArrowDown') {
                    peristiwa.preventDefault();
                    indeksAktif = (indeksAktif + 1) % saranAktif.length;
                    tandaiAktif();
                } else if (peristiwa.key === 'ArrowUp') {
                    peristiwa.preventDefault();
                    indeksAktif = indeksAktif <= 0 ? saranAktif.length - 1 : indeksAktif - 1;
                    tandaiAktif();
                } else if (peristiwa.key === 'Enter' && indeksAktif >= 0) {
                    peristiwa.preventDefault();
                    pilih(saranAktif[indeksAktif]);
                } else if (peristiwa.key === 'Escape') {
                    tutup();
                }
            });
            input.addEventListener('blur', function () {
                window.setTimeout(tutup, 120);
            });
        });

        document.querySelectorAll('[data-tutup-flash]').forEach(function (tombol) {
            tombol.addEventListener('click', function () {
                var flash = tombol.closest('.flash');
                if (flash) {
                    flash.remove();
                }
            });
        });

        var formTema = document.querySelector('[data-theme-toggle-form]');
        if (formTema && window.fetch && window.FormData) {
            var inputTema = formTema.querySelector('[data-theme-input]');
            var inputCsrfP10 = formTema.querySelector('input[name="csrf_token_p10"]');
            var ikonTema = formTema.querySelector('[data-theme-icon]');
            var labelTema = formTema.querySelector('[data-theme-label]');
            var tombolTema = formTema.querySelector('button[type="submit"]');
            var urutanKirim = 0;

            function terapkanTemaUI(tema) {
                var adalahGelap = tema === 'gelap';
                var temaBerikutnya = adalahGelap ? 'terang' : 'gelap';

                document.documentElement.dataset.tema = tema;

                if (inputTema) {
                    inputTema.value = temaBerikutnya;
                }
                if (ikonTema) {
                    ikonTema.textContent = adalahGelap ? 'light_mode' : 'dark_mode';
                }
                if (labelTema) {
                    labelTema.textContent = 'Tema: ' + (adalahGelap ? 'Gelap' : 'Terang') + ' (Ubah)';
                }
                if (tombolTema) {
                    if (tombolTema.hasAttribute('title')) {
                        tombolTema.setAttribute('title', 'Ubah ke tema ' + temaBerikutnya);
                    }
                    if (tombolTema.hasAttribute('aria-label')) {
                        tombolTema.setAttribute('aria-label', 'Ubah ke tema ' + temaBerikutnya);
                    }
                }

                try {
                    window.localStorage.setItem('p10_tema', tema);
                } catch (e) {}
            }

            formTema.addEventListener('submit', function (peristiwa) {
                peristiwa.preventDefault();

                var temaLama = document.documentElement.dataset.tema === 'gelap' ? 'gelap' : 'terang';
                var temaBaru = inputTema && inputTema.value === 'gelap' ? 'gelap' : 'terang';
                var formData = new FormData(formTema);
                var urutanSaatIni = ++urutanKirim;

                terapkanTemaUI(temaBaru);

                fetch(formTema.action, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                })
                    .then(function (respons) {
                        if (respons.status === 419) {
                            if (urutanSaatIni === urutanKirim) {
                                terapkanTemaUI(temaLama);
                                formTema.submit();
                            }
                            return null;
                        }
                        if (!respons.ok) {
                            throw new Error('HTTP ' + respons.status);
                        }
                        return respons.json();
                    })
                    .then(function (data) {
                        if (!data || urutanSaatIni !== urutanKirim) {
                            return;
                        }
                        if (!data.ok) {
                            terapkanTemaUI(temaLama);
                            return;
                        }
                        if (data.csrf_token_p10 && inputCsrfP10) {
                            inputCsrfP10.value = data.csrf_token_p10;
                        }
                        if (data.tema && data.tema !== document.documentElement.dataset.tema) {
                            terapkanTemaUI(data.tema);
                        }
                    })
                    .catch(function () {
                        if (urutanSaatIni === urutanKirim) {
                            terapkanTemaUI(temaLama);
                        }
                    });
            });
        }
    })();
</script>
</body>
</html>
