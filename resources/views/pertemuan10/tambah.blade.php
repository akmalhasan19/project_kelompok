<!DOCTYPE html>
<html lang="id" data-tema="{{ $tema }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tambah Fasilitas — {{ config('app.name', 'CampusSpace') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=2">
    <style>
        :root {
            --primary: #1D4ED8; --primary-dark: #1E40AF;
            --bg: #F8FAFC; --surface: #FFFFFF; --border: #E2E8F0;
            --text: #0F172A; --muted: #475569; --input-bg: #FFFFFF; --input-border: #CBD5E1;
            --danger: #B91C1C;
        }
        [data-tema="gelap"] {
            --primary: #60A5FA; --primary-dark: #3B82F6;
            --bg: #0F172A; --surface: #1E293B; --border: #334155;
            --text: #F8FAFC; --muted: #CBD5E1; --input-bg: #0F172A; --input-border: #475569;
            --danger: #F87171;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Figtree', system-ui, sans-serif; background: var(--bg); color: var(--text); line-height: 1.5; }
        .wrap { max-width: 760px; margin: 32px auto; padding: 0 20px; }
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 24px; }
        .top-row { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 16px; flex-wrap: wrap; }
        h1 { margin: 0 0 4px; font-size: 22px; }
        .sub { margin: 0 0 18px; color: var(--muted); font-size: 14px; }
        .flash { padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; background: #FEE2E2; color: #991B1B; border: 1px solid #FCA5A5; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 14px; }
        .field { margin-bottom: 12px; }
        label.lbl { display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px; }
        input[type="text"], input[type="number"], select {
            width: 100%; padding: 9px 11px; border: 1px solid var(--input-border); border-radius: 8px; font: inherit; background: var(--input-bg); color: var(--text);
        }
        .choices { display: flex; flex-wrap: wrap; gap: 12px; padding-top: 4px; }
        .choices label { display: inline-flex; align-items: center; gap: 6px; font-size: 14px; cursor: pointer; }
        .err { color: var(--danger); font-size: 12.5px; margin-top: 4px; }
        .autocomplete { position: relative; }
        .hint { font-size: 12.5px; color: var(--muted); margin-top: 4px; }
        .saran { position: absolute; z-index: 20; left: 0; right: 0; top: calc(100% + 4px); margin: 0; padding: 4px; list-style: none; background: var(--surface); border: 1px solid var(--input-border); border-radius: 8px; box-shadow: 0 8px 20px rgba(15, 23, 42, .18); max-height: 240px; overflow-y: auto; }
        .saran[hidden] { display: none; }
        .saran li { display: flex; justify-content: space-between; gap: 10px; padding: 7px 9px; border-radius: 6px; font-size: 14px; cursor: pointer; }
        .saran li[aria-selected="true"] { background: rgba(29, 78, 216, .14); }
        [data-tema="gelap"] .saran li[aria-selected="true"] { background: rgba(96, 165, 250, .24); }
        .saran .kode { font-weight: 600; }
        .saran li.kosong { color: var(--muted); cursor: default; justify-content: flex-start; }
        .actions { display: flex; gap: 10px; margin-top: 18px; }
        .btn { padding: 10px 16px; border-radius: 8px; border: 0; background: var(--primary); color: #fff; font: inherit; font-weight: 600; cursor: pointer; text-decoration: none; }
        [data-tema="gelap"] .btn { color: #0F172A; }
        .btn:hover { background: var(--primary-dark); }
        .btn.ghost { background: transparent; color: var(--muted); border: 1px solid var(--border); }
    </style>
</head>
<body>
<main class="wrap">
    <section class="card">
        <div class="top-row">
            <div>
                <h1>Tambah Fasilitas Baru</h1>
                <p class="sub">Masuk sebagai <strong>{!! amankanTeks((string) ($pengguna['name'] ?? '')) !!}</strong>. Data baru disimpan sementara ke <code>$_SESSION</code> dengan pola PRG.</p>
            </div>
            <a class="btn ghost" href="{{ route('pertemuan10.katalog') }}">Kembali ke Daftar</a>
        </div>

        @if ($flash !== null && $flash['pesan'] !== '')
            <div class="flash">{!! amankanTeks($flash['pesan']) !!}</div>
        @endif

        <form method="post" action="{{ route('pertemuan10.tambah.simpan') }}" novalidate>
            <input type="hidden" name="_token" value="{{ csrf_token() }}">
            <input type="hidden" name="csrf_token_p10" value="{!! amankanTeks($csrfTokenP10) !!}">

            <div class="grid">
                <div class="field">
                    <label class="lbl" for="kode">Kode Fasilitas</label>
                    <div class="autocomplete" data-autocomplete="kode">
                        <input type="text" id="kode" name="kode" value="{!! amankanTeks((string) ($lama['kode'] ?? '')) !!}" placeholder="mis. D-101" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="saran-kode" aria-describedby="petunjuk-kode">
                        <ul class="saran" id="saran-kode" role="listbox" aria-label="Saran kode fasilitas" hidden></ul>
                    </div>
                    <div class="hint" id="petunjuk-kode">Ketik huruf untuk mencari kode ruangan yang sudah ada.</div>
                    @if (isset($galat['kode']))<div class="err">{!! amankanTeks($galat['kode']) !!}</div>@endif
                </div>

                <div class="field">
                    <label class="lbl" for="nama">Nama Fasilitas</label>
                    <div class="autocomplete" data-autocomplete="nama">
                        <input type="text" id="nama" name="nama" value="{!! amankanTeks((string) ($lama['nama'] ?? '')) !!}" placeholder="mis. Ruang Seminar D-101" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="saran-nama" aria-describedby="petunjuk-nama">
                        <ul class="saran" id="saran-nama" role="listbox" aria-label="Saran nama fasilitas" hidden></ul>
                    </div>
                    <div class="hint" id="petunjuk-nama">Ketik huruf untuk mencari nama ruangan yang sudah ada.</div>
                    @if (isset($galat['nama']))<div class="err">{!! amankanTeks($galat['nama']) !!}</div>@endif
                </div>

                <div class="field">
                    <label class="lbl" for="tipe">Tipe Fasilitas (Select)</label>
                    <select id="tipe" name="tipe">
                        <option value="">-- Pilih Tipe --</option>
                        @foreach ($daftarTipe as $tipe)
                            <option value="{!! amankanTeks($tipe) !!}" @selected(($lama['tipe'] ?? '') === $tipe)>{!! amankanTeks($tipe) !!}</option>
                        @endforeach
                    </select>
                    @if (isset($galat['tipe']))<div class="err">{!! amankanTeks($galat['tipe']) !!}</div>@endif
                </div>

                <div class="field">
                    <label class="lbl" for="gedung">Gedung (Select)</label>
                    <select id="gedung" name="gedung">
                        <option value="">-- Pilih Gedung --</option>
                        @foreach ($daftarGedung as $gedung)
                            <option value="{!! amankanTeks($gedung) !!}" @selected(($lama['gedung'] ?? '') === $gedung)>{!! amankanTeks($gedung) !!}</option>
                        @endforeach
                    </select>
                    @if (isset($galat['gedung']))<div class="err">{!! amankanTeks($galat['gedung']) !!}</div>@endif
                </div>

                <div class="field">
                    <label class="lbl" for="kapasitas">Kapasitas (Orang)</label>
                    <input type="number" id="kapasitas" name="kapasitas" value="{!! amankanTeks((string) ($lama['kapasitas'] ?? '')) !!}" placeholder="mis. 50">
                    @if (isset($galat['kapasitas']))<div class="err">{!! amankanTeks($galat['kapasitas']) !!}</div>@endif
                </div>

                <div class="field">
                    <label class="lbl" for="tarif_per_jam">Tarif Sewa per Jam (Rp)</label>
                    <input type="number" id="tarif_per_jam" name="tarif_per_jam" value="{!! amankanTeks((string) ($lama['tarif_per_jam'] ?? '')) !!}" placeholder="mis. 150000">
                    @if (isset($galat['tarif_per_jam']))<div class="err">{!! amankanTeks($galat['tarif_per_jam']) !!}</div>@endif
                </div>

                <div class="field">
                    <label class="lbl" for="status">Status Ketersediaan</label>
                    <select id="status" name="status">
                        <option value="">-- Pilih Status --</option>
                        @foreach ($daftarStatus as $status)
                            <option value="{!! amankanTeks($status) !!}" @selected(($lama['status'] ?? '') === $status)>{!! amankanTeks(labelStatus($status)) !!}</option>
                        @endforeach
                    </select>
                    @if (isset($galat['status']))<div class="err">{!! amankanTeks($galat['status']) !!}</div>@endif
                </div>

                <div class="field">
                    <span class="lbl">Kebijakan Approval (Radio)</span>
                    <div class="choices">
                        <label><input type="radio" name="perlu_approval" value="1" @checked(($lama['perlu_approval'] ?? '1') === '1')> Perlu Approval</label>
                        <label><input type="radio" name="perlu_approval" value="0" @checked(($lama['perlu_approval'] ?? '') === '0')> Otomatis</label>
                    </div>
                    @if (isset($galat['perlu_approval']))<div class="err">{!! amankanTeks($galat['perlu_approval']) !!}</div>@endif
                </div>
            </div>

            <div class="field" style="margin-top:6px;">
                <span class="lbl">Perlengkapan Tersedia (Checkbox Array)</span>
                <div class="choices">
                    @php($terpilih = is_array($lama['perlengkapan'] ?? null) ? $lama['perlengkapan'] : [])
                    @foreach ($daftarPerlengkapan as $alat)
                        <label>
                            <input type="checkbox" name="perlengkapan[]" value="{!! amankanTeks($alat) !!}" @checked(in_array($alat, $terpilih, true))>
                            {!! amankanTeks($alat) !!}
                        </label>
                    @endforeach
                </div>
                @if (isset($galat['perlengkapan']))<div class="err">{!! amankanTeks($galat['perlengkapan']) !!}</div>@endif
            </div>

            <div class="actions">
                <button class="btn" type="submit">Simpan ke Session</button>
                <a class="btn ghost" href="{{ route('pertemuan10.katalog') }}">Batal</a>
            </div>
        </form>
    </section>
</main>

<script id="data-ruangan" type="application/json">@json($daftarRuangan ?? [])</script>
<script>
    (function () {
        var sumberData = document.getElementById('data-ruangan');
        var semuaRuangan = sumberData ? JSON.parse(sumberData.textContent) : [];
        var inputKode = document.getElementById('kode');
        var inputNama = document.getElementById('nama');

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

                        var nama = document.createElement('span');
                        nama.textContent = ruangan.nama;

                        butir.appendChild(kode);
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
    })();
</script>
</body>
</html>
