<?php

use App\Models\User;

beforeEach(function () {
    $_GET = [];
    $_POST = [];
    $_SESSION = [];
    $_COOKIE = [];
});

afterEach(function () {
    $_GET = [];
    $_POST = [];
    $_SESSION = [];
    $_COOKIE = [];
});

test('the logic page lists all twelve facilities when no filter is given', function () {
    $response = $this->get('/pertemuan10');

    $response->assertOk()
        ->assertSee('Ringkasan Fasilitas Kampus')
        ->assertSee('Ruang Kelas A-201')
        ->assertSee('Aula Serbaguna')
        ->assertSee('12 dari 12');
});

test('the logic page filters by keyword, type, status and minimum capacity from $_GET', function () {
    $_GET = ['q' => 'lab', 'tipe' => 'Laboratorium', 'status' => 'tersedia', 'kapasitas_min' => '30'];

    $this->get('/pertemuan10')
        ->assertOk()
        ->assertSee('Lab Komputer A')
        ->assertSee('Laboratorium Fisika Dasar')
        ->assertDontSee('Lab Multimedia')
        ->assertDontSee('Laboratorium Jaringan')
        ->assertDontSee('Aula Serbaguna');
});

test('the logic page shows different results for two different $_GET values', function () {
    $_GET = ['tipe' => 'Aula'];
    $aula = $this->get('/pertemuan10');

    $_GET = ['tipe' => 'Lapangan'];
    $lapangan = $this->get('/pertemuan10');

    $aula->assertSee('Aula Seminar Mini')->assertDontSee('Lapangan Futsal');
    $lapangan->assertSee('Lapangan Futsal')->assertDontSee('Aula Seminar Mini');
});

test('the logic page shows an empty state when nothing matches', function () {
    $_GET = ['q' => 'tidak-ada-fasilitas-ini'];

    $this->get('/pertemuan10')
        ->assertOk()
        ->assertSee('Tidak ada fasilitas yang cocok');
});

test('the logic page escapes dangerous text from $_GET', function () {
    $_GET = ['q' => '<script>alert("xss")</script>'];

    $this->get('/pertemuan10')
        ->assertOk()
        ->assertSee('&lt;script&gt;', false)
        ->assertDontSee('<script>alert("xss")</script>', false);
});

test('the logic page falls back to safe defaults for invalid numeric and sort input', function () {
    $_GET = ['kapasitas_min' => 'abc', 'durasi' => '999', 'urut' => 'drop table'];

    $this->get('/pertemuan10')
        ->assertOk()
        ->assertSee('12 dari 12')
        ->assertSee('Biaya 8 jam');
});

test('the logic page sorts facilities by capacity from largest to smallest', function () {
    $_GET = ['urut' => 'kapasitas'];

    $this->get('/pertemuan10')
        ->assertOk()
        ->assertSeeInOrder(['Aula Serbaguna', 'Aula Seminar Mini', 'Ruang Kelas A-201']);
});

test('helper functions compute rental cost, category and status label', function () {
    require_once app_path('Support/Pertemuan10/fungsi_katalog.php');

    expect(hitungBiayaSewa(50000, 3))->toBe(150000)
        ->and(hitungBiayaSewa(50000))->toBe(50000)
        ->and(formatRupiah(1500000))->toBe('Rp 1.500.000')
        ->and(tentukanKategoriKapasitas(300))->toBe('Besar')
        ->and(tentukanKategoriKapasitas(30))->toBe('Sedang')
        ->and(tentukanKategoriKapasitas(16))->toBe('Kecil')
        ->and(labelStatus('perawatan'))->toBe('Dalam perawatan')
        ->and(labelStatus('xyz'))->toBe('Tidak diketahui')
        ->and(bangunSimulasiBiaya(100000, 3))->toBe([
            ['jam' => 1, 'biaya' => 100000],
            ['jam' => 2, 'biaya' => 200000],
            ['jam' => 3, 'biaya' => 300000],
        ])
        ->and(ringkasStatistik([])['jumlah'])->toBe(0);
});

test('protected add facility page redirects guest to login with flash message', function () {
    $this->get('/pertemuan10/tambah')
        ->assertRedirect('/pertemuan10/login');

    $this->get('/pertemuan10/login')
        ->assertOk()
        ->assertSee('Silakan login terlebih dahulu');
});

test('login validates database user with password_verify, csrf, and supports logout', function () {
    $user = User::factory()->create([
        'name' => 'Operator Kampus',
        'email' => 'operator@campusspace.test',
        'password' => 'rahasia123',
    ]);

    // Buka halaman login untuk mendapatkan token CSRF di $_SESSION
    $this->get('/pertemuan10/login')->assertOk();
    $csrf = $_SESSION['p10_csrf_token'];

    // Skenario gagal: token CSRF salah
    $this->post('/pertemuan10/login', [
        'csrf_token_p10' => 'token-palsu',
        'email' => $user->email,
        'password' => 'rahasia123',
    ])->assertRedirect('/pertemuan10/login');
    expect($_SESSION['p10_user'] ?? null)->toBeNull();

    // Skenario gagal: kata sandi salah (sticky email)
    $this->post('/pertemuan10/login', [
        'csrf_token_p10' => $csrf,
        'email' => $user->email,
        'password' => 'salah',
    ])->assertRedirect('/pertemuan10/login');

    $this->get('/pertemuan10/login')
        ->assertOk()
        ->assertSee('operator@campusspace.test')
        ->assertSee('Email atau kata sandi tidak cocok');

    // Skenario berhasil
    $this->post('/pertemuan10/login', [
        'csrf_token_p10' => $_SESSION['p10_csrf_token'],
        'email' => $user->email,
        'password' => 'rahasia123',
    ])->assertRedirect('/pertemuan10');

    expect($_SESSION['p10_user']['email'])->toBe('operator@campusspace.test');

    // Logout
    $this->post('/pertemuan10/logout', [
        'csrf_token_p10' => $_SESSION['p10_csrf_token'],
    ])->assertRedirect('/pertemuan10');

    expect($_SESSION['p10_user'] ?? null)->toBeNull();
});

test('add facility validates server rules, preserves sticky input, and saves to session via PRG', function () {
    $user = User::factory()->create([
        'email' => 'admin@campusspace.test',
        'password' => 'password',
    ]);

    $this->get('/pertemuan10/login')->assertOk();
    $this->post('/pertemuan10/login', [
        'csrf_token_p10' => $_SESSION['p10_csrf_token'],
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect('/pertemuan10');

    // Input salah: kode terlalu pendek, kapasitas 0, perlengkapan kosong
    $this->post('/pertemuan10/tambah', [
        'csrf_token_p10' => $_SESSION['p10_csrf_token'],
        'kode' => 'X',
        'nama' => 'Ruang Uji Coba',
        'tipe' => 'Ruang Kelas',
        'gedung' => 'Gedung D',
        'kapasitas' => '0',
        'tarif_per_jam' => '100000',
        'perlu_approval' => '1',
        'status' => 'tersedia',
        'perlengkapan' => [],
    ])->assertRedirect('/pertemuan10/tambah');

    // Sticky form & galat per field tampil
    $this->get('/pertemuan10/tambah')
        ->assertOk()
        ->assertSee('Ruang Uji Coba')
        ->assertSee('Kode harus 3')
        ->assertSee('Kapasitas harus bernilai antara 1 hingga 1.000 orang')
        ->assertSee('Pilih minimal 1 perlengkapan fasilitas');

    // Input benar dengan checkbox array & karakter XSS untuk uji htmlspecialchars
    $this->post('/pertemuan10/tambah', [
        'csrf_token_p10' => $_SESSION['p10_csrf_token'],
        'kode' => 'D-101',
        'nama' => 'Ruang Seminar <b>D-101</b>',
        'tipe' => 'Aula',
        'gedung' => 'Gedung D',
        'kapasitas' => '80',
        'tarif_per_jam' => '250000',
        'perlu_approval' => '0',
        'status' => 'tersedia',
        'perlengkapan' => ['Proyektor', 'Wi-Fi', 'Sound System'],
    ])->assertRedirect('/pertemuan10');

    // Flash message muncul sekali, data baru masuk tabel (13 dari 13), XSS di-escape
    $this->get('/pertemuan10')
        ->assertOk()
        ->assertSee('berhasil ditambahkan ke session')
        ->assertSee('13 dari 13')
        ->assertSee('Ruang Seminar &lt;b&gt;D-101&lt;/b&gt;', false)
        ->assertDontSee('Ruang Seminar <b>D-101</b>', false)
        ->assertSee('Proyektor')
        ->assertSee('Sound System');

    // Flash message hilang pada muatan GET berikutnya (PRG)
    $this->get('/pertemuan10')
        ->assertOk()
        ->assertDontSee('berhasil ditambahkan ke session');

    // Filter GET memakai fungsi modul logika tetap menemukan data baru dari session
    $_GET = ['q' => 'D-101', 'tipe' => 'Aula'];
    $this->get('/pertemuan10')
        ->assertOk()
        ->assertSee('1 dari 13')
        ->assertSee('D-101');
});

test('add facility page sends existing rooms as autocomplete suggestions', function () {
    $user = User::factory()->create([
        'email' => 'petugas@campusspace.test',
        'password' => 'password',
    ]);

    $this->get('/pertemuan10/login')->assertOk();
    $this->post('/pertemuan10/login', [
        'csrf_token_p10' => $_SESSION['p10_csrf_token'],
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect('/pertemuan10');

    $this->get('/pertemuan10/tambah')
        ->assertOk()
        ->assertSee('data-autocomplete="kode"', false)
        ->assertSee('data-autocomplete="nama"', false)
        ->assertSee('data-pilihan="tipe"', false)
        ->assertSee('data-pilihan="gedung"', false)
        ->assertSee('data-pilihan="status"', false)
        ->assertSee('"kode":"A-201"', false)
        ->assertSee('"nama":"Ruang Kelas A-201"', false)
        ->assertSee('"nilai":"tersedia","label":"Tersedia"', false);
});

test('pertemuan10 pages load the shared external stylesheet', function () {
    $stylesheet = file_get_contents(public_path('css/pertemuan10.css'));

    expect($stylesheet)->toContain('[data-tema="gelap"]')
        ->and($stylesheet)->toContain('.material-symbols-outlined')
        ->and($stylesheet)->toContain('--primary: #005d42');

    $this->get('/pertemuan10')
        ->assertOk()
        ->assertSee('css/pertemuan10.css', false)
        ->assertDontSee('--primary: #005d42', false);

    $this->get('/pertemuan10/login')
        ->assertOk()
        ->assertSee('css/pertemuan10.css', false)
        ->assertDontSee('--primary: #005d42', false);
});

test('pertemuan10 pages load subset icon font and speculation rules without unload handlers', function () {
    $this->get('/pertemuan10')
        ->assertOk()
        ->assertSee('icon_names=apartment,arrow_back,calculate,check_circle', false)
        ->assertSee('visibility,visibility_off', false)
        ->assertSee('type="speculationrules"', false)
        ->assertSee('"eagerness": "moderate"', false)
        ->assertSee('"href_matches": "/pertemuan10/tambah"', false)
        ->assertSee('"href_matches": "/pertemuan10/login"', false)
        ->assertDontSee('"href_matches": "/pertemuan10/logout"', false)
        ->assertDontSee('Material+Symbols+Outlined:wght,FILL@100..700', false)
        ->assertDontSee("addEventListener('unload'", false)
        ->assertDontSee("addEventListener('beforeunload'", false);

    $this->get('/pertemuan10/login')
        ->assertOk()
        ->assertSee('icon_names=apartment,arrow_back', false)
        ->assertSee('type="speculationrules"', false);

    $user = User::factory()->create([
        'email' => 'petugas-font@campusspace.test',
        'password' => 'password',
    ]);

    $this->get('/pertemuan10/login')->assertOk();
    $this->post('/pertemuan10/login', [
        'csrf_token_p10' => $_SESSION['p10_csrf_token'],
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect('/pertemuan10');

    $this->get('/pertemuan10/tambah')
        ->assertOk()
        ->assertSee('css/pertemuan10.css', false)
        ->assertSee('icon_names=apartment,arrow_back', false)
        ->assertSee('type="speculationrules"', false)
        ->assertDontSee("addEventListener('unload'", false);
});

test('katalog filter form stays a standard GET form enhanced for partial fetch swaps', function () {
    $this->get('/pertemuan10')
        ->assertOk()
        ->assertSee('method="get"', false)
        ->assertSee('data-p10-filter', false)
        ->assertSee('id="p10-statistik"', false)
        ->assertSee('id="p10-daftar"', false)
        ->assertSee('id="p10-simulasi"', false)
        ->assertSee("querySelector('[data-p10-filter]')", false)
        ->assertSee('history.replaceState', false)
        ->assertSee('formFilter.submit()', false);
});

test('theme preference cookie is stored with httponly and samesite and validated on read', function () {
    $this->get('/pertemuan10')->assertOk();
    $csrf = $_SESSION['p10_csrf_token'];

    $response = $this->post('/pertemuan10/preferensi', [
        'csrf_token_p10' => $csrf,
        'tema' => 'gelap',
    ]);

    $response->assertRedirect('/pertemuan10')
        ->assertPlainCookie('p10_tema', 'gelap');

    $_COOKIE['p10_tema'] = 'gelap';
    $this->get('/pertemuan10')
        ->assertOk()
        ->assertSee('data-tema="gelap"', false);

    // Nilai cookie tidak valid harus jatuh kembali ke 'terang'
    $_COOKIE['p10_tema'] = 'hacked-theme';
    $this->get('/pertemuan10')
        ->assertOk()
        ->assertSee('data-tema="terang"', false);
});

test('theme preference endpoint returns json and sets cookie without flash message for ajax requests', function () {
    $this->get('/pertemuan10')->assertOk();
    $csrf = $_SESSION['p10_csrf_token'];

    $response = $this->postJson('/pertemuan10/preferensi', [
        'csrf_token_p10' => $csrf,
        'tema' => 'gelap',
    ]);

    $response->assertOk()
        ->assertJson([
            'ok' => true,
            'tema' => 'gelap',
            'csrf_token_p10' => $csrf,
        ])
        ->assertPlainCookie('p10_tema', 'gelap');

    expect($_SESSION['p10_flash'] ?? null)->toBeNull();
});

test('theme preference json endpoint rejects invalid csrf token with 419 without setting cookie', function () {
    $this->get('/pertemuan10')->assertOk();

    $response = $this->postJson('/pertemuan10/preferensi', [
        'csrf_token_p10' => 'token-palsu',
        'tema' => 'gelap',
    ]);

    $response->assertStatus(419)
        ->assertJson([
            'ok' => false,
        ])
        ->assertCookieMissing('p10_tema');

    expect($_COOKIE['p10_tema'] ?? null)->toBeNull();
});

test('theme preference json endpoint rejects invalid theme value without setting cookie', function () {
    $this->get('/pertemuan10')->assertOk();
    $csrf = $_SESSION['p10_csrf_token'];

    $response = $this->postJson('/pertemuan10/preferensi', [
        'csrf_token_p10' => $csrf,
        'tema' => 'tema-tidak-valid',
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'ok' => false,
        ])
        ->assertCookieMissing('p10_tema');

    expect($_COOKIE['p10_tema'] ?? null)->toBeNull();
});

test('pertemuan10 pages render favicon.png as brand icon', function () {
    $this->get('/pertemuan10')
        ->assertOk()
        ->assertSee('class="brand-ikon-img"', false)
        ->assertSee('favicon.png', false);

    $this->get('/pertemuan10/login')
        ->assertOk()
        ->assertSee('class="brand-ikon-img"', false)
        ->assertSee('favicon.png', false);

    $user = User::factory()->create([
        'email' => 'petugas-brand@campusspace.test',
        'password' => 'password',
    ]);

    $this->post('/pertemuan10/login', [
        'csrf_token_p10' => $_SESSION['p10_csrf_token'],
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect('/pertemuan10');

    $this->get('/pertemuan10/tambah')
        ->assertOk()
        ->assertSee('class="brand-ikon-img"', false)
        ->assertSee('favicon.png', false);
});

test('add facility rejects duplicate name in the same building', function () {
    $user = User::factory()->create([
        'email' => 'admin-duplikat@campusspace.test',
        'password' => 'password',
    ]);

    $this->get('/pertemuan10/login')->assertOk();
    $this->post('/pertemuan10/login', [
        'csrf_token_p10' => $_SESSION['p10_csrf_token'],
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect('/pertemuan10');

    // "Ruang Kelas A-201" sudah ada di Gedung A (data_fasilitas.php)
    $this->post('/pertemuan10/tambah', [
        'csrf_token_p10' => $_SESSION['p10_csrf_token'],
        'kode' => 'Z-999',
        'nama' => 'Ruang Kelas A-201',
        'tipe' => 'Ruang Kelas',
        'gedung' => 'Gedung A',
        'kapasitas' => '40',
        'tarif_per_jam' => '50000',
        'perlu_approval' => '0',
        'status' => 'tersedia',
        'perlengkapan' => ['AC'],
    ])->assertRedirect('/pertemuan10/tambah');

    $this->get('/pertemuan10/tambah')
        ->assertOk()
        ->assertSee('Nama fasilitas sudah dipakai di gedung yang sama');

    // Nama sama di gedung berbeda tetap diterima
    $this->post('/pertemuan10/tambah', [
        'csrf_token_p10' => $_SESSION['p10_csrf_token'],
        'kode' => 'Z-998',
        'nama' => 'Ruang Kelas A-201',
        'tipe' => 'Ruang Kelas',
        'gedung' => 'Gedung D',
        'kapasitas' => '40',
        'tarif_per_jam' => '50000',
        'perlu_approval' => '0',
        'status' => 'tersedia',
        'perlengkapan' => ['AC'],
    ])->assertRedirect('/pertemuan10');
});

test('login locks out after five failed attempts within the window', function () {
    $user = User::factory()->create([
        'email' => 'kunci@campusspace.test',
        'password' => 'rahasia123',
    ]);

    $this->get('/pertemuan10/login')->assertOk();

    for ($i = 0; $i < 5; $i++) {
        $this->post('/pertemuan10/login', [
            'csrf_token_p10' => $_SESSION['p10_csrf_token'],
            'email' => $user->email,
            'password' => 'salah',
        ])->assertRedirect('/pertemuan10/login');
    }

    // Percobaan ke-6 dengan kata sandi benar tetap ditolak selama terkunci
    $this->post('/pertemuan10/login', [
        'csrf_token_p10' => $_SESSION['p10_csrf_token'],
        'email' => $user->email,
        'password' => 'rahasia123',
    ])->assertRedirect('/pertemuan10/login');

    $this->get('/pertemuan10/login')->assertSee('Terlalu banyak percobaan login');
    expect($_SESSION['p10_user'] ?? null)->toBeNull();

    // Simulasikan jendela waktu sudah lewat
    $_SESSION['p10_login_percobaan']['mulai'] = time() - 61;

    $this->post('/pertemuan10/login', [
        'csrf_token_p10' => $_SESSION['p10_csrf_token'],
        'email' => $user->email,
        'password' => 'rahasia123',
    ])->assertRedirect('/pertemuan10');

    expect($_SESSION['p10_user']['email'] ?? null)->toBe('kunci@campusspace.test');
});

test('statistics show availability percentage for all-available and empty results', function () {
    $_GET = ['status' => 'tersedia'];

    $this->get('/pertemuan10')
        ->assertOk()
        ->assertSee('(100%)');

    $_GET = ['q' => 'tidak-ada-yang-cocok-sama-sekali'];

    $this->get('/pertemuan10')
        ->assertOk()
        ->assertSee('(0%)');
});
