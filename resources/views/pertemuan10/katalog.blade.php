<!DOCTYPE html>
<html lang="id" data-tema="{{ $tema }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ringkasan Fasilitas — {{ config('app.name', 'CampusSpace') }}</title>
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
            --warn-bg: #ffdcc3;
            --warn-text: #6e3900;
            --flash-galat-bg: #ffdad6;
            --flash-galat-border: #ffb77d;
            --flash-galat-text: #93000a;
            --selected-bg: rgba(187, 239, 201, 0.45);
        }
        [data-tema="gelap"] {
            --accent: #a0d2ae;
            --surface-hover: #3a3b38;
            --ok-bg: #215034;
            --ok-text: #bbefc9;
            --warn-bg: #6e3900;
            --warn-text: #ffdcc3;
            --flash-galat-bg: #93000a;
            --flash-galat-border: #ba1a1a;
            --flash-galat-text: #ffdad6;
            --selected-bg: rgba(57, 104, 74, 0.45);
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
            color: var(--ok-text);
            background: var(--ok-bg);
            padding: 6px 12px;
        }
        main.wrap {
            flex: 1;
            width: 100%;
            padding-top: 36px;
            padding-bottom: 48px;
        }
        h1 {
            margin: 0;
            font-size: 32px;
            letter-spacing: -0.015em;
            line-height: 40px;
        }
        .flash {
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 24px;
            border: 1px solid transparent;
        }
        .flash .material-symbols-outlined {
            font-size: 20px;
            flex-shrink: 0;
        }
        .flash.galat {
            background: var(--flash-galat-bg);
            color: var(--flash-galat-text);
            border-color: var(--flash-galat-border);
        }
        .tutup-flash .material-symbols-outlined {
            font-size: 18px;
        }
        .stat .material-symbols-outlined {
            font-size: 20px;
        }
        form.filter label {
            display: block;
            font-size: 12px;
            font-weight: 500;
            color: var(--muted);
            margin-bottom: 6px;
        }
        form.filter input {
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
        form.filter input:focus {
            border-color: var(--primary-container);
            box-shadow: 0 0 0 3px var(--focus-ring);
        }
        form.filter input[type="number"] {
            font-variant-numeric: tabular-nums;
        }
        .btn {
            padding: 10px 16px;
        }
        .btn:active {
            transform: scale(0.95);
        }
        .btn .material-symbols-outlined {
            font-size: 16px;
        }
        .btn.kerangka {
            font-size: 12px;
            padding: 6px 12px;
        }
        .btn.sm {
            padding: 8px 14px;
            font-size: 14px;
        }
        .brand:focus-visible {
            outline-offset: 2px;
        }
        .card {
            overflow: hidden;
            margin-bottom: 24px;
        }
        .card-head {
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 16px 24px;
            flex-wrap: wrap;
        }
        .card-head .info {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }
        .card-head .material-symbols-outlined {
            font-size: 20px;
            color: var(--primary);
            flex-shrink: 0;
        }
        .simulasi-atas .material-symbols-outlined {
            flex-shrink: 0;
        }
        .empty .material-symbols-outlined {
            display: block;
            font-size: 28px;
            margin-bottom: 8px;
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
        .footer-dalam p {
            margin: 0 0 4px;
        }
        .footer-dalam p:last-child {
            margin-bottom: 0;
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
        .footer-nav a.aktif {
            color: var(--primary);
            font-weight: 600;
        }
        @media (max-width: 1023px) {
            .wrap {
                padding: 0 32px;
            }
        }
        @media (max-width: 767px) {
            /* Tabel lebar berubah menjadi kartu berlabel agar tidak perlu scroll horizontal. */
            table.penuh {
                min-width: 0;
            }
            table.penuh thead {
                display: none;
            }
            table.penuh tr {
                display: block;
                padding: 8px 0;
                border-bottom: 1px solid var(--border);
            }
            table.penuh tbody tr:last-child {
                border-bottom: 0;
            }
            table.penuh td {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 16px;
                padding: 8px 16px;
                border-bottom: 0;
                white-space: normal;
                text-align: left;
            }
            table.penuh td::before {
                content: attr(data-label);
                flex-shrink: 0;
                font-size: 11px;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.06em;
                color: var(--muted);
            }
            table.penuh td.num {
                text-align: left;
            }
            table.penuh td.sel-chip {
                min-width: 0;
            }
            table.penuh .daftar-chip {
                justify-content: flex-end;
            }
        }
        @media (max-width: 639px) {
            .wrap {
                padding: 0 20px;
            }
            h1 {
                font-size: 28px;
                line-height: 36px;
            }
            .card-head {
                padding-left: 16px;
                padding-right: 16px;
            }
            .head-row {
                flex-direction: column;
                align-items: stretch;
            }
            .head-row .btn {
                width: 100%;
            }
            .btn {
                min-height: 44px;
            }
            form.filter input {
                font-size: 16px;
                height: 44px;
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
            <form method="post" action="{{ route('pertemuan10.preferensi') }}" style="margin:0;" data-theme-toggle-form>
                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                <input type="hidden" name="csrf_token_p10" value="{!! amankanTeks($csrfTokenP10) !!}">
                <input type="hidden" name="tema" value="{{ $tema === 'gelap' ? 'terang' : 'gelap' }}" data-theme-input>
                <button class="btn kerangka" type="submit" title="Ubah ke tema {{ $tema === 'gelap' ? 'terang' : 'gelap' }}" aria-label="Ubah ke tema {{ $tema === 'gelap' ? 'terang' : 'gelap' }}">
                    <span class="material-symbols-outlined" aria-hidden="true" data-theme-icon>{{ $tema === 'gelap' ? 'light_mode' : 'dark_mode' }}</span>
                    <span data-theme-label>Tema: {{ $tema === 'gelap' ? 'Gelap' : 'Terang' }} (Ubah)</span>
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

    <section class="stats" id="p10-statistik" aria-label="Statistik fasilitas">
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
            <div class="value berwarna">{{ $statistik['jumlah_tersedia'] }} ({{ $statistik['persentase_tersedia'] }}%)</div>
            <div class="keterangan">{{ $statistik['persentase_tersedia'] }}% dari fasilitas terpilih siap dipesan</div>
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

    <form class="filter" method="get" action="{{ route('pertemuan10.katalog') }}" data-p10-filter>
        <div class="kol-search">
            <label for="q">Cari nama / kode</label>
            <input type="text" id="q" name="q" maxlength="60" value="{{ $parameter['q'] }}" placeholder="mis. lab, aula, A-201">
        </div>
        <div class="kol-2">
            <label for="tipe">Tipe fasilitas</label>
            <select id="tipe" name="tipe">
                <option value="">Semua tipe</option>
                @foreach ($daftarTipe as $namaTipe)
                    <option value="{{ $namaTipe }}" @selected($parameter['tipe'] === $namaTipe)>{{ $namaTipe }}</option>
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

    <section class="card" id="p10-daftar">
        <div class="card-head">
            <h2>Daftar fasilitas @if ($parameter['q'] !== '')— hasil pencarian “{{ $parameter['q'] }}”@endif</h2>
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
                            <td class="tabel-numerik redup" data-label="No">{{ $indeks + 1 }}</td>
                            <td class="kode" data-label="Kode">{!! amankanTeks((string) $item['kode']) !!}</td>
                            <td class="nama" data-label="Nama">{!! amankanTeks((string) $item['nama']) !!}</td>
                            <td class="redup" data-label="Tipe">{!! amankanTeks((string) $item['tipe']) !!}</td>
                            <td class="redup" data-label="Gedung">{!! amankanTeks((string) $item['gedung']) !!}</td>
                            <td class="num tabel-numerik" data-label="Kapasitas">{{ $item['kapasitas'] }}</td>
                            <td class="redup" data-label="Ukuran">{!! amankanTeks(tentukanKategoriKapasitas((int) $item['kapasitas'])) !!}</td>
                            <td class="num tabel-numerik" data-label="Tarif/jam">{!! amankanTeks(formatRupiah((int) $item['tarif_per_jam'])) !!}</td>
                            <td class="num tabel-numerik biaya" data-label="Biaya {{ $parameter['durasi'] }} jam">{!! amankanTeks(formatRupiah(hitungBiayaSewa((int) $item['tarif_per_jam'], $parameter['durasi']))) !!}</td>
                            <td class="sel-chip" data-label="Perlengkapan">
                                <div class="daftar-chip">
                                    @foreach (($item['perlengkapan'] ?? []) as $alat)
                                        <span class="chip">{!! amankanTeks((string) $alat) !!}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="redup" data-label="Approval">{{ ! empty($item['perlu_approval']) ? 'Perlu' : 'Otomatis' }}</td>
                            <td data-label="Status"><span class="badge {{ amankanTeks((string) $item['status']) }}">{!! amankanTeks(labelStatus((string) $item['status'])) !!}</span></td>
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
        <section class="card simulasi" id="p10-simulasi">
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
    (function () {
        document.querySelectorAll('[data-tutup-flash]').forEach(function (tombol) {
            tombol.addEventListener('click', function () {
                var flash = tombol.closest('.flash');
                if (flash) {
                    flash.remove();
                }
            });
        });

        var formTema = document.querySelector('[data-theme-toggle-form]');
        if (!formTema || !window.fetch || !window.FormData) {
            return;
        }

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
    })();
</script>
<script>
    // Progressive enhancement: filter GET ditukar parsial via fetch; tanpa JS form GET standar tetap jalan.
    (function () {
        var formFilter = document.querySelector('[data-p10-filter]');
        if (!formFilter || !window.fetch || !window.FormData || !window.URLSearchParams || !window.DOMParser) {
            return;
        }

        var urutanKirim = 0;

        formFilter.addEventListener('submit', function (peristiwa) {
            peristiwa.preventDefault();

            var tujuan = new URL(formFilter.action, window.location.href);
            tujuan.search = new URLSearchParams(new FormData(formFilter)).toString();
            var urutanSaatIni = ++urutanKirim;

            fetch(tujuan.toString(), {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    Accept: 'text/html',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(function (respons) {
                    if (!respons.ok) {
                        throw new Error('HTTP ' + respons.status);
                    }
                    return respons.text();
                })
                .then(function (html) {
                    if (urutanSaatIni !== urutanKirim) {
                        return;
                    }

                    var dokumenBaru = new DOMParser().parseFromString(html, 'text/html');
                    var daftarBaru = dokumenBaru.getElementById('p10-daftar');
                    var daftarLama = document.getElementById('p10-daftar');

                    if (!daftarBaru || !daftarLama) {
                        formFilter.submit();
                        return;
                    }

                    var formBaru = dokumenBaru.querySelector('[data-p10-filter]');
                    if (formBaru) {
                        formBaru.querySelectorAll('input[name], select[name]').forEach(function (fieldBaru) {
                            var fieldLama = formFilter.querySelector('[name="' + fieldBaru.name + '"]');
                            if (fieldLama) {
                                fieldLama.value = fieldBaru.value;
                            }
                        });
                    }

                    var statistikBaru = dokumenBaru.getElementById('p10-statistik');
                    var statistikLama = document.getElementById('p10-statistik');
                    if (statistikBaru && statistikLama) {
                        statistikLama.innerHTML = statistikBaru.innerHTML;
                    }

                    daftarLama.outerHTML = daftarBaru.outerHTML;

                    var simulasiBaru = dokumenBaru.getElementById('p10-simulasi');
                    var simulasiLama = document.getElementById('p10-simulasi');
                    if (simulasiBaru && simulasiLama) {
                        simulasiLama.outerHTML = simulasiBaru.outerHTML;
                    } else if (simulasiBaru) {
                        var daftarSekarang = document.getElementById('p10-daftar');
                        if (daftarSekarang) {
                            daftarSekarang.insertAdjacentHTML('afterend', simulasiBaru.outerHTML);
                        }
                    } else if (simulasiLama) {
                        simulasiLama.remove();
                    }

                    window.history.replaceState(window.history.state, '', tujuan.toString());
                })
                .catch(function () {
                    if (urutanSaatIni === urutanKirim) {
                        formFilter.submit();
                    }
                });
        });
    })();
</script>
</body>
</html>
