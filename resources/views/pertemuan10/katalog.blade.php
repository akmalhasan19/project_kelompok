<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ringkasan Fasilitas — {{ config('app.name', 'CampusSpace') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=2">
    <style>
        :root {
            --primary: #1D4ED8; --primary-dark: #1E40AF; --accent: #0F766E;
            --bg: #F8FAFC; --surface: #FFFFFF; --border: #E2E8F0;
            --text: #0F172A; --muted: #475569;
            --ok: #15803D; --warn: #B45309; --danger: #B91C1C;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Figtree', system-ui, sans-serif; background: var(--bg); color: var(--text); line-height: 1.5; }
        header.top { background: var(--surface); border-bottom: 1px solid var(--border); }
        .wrap { max-width: 1240px; margin: 0 auto; padding: 0 20px; }
        .nav { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 14px 0; flex-wrap: wrap; }
        .brand { font-weight: 700; color: var(--primary); text-decoration: none; font-size: 18px; }
        .nav a.link { color: var(--muted); text-decoration: none; margin-left: 18px; font-size: 14px; }
        .nav a.link:hover { color: var(--primary); }
        h1 { margin: 28px 0 4px; font-size: 26px; }
        .subtitle { margin: 0 0 20px; color: var(--muted); }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; margin-bottom: 20px; }
        .stat { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px 16px; }
        .stat .label { font-size: 12px; color: var(--muted); text-transform: uppercase; letter-spacing: .04em; }
        .stat .value { font-size: 22px; font-weight: 700; margin-top: 2px; }
        form.filter { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 16px; display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; align-items: end; margin-bottom: 20px; }
        form.filter label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; }
        form.filter input, form.filter select { width: 100%; padding: 9px 10px; border: 1px solid #CBD5E1; border-radius: 8px; font: inherit; background: #fff; }
        .btn { padding: 10px 14px; border-radius: 8px; border: 0; background: var(--primary); color: #fff; font: inherit; font-weight: 600; cursor: pointer; text-align: center; text-decoration: none; display: inline-block; }
        .btn:hover { background: var(--primary-dark); }
        .btn.ghost { background: #E2E8F0; color: var(--text); }
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; overflow: hidden; margin-bottom: 24px; }
        .card h2 { font-size: 16px; margin: 0; padding: 14px 16px; border-bottom: 1px solid var(--border); }
        .scroll { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { padding: 10px 10px; text-align: left; border-bottom: 1px solid var(--border); white-space: nowrap; }
        th { background: #F1F5F9; font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); }
        td.num, th.num { text-align: right; }
        tr:last-child td { border-bottom: 0; }
        .badge { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; }
        .badge.tersedia { background: #DCFCE7; color: var(--ok); }
        .badge.dipakai { background: #FEF3C7; color: var(--warn); }
        .badge.perawatan { background: #FEE2E2; color: var(--danger); }
        .empty { padding: 28px 16px; text-align: center; color: var(--muted); }
        .note { font-size: 13px; color: var(--muted); padding: 10px 16px 14px; }
        footer { color: var(--muted); font-size: 13px; padding: 8px 0 32px; }
    </style>
</head>
<body>
<header class="top">
    <div class="wrap nav">
        <a class="brand" href="{{ route('home') }}">{{ config('app.name', 'CampusSpace') }}</a>
        <nav>
            <a class="link" href="{{ route('home') }}">Beranda</a>
            <a class="link" href="{{ route('facilities.index') }}">Katalog Ruangan</a>
            <a class="link" href="{{ route('canteens.index') }}">Kantin</a>
        </nav>
    </div>
</header>

<main class="wrap">
    <h1>Ringkasan Fasilitas Kampus</h1>
    <p class="subtitle">Modul Logika (Pertemuan 10): array multidimensi, percabangan, perulangan, fungsi, dan input <code>$_GET</code>.</p>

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
        <h2>Daftar fasilitas @if ($parameter['q'] !== '')— hasil pencarian “{!! $parameter['q'] !!}”@endif</h2>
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
                        <th>Approval</th><th>Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($fasilitas as $indeks => $item)
                        <tr>
                            <td>{{ $indeks + 1 }}</td>
                            <td>{!! amankanTeks($item['kode']) !!}</td>
                            <td>{!! amankanTeks($item['nama']) !!}</td>
                            <td>{!! amankanTeks($item['tipe']) !!}</td>
                            <td>{!! amankanTeks($item['gedung']) !!}</td>
                            <td class="num">{{ $item['kapasitas'] }}</td>
                            <td>{!! amankanTeks(tentukanKategoriKapasitas($item['kapasitas'])) !!}</td>
                            <td class="num">{!! amankanTeks(formatRupiah($item['tarif_per_jam'])) !!}</td>
                            <td class="num">{!! amankanTeks(formatRupiah(hitungBiayaSewa($item['tarif_per_jam'], $parameter['durasi']))) !!}</td>
                            <td>{{ $item['perlu_approval'] ? 'Perlu' : 'Otomatis' }}</td>
                            <td><span class="badge {{ $item['status'] }}">{!! amankanTeks(labelStatus($item['status'])) !!}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        <div class="note">Data array bersifat sementara (hard-coded); pada pertemuan berikutnya diganti data dari form/basis data.</div>
    </section>

    @if (count($simulasiBiaya) > 0)
        <section class="card">
            <h2>Simulasi biaya fasilitas termurah: {!! amankanTeks($namaTermurah) !!} ({!! amankanTeks(formatRupiah($statistik['tarif_termurah'])) !!}/jam)</h2>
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

    <footer>Dibuat untuk tugas Pemrograman Web — Pertemuan 10: Struktur Kontrol dan Fungsi PHP.</footer>
</main>
</body>
</html>
