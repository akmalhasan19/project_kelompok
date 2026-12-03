<!DOCTYPE html>
<html lang="id" data-tema="{{ $tema }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ringkasan Fasilitas — {{ config('app.name', 'CampusSpace') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=2">
    <style>
        :root {
            --primary: #1D4ED8; --primary-dark: #1E40AF; --accent: #0F766E;
            --bg: #F8FAFC; --surface: #FFFFFF; --surface-alt: #F1F5F9; --border: #E2E8F0;
            --text: #0F172A; --muted: #475569; --input-bg: #FFFFFF; --input-border: #CBD5E1;
            --ok: #15803D; --warn: #B45309; --danger: #B91C1C;
        }
        [data-tema="gelap"] {
            --primary: #60A5FA; --primary-dark: #3B82F6; --accent: #2DD4BF;
            --bg: #0F172A; --surface: #1E293B; --surface-alt: #334155; --border: #334155;
            --text: #F8FAFC; --muted: #CBD5E1; --input-bg: #0F172A; --input-border: #475569;
            --ok: #4ADE80; --warn: #FBBF24; --danger: #F87171;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Figtree', system-ui, sans-serif; background: var(--bg); color: var(--text); line-height: 1.5; }
        header.top { background: var(--surface); border-bottom: 1px solid var(--border); }
        .wrap { max-width: 1240px; margin: 0 auto; padding: 0 20px; }
        .nav { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 14px 0; flex-wrap: wrap; }
        .brand { font-weight: 700; color: var(--primary); text-decoration: none; font-size: 18px; }
        .nav-links { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
        .nav a.link { color: var(--muted); text-decoration: none; font-size: 14px; }
        .nav a.link:hover { color: var(--primary); }
        .auth-bar { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .user-pill { font-size: 13px; color: var(--muted); padding: 4px 10px; border: 1px solid var(--border); border-radius: 999px; }
        .head-row { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin: 24px 0 18px; }
        h1 { margin: 0 0 4px; font-size: 26px; }
        .subtitle { margin: 0; color: var(--muted); }
        .flash { padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; font-size: 14px; font-weight: 500; border: 1px solid transparent; }
        .flash.sukses { background: #DCFCE7; color: #166534; border-color: #86EFAC; }
        .flash.galat { background: #FEE2E2; color: #991B1B; border-color: #FCA5A5; }
        [data-tema="gelap"] .flash.sukses { background: #14532D; color: #DCFCE7; border-color: #166534; }
        [data-tema="gelap"] .flash.galat { background: #7F1D1D; color: #FEE2E2; border-color: #991B1B; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; margin-bottom: 20px; }
        .stat { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px 16px; }
        .stat .label { font-size: 12px; color: var(--muted); text-transform: uppercase; letter-spacing: .04em; }
        .stat .value { font-size: 22px; font-weight: 700; margin-top: 2px; }
        form.filter { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 16px; display: grid; grid-template-columns: repeat(auto-fit, minmax(165px, 1fr)); gap: 12px; align-items: end; margin-bottom: 20px; }
        form.filter label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; }
        form.filter input, form.filter select { width: 100%; padding: 9px 10px; border: 1px solid var(--input-border); border-radius: 8px; font: inherit; background: var(--input-bg); color: var(--text); }
        .btn { padding: 9px 14px; border-radius: 8px; border: 0; background: var(--primary); color: #fff; font: inherit; font-size: 14px; font-weight: 600; cursor: pointer; text-align: center; text-decoration: none; display: inline-block; }
        [data-tema="gelap"] .btn { color: #0F172A; }
        .btn:hover { background: var(--primary-dark); }
        .btn.ghost { background: var(--surface-alt); color: var(--text); border: 1px solid var(--border); }
        .btn.sm { padding: 6px 11px; font-size: 13px; }
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; overflow: hidden; margin-bottom: 24px; }
        .card-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 16px; border-bottom: 1px solid var(--border); flex-wrap: wrap; }
        .card h2 { font-size: 16px; margin: 0; }
        .scroll { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { padding: 10px 10px; text-align: left; border-bottom: 1px solid var(--border); white-space: nowrap; }
        th { background: var(--surface-alt); font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); }
        td.num, th.num { text-align: right; }
        tr:last-child td { border-bottom: 0; }
        .badge { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; }
        .badge.tersedia { background: #DCFCE7; color: #15803D; }
        .badge.dipakai { background: #FEF3C7; color: #B45309; }
        .badge.perawatan { background: #FEE2E2; color: #B91C1C; }
        .chip { display: inline-block; padding: 2px 7px; border-radius: 6px; font-size: 12px; background: var(--surface-alt); color: var(--text); margin-right: 4px; }
        .empty { padding: 28px 16px; text-align: center; color: var(--muted); }
        .note { font-size: 13px; color: var(--muted); padding: 10px 16px 14px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
        footer { color: var(--muted); font-size: 13px; padding: 8px 0 32px; }
    </style>
</head>
<body>
<header class="top">
    <div class="wrap nav">
        <div class="nav-links">
            <a class="brand" href="{{ route('home') }}">{{ config('app.name', 'CampusSpace') }}</a>
            <a class="link" href="{{ route('home') }}">Beranda</a>
            <a class="link" href="{{ route('facilities.index') }}">Katalog Ruangan</a>
            <a class="link" href="{{ route('canteens.index') }}">Kantin</a>
            <a class="link" href="{{ route('pertemuan10.katalog') }}">Ringkasan P10</a>
        </div>
        <div class="auth-bar">
            <form method="post" action="{{ route('pertemuan10.preferensi') }}" style="margin:0;">
                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                <input type="hidden" name="csrf_token_p10" value="{!! amankanTeks($csrfTokenP10) !!}">
                <input type="hidden" name="tema" value="{{ $tema === 'gelap' ? 'terang' : 'gelap' }}">
                <button class="btn ghost sm" type="submit">
                    Tema: {{ $tema === 'gelap' ? 'Gelap' : 'Terang' }} (Ubah)
                </button>
            </form>

            @if ($pengguna !== null)
                <span class="user-pill">Masuk: <strong>{!! amankanTeks($pengguna['name']) !!}</strong></span>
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
            <p class="subtitle">Modul Input Data &amp; Logika (Pertemuan 10): form POST, validasi server, <code>$_SESSION</code> (PRG), autentikasi CSRF, dan cookie tema.</p>
        </div>
        <div>
            <a class="btn" href="{{ route('pertemuan10.tambah') }}">+ Tambah Fasilitas Baru</a>
        </div>
    </div>

    @if ($flash !== null && $flash['pesan'] !== '')
        <div class="flash {{ $flash['tipe'] === 'sukses' ? 'sukses' : 'galat' }}" role="status">
            {!! amankanTeks($flash['pesan']) !!}
        </div>
    @endif

    <section class="stats" aria-label="Statistik fasilitas">
        <div class="stat"><div class="label">Fasilitas ditampilkan</div><div class="value">{{ $statistik['jumlah'] }} dari {{ $totalData }}</div></div>
        <div class="stat"><div class="label">Tersedia</div><div class="value">{{ $statistik['jumlah_tersedia'] }}</div></div>
        <div class="stat"><div class="label">Total kapasitas</div><div class="value">{{ number_format($statistik['total_kapasitas'], 0, ',', '.') }} orang</div></div>
        <div class="stat"><div class="label">Rata-rata tarif/jam</div><div class="value">{!! amankanTeks(formatRupiah($statistik['rata_rata_tarif'])) !!}</div></div>
    </section>

    <form class="filter" method="get" action="{{ route('pertemuan10.katalog') }}">
        <div>
            <label for="q">Cari nama / kode</label>
            <input type="text" id="q" name="q" maxlength="60" value="{!! $parameter['q'] !!}" placeholder="mis. lab, aula, A-201">
        </div>
        <div>
            <label for="tipe">Tipe fasilitas</label>
            <select id="tipe" name="tipe">
                <option value="">Semua tipe</option>
                @foreach ($daftarTipe as $namaTipe)
                    <option value="{!! amankanTeks($namaTipe) !!}" @selected($parameter['tipe'] === amankanTeks($namaTipe))>{!! amankanTeks($namaTipe) !!}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Semua status</option>
                @foreach (['tersedia', 'dipakai', 'perawatan'] as $kodeStatus)
                    <option value="{{ $kodeStatus }}" @selected($parameter['status'] === $kodeStatus)>{!! amankanTeks(labelStatus($kodeStatus)) !!}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="kapasitas_min">Kapasitas minimum</label>
            <select id="kapasitas_min" name="kapasitas_min">
                @for ($batas = 0; $batas <= 300; $batas += 50)
                    <option value="{{ $batas }}" @selected($parameter['kapasitas_min'] === $batas)>{{ $batas === 0 ? 'Berapa pun' : '≥ '.$batas.' orang' }}</option>
                @endfor
            </select>
        </div>
        <div>
            <label for="durasi">Durasi simulasi (jam)</label>
            <input type="number" id="durasi" name="durasi" min="1" max="8" value="{{ $parameter['durasi'] }}">
        </div>
        <div>
            <label for="urut">Urutkan</label>
            <select id="urut" name="urut">
                <option value="nama" @selected($parameter['urut'] === 'nama')>Nama (A–Z)</option>
                <option value="kapasitas" @selected($parameter['urut'] === 'kapasitas')>Kapasitas terbesar</option>
                <option value="tarif" @selected($parameter['urut'] === 'tarif')>Tarif termurah</option>
            </select>
        </div>
        <div style="display:flex; gap:8px;">
            <button class="btn" type="submit">Terapkan</button>
            <a class="btn ghost" href="{{ route('pertemuan10.katalog') }}">Reset</a>
        </div>
    </form>

    <section class="card">
        <div class="card-head">
            <h2>Daftar fasilitas @if ($parameter['q'] !== '')— hasil pencarian “{!! $parameter['q'] !!}”@endif</h2>
        </div>
        @if (count($fasilitas) === 0)
            <div class="empty">Tidak ada fasilitas yang cocok dengan filter. Coba ubah kata kunci atau kapasitas minimum.</div>
        @else
            <div class="scroll">
                <table>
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
                            <td>{{ $indeks + 1 }}</td>
                            <td>{!! amankanTeks((string) $item['kode']) !!}</td>
                            <td>{!! amankanTeks((string) $item['nama']) !!}</td>
                            <td>{!! amankanTeks((string) $item['tipe']) !!}</td>
                            <td>{!! amankanTeks((string) $item['gedung']) !!}</td>
                            <td class="num">{{ $item['kapasitas'] }}</td>
                            <td>{!! amankanTeks(tentukanKategoriKapasitas((int) $item['kapasitas'])) !!}</td>
                            <td class="num">{!! amankanTeks(formatRupiah((int) $item['tarif_per_jam'])) !!}</td>
                            <td class="num">{!! amankanTeks(formatRupiah(hitungBiayaSewa((int) $item['tarif_per_jam'], $parameter['durasi']))) !!}</td>
                            <td>
                                @foreach (($item['perlengkapan'] ?? []) as $alat)
                                    <span class="chip">{!! amankanTeks((string) $alat) !!}</span>
                                @endforeach
                            </td>
                            <td>{{ ! empty($item['perlu_approval']) ? 'Perlu' : 'Otomatis' }}</td>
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
                    <button class="btn ghost sm" type="submit">Reset Data Session</button>
                </form>
            @endif
        </div>
    </section>

    @if (count($simulasiBiaya) > 0)
        <section class="card">
            <div class="card-head">
                <h2>Simulasi biaya fasilitas termurah: {!! amankanTeks($namaTermurah) !!} ({!! amankanTeks(formatRupiah($statistik['tarif_termurah'])) !!}/jam)</h2>
            </div>
            <div class="scroll">
                <table>
                    <thead><tr><th class="num">Durasi (jam)</th><th class="num">Total biaya</th></tr></thead>
                    <tbody>
                    @foreach ($simulasiBiaya as $baris)
                        <tr>
                            <td class="num">{{ $baris['jam'] }}</td>
                            <td class="num">{!! amankanTeks(formatRupiah($baris['biaya'])) !!}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <footer>Dibuat untuk tugas Pemrograman Web — Pertemuan 10: Form, Session, dan Cookie PHP.</footer>
</main>
</body>
</html>
