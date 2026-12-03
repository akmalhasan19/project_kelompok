<!DOCTYPE html>
<html lang="id" data-tema="{{ $tema }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Modul Pertemuan 10 — {{ config('app.name', 'CampusSpace') }}</title>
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
        .wrap { max-width: 460px; margin: 48px auto; padding: 0 20px; }
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 24px; }
        h1 { margin: 0 0 6px; font-size: 22px; }
        .sub { margin: 0 0 18px; color: var(--muted); font-size: 14px; }
        .flash { padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; background: #FEE2E2; color: #991B1B; border: 1px solid #FCA5A5; }
        .flash.sukses { background: #DCFCE7; color: #166534; border-color: #86EFAC; }
        .field { margin-bottom: 14px; }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px; }
        input { width: 100%; padding: 10px 12px; border: 1px solid var(--input-border); border-radius: 8px; font: inherit; background: var(--input-bg); color: var(--text); }
        .err { color: var(--danger); font-size: 12.5px; margin-top: 4px; }
        .actions { display: flex; gap: 10px; align-items: center; margin-top: 18px; }
        .btn { padding: 10px 16px; border-radius: 8px; border: 0; background: var(--primary); color: #fff; font: inherit; font-weight: 600; cursor: pointer; text-decoration: none; }
        [data-tema="gelap"] .btn { color: #0F172A; }
        .btn:hover { background: var(--primary-dark); }
        .btn.ghost { background: transparent; color: var(--muted); border: 1px solid var(--border); }
        .info { margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--border); font-size: 12.5px; color: var(--muted); }
    </style>
</head>
<body>
<main class="wrap">
    <section class="card">
        <h1>Login Pengelola Fasilitas</h1>
        <p class="sub">Gunakan akun yang terdaftar di basis data CampusSpace untuk mengakses form tambah fasilitas.</p>

        @if ($flash !== null && $flash['pesan'] !== '')
            <div class="flash {{ $flash['tipe'] === 'sukses' ? 'sukses' : '' }}">
                {!! amankanTeks($flash['pesan']) !!}
            </div>
        @endif

        <form method="post" action="{{ route('pertemuan10.login.proses') }}">
            <input type="hidden" name="_token" value="{{ csrf_token() }}">
            <input type="hidden" name="csrf_token_p10" value="{!! amankanTeks($csrfTokenP10) !!}">

            <div class="field">
                <label for="email">Email Terdaftar</label>
                <input type="email" id="email" name="email" value="{!! amankanTeks((string) ($lama['email'] ?? '')) !!}" placeholder="admin@campusspace.test" required>
                @if (isset($galat['email']))
                    <div class="err">{!! amankanTeks($galat['email']) !!}</div>
                @endif
            </div>

            <div class="field">
                <label for="password">Kata Sandi</label>
                <input type="password" id="password" name="password" placeholder="Masukkan kata sandi" required>
                @if (isset($galat['password']))
                    <div class="err">{!! amankanTeks($galat['password']) !!}</div>
                @endif
            </div>

            <div class="actions">
                <button class="btn" type="submit">Masuk</button>
                <a class="btn ghost" href="{{ route('pertemuan10.katalog') }}">Kembali ke Daftar</a>
            </div>
        </form>

        <div class="info">
            Autentikasi memverifikasi hash kata sandi dari tabel <code>users</code> menggunakan <code>password_verify()</code>, meregenerasi ID sesi dengan <code>session_regenerate_id(true)</code>, dan dilindungi token CSRF.
        </div>
    </section>
</main>
</body>
</html>
