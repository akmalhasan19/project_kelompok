<?php

afterEach(function () {
    $_GET = [];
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
