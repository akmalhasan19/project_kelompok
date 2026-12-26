<?php

declare(strict_types=1);

/**
 * Fungsi buatan sendiri untuk halaman Ringkasan Fasilitas (Pertemuan 10).
 */

/**
 * Mengamankan teks sebelum dicetak ke HTML (mencegah XSS).
 */
function amankanTeks(string $teks): string
{
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}

/**
 * Membaca dan membersihkan parameter pencarian dari $_GET.
 *
 * Operator ?? memberi nilai bawaan saat parameter tidak dikirim, sedangkan
 * htmlspecialchars() dipakai untuk setiap data teks.
 *
 * @param  array<string, mixed>  $get  Biasanya isi $_GET.
 * @return array{q: string, tipe: string, status: string, urut: string, kapasitas_min: int, durasi: int}
 */
function ambilParameterPencarian(array $get): array
{
    $teks = static fn (string $kunci, string $bawaan = ''): string => is_string($get[$kunci] ?? null)
        ? trim($get[$kunci])
        : $bawaan;

    $tipeValid = ['Ruang Kelas', 'Laboratorium', 'Aula', 'Lapangan'];
    $statusValid = ['tersedia', 'dipakai', 'perawatan'];
    $urutValid = ['nama', 'kapasitas', 'tarif'];
    $tipe = $teks('tipe');
    $status = $teks('status');
    $urut = $teks('urut', 'nama');
    $kapasitasMentah = $teks('kapasitas_min', '0');
    $durasiMentah = $teks('durasi', '2');

    return [
        'q' => mb_substr($teks('q'), 0, 60),
        'tipe' => in_array($tipe, $tipeValid, true) ? $tipe : '',
        'status' => in_array($status, $statusValid, true) ? $status : '',
        'urut' => in_array($urut, $urutValid, true) ? $urut : 'nama',
        'kapasitas_min' => ctype_digit($kapasitasMentah) ? (int) $kapasitasMentah : 0,
        'durasi' => min(8, max(1, ctype_digit($durasiMentah) ? (int) $durasiMentah : 2)),
    ];
}

/**
 * Menyaring data fasilitas berdasarkan kata kunci, tipe, status, dan kapasitas minimum.
 *
 * @param  array<int, array<string, mixed>>  $dataFasilitas
 * @return array<int, array<string, mixed>>
 */
function filterFasilitas(
    array $dataFasilitas,
    string $kataKunci = '',
    string $tipe = '',
    string $status = '',
    int $kapasitasMin = 0,
): array {
    $hasil = array_filter($dataFasilitas, function (array $fasilitas) use ($kataKunci, $tipe, $status, $kapasitasMin): bool {
        if ($kataKunci !== '') {
            $teksCari = mb_strtolower($fasilitas['nama'].' '.$fasilitas['kode']);

            if (! str_contains($teksCari, mb_strtolower($kataKunci))) {
                return false;
            }
        }

        if ($tipe !== '' && $fasilitas['tipe'] !== $tipe) {
            return false;
        }

        if ($status !== '' && $fasilitas['status'] !== $status) {
            return false;
        }

        return $fasilitas['kapasitas'] >= $kapasitasMin;
    });

    return array_values($hasil);
}

/**
 * Mengurutkan data fasilitas sesuai pilihan pengguna.
 *
 * @param  array<int, array<string, mixed>>  $dataFasilitas
 * @return array<int, array<string, mixed>>
 */
function urutkanFasilitas(array $dataFasilitas, string $urutan = 'nama'): array
{
    switch ($urutan) {
        case 'kapasitas':
            usort($dataFasilitas, fn (array $a, array $b): int => $b['kapasitas'] <=> $a['kapasitas']);
            break;
        case 'tarif':
            usort($dataFasilitas, fn (array $a, array $b): int => $a['tarif_per_jam'] <=> $b['tarif_per_jam']);
            break;
        default:
            usort($dataFasilitas, fn (array $a, array $b): int => strcmp($a['nama'], $b['nama']));
    }

    return $dataFasilitas;
}

/**
 * Menghitung total biaya sewa fasilitas untuk durasi tertentu.
 */
function hitungBiayaSewa(int $tarifPerJam, int $durasiJam = 1): int
{
    return $tarifPerJam * max(1, $durasiJam);
}

/**
 * Mengubah angka menjadi format rupiah, misalnya 150000 menjadi "Rp 150.000".
 */
function formatRupiah(int $nilai): string
{
    return 'Rp '.number_format($nilai, 0, ',', '.');
}

/**
 * Menentukan kategori ukuran fasilitas dari kapasitasnya.
 */
function tentukanKategoriKapasitas(int $kapasitas): string
{
    if ($kapasitas >= 100) {
        return 'Besar';
    } elseif ($kapasitas >= 30) {
        return 'Sedang';
    }

    return 'Kecil';
}

/**
 * Mengubah kode status menjadi label yang mudah dibaca.
 */
function labelStatus(string $status): string
{
    return match ($status) {
        'tersedia' => 'Tersedia',
        'dipakai' => 'Sedang dipakai',
        'perawatan' => 'Dalam perawatan',
        default => 'Tidak diketahui',
    };
}

/**
 * Membuat daftar simulasi biaya sewa dari 1 jam hingga batas jam yang diminta.
 *
 * @return array<int, array{jam: int, biaya: int}>
 */
function bangunSimulasiBiaya(int $tarifPerJam, int $maksimalJam = 4): array
{
    $simulasi = [];
    $jam = 1;

    while ($jam <= $maksimalJam) {
        $simulasi[] = ['jam' => $jam, 'biaya' => hitungBiayaSewa($tarifPerJam, $jam)];
        $jam++;
    }

    return $simulasi;
}

/**
 * Merangkum statistik fasilitas memakai fungsi bawaan array.
 *
 * @param  array<int, array<string, mixed>>  $dataFasilitas
 * @return array{jumlah: int, total_kapasitas: int, kapasitas_rata_rata: int, rata_rata_tarif: int, tarif_termurah: int, jumlah_tersedia: int, persentase_tersedia: int, daftar_tipe: array<int, string>}
 */
function ringkasStatistik(array $dataFasilitas): array
{
    if ($dataFasilitas === []) {
        return [
            'jumlah' => 0,
            'total_kapasitas' => 0,
            'kapasitas_rata_rata' => 0,
            'rata_rata_tarif' => 0,
            'tarif_termurah' => 0,
            'jumlah_tersedia' => 0,
            'persentase_tersedia' => 0,
            'daftar_tipe' => [],
        ];
    }

    $kolomTarif = array_map(static fn (array $f): int => (int) ($f['tarif_per_jam'] ?? 0), $dataFasilitas);
    $kolomKapasitas = array_map(static fn (array $f): int => (int) ($f['kapasitas'] ?? 0), $dataFasilitas);
    $jumlah = count($dataFasilitas);
    $jumlahTersedia = count(array_filter(
        $dataFasilitas,
        static fn (array $f): bool => ($f['status'] ?? '') === 'tersedia',
    ));

    return [
        'jumlah' => $jumlah,
        'total_kapasitas' => array_sum($kolomKapasitas),
        'kapasitas_rata_rata' => (int) round(array_sum($kolomKapasitas) / $jumlah),
        'rata_rata_tarif' => (int) round(array_sum($kolomTarif) / $jumlah),
        'tarif_termurah' => min($kolomTarif),
        'jumlah_tersedia' => $jumlahTersedia,
        'persentase_tersedia' => (int) round(($jumlahTersedia / $jumlah) * 100),
        'daftar_tipe' => array_values(array_unique(array_map(
            static fn (array $f): string => (string) ($f['tipe'] ?? ''),
            $dataFasilitas,
        ))),
    ];
}
