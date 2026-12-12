<!DOCTYPE html>
<html lang="id" data-tema="{{ $tema }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Modul Pertemuan 10 — {{ config('app.name', 'CampusSpace') }}</title>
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
            --placeholder: #6e7a73;
            --danger-border: #ffb4ab;
            --danger: #ba1a1a;
            --danger-ring: rgba(186, 26, 26, 0.18);
            --selection-bg: #97f5cc;
            --selection-text: #002115;
        }
        [data-tema="gelap"] {
            --placeholder: #bdc9c1;
            --danger-border: #ba1a1a;
            --danger: #ffb4ab;
            --danger-ring: rgba(255, 180, 171, 0.25);
            --selection-bg: #00513a;
            --selection-text: #97f5cc;
        }
        body {
            flex-direction: column;
            padding: 32px 24px;
        }
        @media (min-width: 640px) {
            body {
                padding: 40px 32px;
            }
        }
        ::selection {
            background: var(--selection-bg);
            color: var(--selection-text);
        }
        .wrap {
            width: 100%;
            max-width: 460px;
            margin: auto;
        }
        .brand:focus-visible {
            outline-offset: 3px;
            border-radius: 8px;
        }
        .brand-ikon {
            width: 36px;
            height: 36px;
        }
        .card {
            padding: 24px;
        }
        @media (min-width: 640px) {
            .card {
                padding: 32px;
            }
        }
        h1 {
            margin: 0 0 6px;
            font-size: 24px;
            line-height: 32px;
            letter-spacing: -0.01em;
        }
        .sub {
            margin: 0;
        }
        .flash {
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 20px;
            line-height: 20px;
            background: var(--danger-bg);
            color: var(--danger-text);
            border: 1px solid var(--danger-border);
        }
        .flash .material-symbols-outlined {
            font-size: 20px;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .field {
            margin-bottom: 20px;
        }
        label {
            display: block;
            font-size: 14px;
            font-weight: 500;
            color: var(--text);
            margin-bottom: 6px;
        }
        input {
            width: 100%;
            height: 40px;
            padding: 0 14px;
            border: 1px solid var(--input-border);
            border-radius: 10px;
            font: inherit;
            font-size: 14px;
            background: var(--input-bg);
            color: var(--text);
            outline: none;
            transition: border-color 150ms ease, box-shadow 150ms ease;
        }
        input::placeholder {
            color: var(--placeholder);
        }
        input:focus {
            border-color: var(--primary-container);
            box-shadow: 0 0 0 3px var(--focus-ring);
        }
        input[aria-invalid="true"] {
            border-color: var(--danger);
        }
        .password-wrap input {
            padding-right: 44px;
        }
        .tombol-sandi .material-symbols-outlined {
            font-size: 20px;
        }
        .err {
            align-items: flex-start;
            gap: 6px;
            margin: 6px 0 0;
        }
        .err .material-symbols-outlined {
            font-size: 16px;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .actions {
            flex-direction: column;
            margin-top: 8px;
        }
        @media (min-width: 640px) {
            .actions {
                flex-direction: row-reverse;
            }
        }
        .btn {
            min-height: 40px;
            padding: 10px 16px;
        }
        .btn:active {
            transform: scale(0.99);
        }
        .btn .material-symbols-outlined {
            font-size: 18px;
        }
        .btn.ghost {
            border: 1px solid transparent;
        }
        .info .material-symbols-outlined {
            font-size: 16px;
            color: var(--primary);
            flex-shrink: 0;
            margin-top: 1px;
        }
        .info code {
            padding: 1px 6px;
            border-radius: 6px;
            background: var(--surface-chip);
            color: var(--text);
            font-size: 11px;
            font-family: inherit;
            font-weight: 600;
        }
        @media (max-width: 639px) {
            body {
                padding: 24px 16px;
            }
            h1 {
                font-size: 22px;
                line-height: 30px;
            }
            input {
                font-size: 16px;
                height: 44px;
            }
            .btn {
                min-height: 44px;
            }
            .btn.masuk {
                flex: none;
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
<main class="wrap">
    <div class="brand-posisi">
        <a class="brand" href="{{ route('home') }}">
            <span class="brand-ikon"><img class="brand-ikon-img" src="{{ asset('favicon.png') }}?v=2" alt="" aria-hidden="true"></span>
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
