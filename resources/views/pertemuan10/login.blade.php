<!DOCTYPE html>
<html lang="id" data-tema="{{ $tema }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Modul Pertemuan 10 — {{ config('app.name', 'CampusSpace') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <style>
        /* Token Warm Academic Emerald (DESIGN.md): sama dengan katalog.blade.php. */
        :root {
            --primary: #005d42; --primary-container: #047857; --primary-hover: #065f46;
            --bg: #fbf9f6; --surface: #ffffff; --surface-alt: #f5f3f0; --surface-chip: #efeeeb; --border: #e7e5e4;
            --text: #1c1917; --muted: #57534e; --input-bg: #ffffff; --input-border: #d6d3d1;
            --focus-ring: rgba(4, 120, 87, 0.15);
            --placeholder: #6e7a73;
            --danger: #93000a; --error-bg: #ffdad6; --error-border: #ffb4ab;
            --error-strong: #ba1a1a; --error-ring: rgba(186, 26, 26, 0.18);
            --selection-bg: #97f5cc; --selection-text: #002115;
            --ok-bg: #e2f5e9; --ok-border: #9cc7a8; --ok-text: #00210f;
        }
        [data-tema="gelap"] {
            --primary: #7bd8b1; --primary-container: #047857; --primary-hover: #065f46;
            --bg: #1b1c1a; --surface: #30312f; --surface-alt: #3a3b38; --surface-chip: #464743; --border: #57534e;
            --text: #f2f0ed; --muted: #bdc9c1; --input-bg: #30312f; --input-border: #6e7a73;
            --focus-ring: rgba(123, 216, 177, 0.25);
            --placeholder: #bdc9c1;
            --danger: #ffdad6; --error-bg: #93000a; --error-border: #ba1a1a;
            --error-strong: #ffb4ab; --error-ring: rgba(255, 180, 171, 0.25);
            --selection-bg: #00513a; --selection-text: #97f5cc;
            --ok-bg: #215034; --ok-border: #39684a; --ok-text: #bbefc9;
        }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; padding: 24px 20px; font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; background: var(--bg); color: var(--text); line-height: 1.5; -webkit-font-smoothing: antialiased; }
        ::selection { background: var(--selection-bg); color: var(--selection-text); }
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
        .wrap { width: 100%; max-width: 460px; margin: auto; }
        .brand-posisi { display: flex; justify-content: center; margin-bottom: 24px; }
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
        .brand:focus-visible { outline: 2px solid var(--primary-container); outline-offset: 3px; border-radius: 8px; }
        .brand-ikon {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background: var(--primary-container);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .brand-ikon .material-symbols-outlined { font-size: 20px; }
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 10px; padding: 24px; }
        @media (min-width: 640px) { .card { padding: 32px; } }
        .kepala { margin-bottom: 24px; }
        h1 { margin: 0 0 6px; font-size: 24px; font-weight: 600; line-height: 32px; letter-spacing: -0.01em; }
        .sub { margin: 0; color: var(--muted); font-size: 14px; }
        .flash { display: flex; align-items: flex-start; gap: 12px; padding: 12px 16px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; font-weight: 500; line-height: 20px; background: var(--error-bg); color: var(--danger); border: 1px solid var(--error-border); }
        .flash .material-symbols-outlined { font-size: 20px; flex-shrink: 0; margin-top: 1px; }
        .flash.sukses { background: var(--ok-bg); color: var(--ok-text); border-color: var(--ok-border); }
        .flash.sukses .material-symbols-outlined { color: var(--primary); }
        .field { margin-bottom: 20px; }
        label { display: block; font-size: 14px; font-weight: 500; color: var(--text); margin-bottom: 6px; }
        input { width: 100%; height: 40px; padding: 0 14px; border: 1px solid var(--input-border); border-radius: 10px; font: inherit; font-size: 14px; background: var(--input-bg); color: var(--text); outline: none; transition: border-color 150ms ease, box-shadow 150ms ease; }
        input::placeholder { color: var(--placeholder); }
        input:focus { border-color: var(--primary-container); box-shadow: 0 0 0 3px var(--focus-ring); }
        input[aria-invalid="true"] { border-color: var(--error-strong); }
        input[aria-invalid="true"]:focus { border-color: var(--error-strong); box-shadow: 0 0 0 3px var(--error-ring); }
        .password-wrap { position: relative; }
        .password-wrap input { padding-right: 44px; }
        .tombol-sandi { position: absolute; top: 0; right: 0; width: 44px; height: 40px; display: inline-flex; align-items: center; justify-content: center; padding: 0; border: 0; border-radius: 0 10px 10px 0; background: transparent; color: var(--muted); cursor: pointer; transition: background-color 150ms ease, color 150ms ease; }
        .tombol-sandi:hover { background: var(--surface-alt); color: var(--text); }
        .tombol-sandi:focus-visible { outline: 2px solid var(--primary-container); outline-offset: -2px; }
        .tombol-sandi .material-symbols-outlined { font-size: 20px; }
        .err { display: flex; align-items: flex-start; gap: 6px; margin: 6px 0 0; color: var(--error-strong); font-size: 13px; line-height: 18px; }
        .err .material-symbols-outlined { font-size: 16px; flex-shrink: 0; margin-top: 1px; }
        .actions { display: flex; flex-direction: column; gap: 12px; margin-top: 8px; }
        @media (min-width: 640px) { .actions { flex-direction: row-reverse; } }
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; min-height: 40px; padding: 10px 16px; border-radius: 10px; border: 0; background: var(--primary-container); color: #ffffff; font: inherit; font-size: 14px; font-weight: 600; cursor: pointer; text-decoration: none; transition: background-color 150ms ease, transform 150ms ease; }
        .btn:hover { background: var(--primary-hover); }
        .btn:active { transform: scale(0.99); }
        .btn:focus-visible { outline: 2px solid var(--primary-container); outline-offset: 2px; }
        .btn .material-symbols-outlined { font-size: 18px; }
        .btn.masuk { flex: 1; }
        .btn.ghost { background: transparent; color: var(--muted); border: 1px solid transparent; font-weight: 500; }
        .btn.ghost:hover { background: var(--surface-alt); color: var(--text); }
        .btn.ghost:active { transform: none; }
        .info { display: flex; align-items: flex-start; gap: 8px; margin-top: 20px; padding-top: 20px; border-top: 1px solid var(--border); font-size: 13px; line-height: 18px; color: var(--muted); }
        .info .material-symbols-outlined { font-size: 16px; color: var(--primary); flex-shrink: 0; margin-top: 1px; }
        .info code { padding: 1px 6px; border-radius: 6px; background: var(--surface-chip); color: var(--text); font-size: 11px; font-family: inherit; font-weight: 600; }
        @media (prefers-reduced-motion: reduce) {
            * { transition-duration: 0.01ms !important; }
            .btn:active { transform: none; }
        }
    </style>
</head>
<body>
<main class="wrap">
    <div class="brand-posisi">
        <a class="brand" href="{{ route('home') }}">
            <span class="brand-ikon"><span class="material-symbols-outlined" aria-hidden="true">apartment</span></span>
            <span>{{ config('app.name', 'CampusSpace') }}</span>
        </a>
    </div>

    <section class="card">
        <header class="kepala">
            <h1>Login Pengelola Fasilitas</h1>
            <p class="sub">Gunakan akun yang terdaftar di basis data CampusSpace untuk mengakses form tambah fasilitas.</p>
        </header>

        @if ($flash !== null && $flash['pesan'] !== '')
            <div class="flash {{ $flash['tipe'] === 'sukses' ? 'sukses' : 'galat' }}" role="{{ $flash['tipe'] === 'sukses' ? 'status' : 'alert' }}">
                <span class="material-symbols-outlined" aria-hidden="true">{{ $flash['tipe'] === 'sukses' ? 'check_circle' : 'error' }}</span>
                <span>{!! amankanTeks($flash['pesan']) !!}</span>
            </div>
        @endif

        <form method="post" action="{{ route('pertemuan10.login.proses') }}">
            <input type="hidden" name="_token" value="{{ csrf_token() }}">
            <input type="hidden" name="csrf_token_p10" value="{!! amankanTeks($csrfTokenP10) !!}">

            <div class="field">
                <label for="email">Email Terdaftar</label>
                <input type="email" id="email" name="email" value="{!! amankanTeks((string) ($lama['email'] ?? '')) !!}" placeholder="admin@campusspace.test" autocomplete="email" aria-invalid="{{ isset($galat['email']) ? 'true' : 'false' }}" @if (isset($galat['email'])) aria-describedby="email-error" @endif required>
                @if (isset($galat['email']))
                    <p class="err" id="email-error"><span class="material-symbols-outlined" aria-hidden="true">info</span><span>{!! amankanTeks($galat['email']) !!}</span></p>
                @endif
            </div>

            <div class="field">
                <label for="password">Kata Sandi</label>
                <div class="password-wrap">
                    <input type="password" id="password" name="password" placeholder="Masukkan kata sandi" autocomplete="current-password" aria-invalid="{{ isset($galat['password']) ? 'true' : 'false' }}" @if (isset($galat['password'])) aria-describedby="password-error" @endif required>
                    <button class="tombol-sandi" type="button" id="toggle-password" aria-controls="password" aria-label="Tampilkan kata sandi">
                        <span class="material-symbols-outlined" aria-hidden="true" id="toggle-icon">visibility</span>
                    </button>
                </div>
                @if (isset($galat['password']))
                    <p class="err" id="password-error"><span class="material-symbols-outlined" aria-hidden="true">info</span><span>{!! amankanTeks($galat['password']) !!}</span></p>
                @endif
            </div>

            <div class="actions">
                <button class="btn masuk" type="submit">Masuk</button>
                <a class="btn ghost" href="{{ route('pertemuan10.katalog') }}"><span class="material-symbols-outlined" aria-hidden="true">arrow_back</span><span>Kembali ke Daftar</span></a>
            </div>
        </form>

        <div class="info">
            <span class="material-symbols-outlined" aria-hidden="true">shield</span>
            <span>Autentikasi memverifikasi hash kata sandi dari tabel <code>users</code> menggunakan <code>password_verify()</code>, meregenerasi ID sesi dengan <code>session_regenerate_id(true)</code>, dan dilindungi token CSRF.</span>
        </div>
    </section>
</main>

<script>
    (function () {
        var tombolSandi = document.getElementById('toggle-password');
        var inputSandi = document.getElementById('password');
        var ikonSandi = document.getElementById('toggle-icon');

        if (tombolSandi && inputSandi && ikonSandi) {
            tombolSandi.addEventListener('click', function () {
                var tampil = inputSandi.type === 'password';
                inputSandi.type = tampil ? 'text' : 'password';
                ikonSandi.textContent = tampil ? 'visibility_off' : 'visibility';
                tombolSandi.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                inputSandi.focus();
            });
        }
    })();
</script>
</body>
</html>
