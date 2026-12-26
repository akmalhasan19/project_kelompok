<?php

declare(strict_types=1);

/**
 * Daftar pilihan tetap untuk form tambah fasilitas.
 *
 * @return array<int, string>
 */
function daftarTipeTersedia(): array
{
    return ['Ruang Kelas', 'Laboratorium', 'Aula', 'Lapangan'];
}

/**
 * @return array<int, string>
 */
function daftarGedungTersedia(): array
{
    return ['Gedung A', 'Gedung B', 'Gedung C', 'Gedung D'];
}

/**
 * @return array<int, string>
 */
function daftarStatusTersedia(): array
{
    return ['tersedia', 'dipakai', 'perawatan'];
}

/**
 * @return array<int, string>
 */
function daftarPerlengkapanTersedia(): array
{
    return ['Proyektor', 'AC', 'Wi-Fi', 'Papan Tulis', 'Sound System'];
}

/**
 * Mengambil data fasilitas dari $_SESSION; jika belum ada, inisialisasi dari data awal.
 *
 * @return array<int, array<string, mixed>>
 */
function ambilDataFasilitasSession(): array
{
    mulaiSessionNative();

    if (! isset($_SESSION['p10_fasilitas']) || ! is_array($_SESSION['p10_fasilitas'])) {
        $_SESSION['p10_fasilitas'] = array_map(
            static function (array $item): array {
                $item['perlengkapan'] = ['AC', 'Papan Tulis'];

                return $item;
            },
            ambilDataFasilitas(),
        );
    }

    return $_SESSION['p10_fasilitas'];
}

/**
 * Menambahkan satu fasilitas baru ke daftar $_SESSION.
 *
 * @param  array<string, mixed>  $fasilitasBaru
 */
function tambahFasilitasSession(array $fasilitasBaru): void
{
    $daftar = ambilDataFasilitasSession();
    $daftar[] = $fasilitasBaru;
    $_SESSION['p10_fasilitas'] = $daftar;
}

/**
 * Mengembalikan data fasilitas di $_SESSION ke 12 data awal.
 */
function resetDataFasilitasSession(): void
{
    mulaiSessionNative();
    unset($_SESSION['p10_fasilitas']);
    ambilDataFasilitasSession();
}

/**
 * Ambil satu field POST sebagai teks; nilai non-skalar (array/objek) dianggap kosong.
 *
 * @param  array<string, mixed>  $post
 */
function ambilTeksForm(array $post, string $kunci): string
{
    $nilai = $post[$kunci] ?? '';

    return is_scalar($nilai) ? trim((string) $nilai) : '';
}

/**
 * Memvalidasi input form POST tambah fasilitas (>= 3 aturan, galat per field, sticky form).
 *
 * @param  array<string, mixed>  $post
 * @param  array<int, array<string, mixed>>  $dataSaatIni
 * @return array{valid: bool, data: array<string, mixed>, galat: array<string, string>, lama: array<string, mixed>}
 */
function validasiInputFasilitas(array $post, array $dataSaatIni = []): array
{
    $kode = strtoupper(ambilTeksForm($post, 'kode'));
    $nama = ambilTeksForm($post, 'nama');
    $tipe = ambilTeksForm($post, 'tipe');
    $gedung = ambilTeksForm($post, 'gedung');
    $kapasitasMentah = ambilTeksForm($post, 'kapasitas');
    $tarifMentah = ambilTeksForm($post, 'tarif_per_jam');
    $perluApproval = ambilTeksForm($post, 'perlu_approval');
    $status = ambilTeksForm($post, 'status');
    $perlengkapanMentah = $post['perlengkapan'] ?? [];

    $perlengkapan = is_array($perlengkapanMentah)
        ? array_values(array_unique(array_filter(
            array_map(
                static fn ($v): string => is_scalar($v) ? trim((string) $v) : '',
                $perlengkapanMentah,
            ),
            static fn (string $v): bool => $v !== '',
        )))
        : [];

    $galat = [];

    // Aturan 1 & 2: Wajib diisi, panjang & format kode, serta cek duplikasi kode
    if ($kode === '') {
        $galat['kode'] = 'Kode fasilitas wajib diisi.';
    } elseif (! preg_match('/^[A-Z0-9-]{3,15}$/', $kode)) {
        $galat['kode'] = 'Kode harus 3–15 karakter (huruf, angka, atau tanda hubung).';
    } else {
        $kodeTerdaftar = array_map(
            static fn (array $item): string => strtoupper((string) ($item['kode'] ?? '')),
            $dataSaatIni,
        );
        if (in_array($kode, $kodeTerdaftar, true)) {
            $galat['kode'] = 'Kode fasilitas sudah terdaftar di daftar.';
        }
    }

    // Aturan 1 & 2: Wajib diisi, panjang 3-100, dan tidak duplikat di gedung yang sama
    if ($nama === '') {
        $galat['nama'] = 'Nama fasilitas wajib diisi.';
    } elseif (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
        $galat['nama'] = 'Nama fasilitas harus antara 3 hingga 100 karakter.';
    } else {
        $namaKembar = array_filter(
            $dataSaatIni,
            static fn (array $item): bool => mb_strtolower(trim((string) ($item['nama'] ?? ''))) === mb_strtolower($nama)
                && trim((string) ($item['gedung'] ?? '')) === $gedung,
        );
        if ($namaKembar !== []) {
            $galat['nama'] = 'Nama fasilitas sudah dipakai di gedung yang sama.';
        }
    }

    // Aturan 4: Whitelist pilihan select & radio
    if (! in_array($tipe, daftarTipeTersedia(), true)) {
        $galat['tipe'] = 'Pilih tipe fasilitas yang valid.';
    }

    if (! in_array($gedung, daftarGedungTersedia(), true)) {
        $galat['gedung'] = 'Pilih gedung yang valid.';
    }

    // Aturan 3: Validasi tipe dan rentang numerik kapasitas
    if ($kapasitasMentah === '' || ! ctype_digit($kapasitasMentah)) {
        $galat['kapasitas'] = 'Kapasitas harus berupa bilangan bulat positif.';
    } else {
        $kapasitas = (int) $kapasitasMentah;
        if ($kapasitas < 1 || $kapasitas > 1000) {
            $galat['kapasitas'] = 'Kapasitas harus bernilai antara 1 hingga 1.000 orang.';
        }
    }

    // Aturan 3: Validasi tipe dan rentang numerik tarif
    if ($tarifMentah === '' || ! ctype_digit($tarifMentah)) {
        $galat['tarif_per_jam'] = 'Tarif per jam harus berupa bilangan bulat (0 atau lebih).';
    } else {
        $tarif = (int) $tarifMentah;
        if ($tarif < 0 || $tarif > 10000000) {
            $galat['tarif_per_jam'] = 'Tarif per jam maksimal Rp 10.000.000.';
        }
    }

    if (! in_array($perluApproval, ['0', '1'], true)) {
        $galat['perlu_approval'] = 'Pilih kebijakan approval yang valid.';
    }

    if (! in_array($status, daftarStatusTersedia(), true)) {
        $galat['status'] = 'Pilih status fasilitas yang valid.';
    }

    // Aturan 5: Validasi checkbox array perlengkapan[]
    $perlengkapanValid = array_values(array_intersect($perlengkapan, daftarPerlengkapanTersedia()));
    if ($perlengkapan === []) {
        $galat['perlengkapan'] = 'Pilih minimal 1 perlengkapan fasilitas.';
    } elseif (count($perlengkapanValid) !== count($perlengkapan)) {
        $galat['perlengkapan'] = 'Terdapat pilihan perlengkapan yang tidak valid.';
    }

    $lama = [
        'kode' => $kode,
        'nama' => $nama,
        'tipe' => $tipe,
        'gedung' => $gedung,
        'kapasitas' => $kapasitasMentah,
        'tarif_per_jam' => $tarifMentah,
        'perlu_approval' => $perluApproval,
        'status' => $status,
        'perlengkapan' => $perlengkapan,
    ];

    $dataBersih = $galat === [] ? [
        'kode' => $kode,
        'nama' => $nama,
        'tipe' => $tipe,
        'gedung' => $gedung,
        'kapasitas' => (int) $kapasitasMentah,
        'tarif_per_jam' => (int) $tarifMentah,
        'perlu_approval' => $perluApproval === '1',
        'status' => $status,
        'perlengkapan' => $perlengkapanValid,
    ] : [];

    return [
        'valid' => $galat === [],
        'data' => $dataBersih,
        'galat' => $galat,
        'lama' => $lama,
    ];
}
