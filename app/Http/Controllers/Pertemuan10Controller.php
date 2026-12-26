<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

require_once app_path('Support/Pertemuan10/data_fasilitas.php');
require_once app_path('Support/Pertemuan10/fungsi_katalog.php');
require_once app_path('Support/Pertemuan10/fungsi_autentikasi.php');
require_once app_path('Support/Pertemuan10/fungsi_form.php');

class Pertemuan10Controller extends Controller
{
    /**
     * Halaman daftar fasilitas dengan filter GET, statistik, preferensi cookie, dan flash PRG.
     */
    public function katalog(Request $request): View
    {
        mulaiSessionNative();

        $parameter = ambilParameterPencarian($_GET !== [] ? $_GET : $request->query());
        $dataFasilitas = ambilDataFasilitasSession();

        $fasilitas = filterFasilitas(
            $dataFasilitas,
            $parameter['q'],
            $parameter['tipe'],
            $parameter['status'],
            $parameter['kapasitas_min'],
        );
        $fasilitas = urutkanFasilitas($fasilitas, $parameter['urut']);

        $statistik = ringkasStatistik($fasilitas);

        $namaTermurah = '';
        $simulasiBiaya = [];

        if ($fasilitas !== []) {
            $fasilitasTermurah = urutkanFasilitas($fasilitas, 'tarif')[0];
            $namaTermurah = $fasilitasTermurah['nama'];
            $simulasiBiaya = bangunSimulasiBiaya($fasilitasTermurah['tarif_per_jam'], $parameter['durasi']);
        }

        return view('pertemuan10.katalog', [
            'parameter' => $parameter,
            'fasilitas' => $fasilitas,
            'statistik' => $statistik,
            'totalData' => count($dataFasilitas),
            'daftarTipe' => ringkasStatistik($dataFasilitas)['daftar_tipe'],
            'namaTermurah' => $namaTermurah,
            'simulasiBiaya' => $simulasiBiaya,
            'pengguna' => penggunaAktifPertemuan10(),
            'flash' => ambilFlashPertemuan10(),
            'tema' => ambilTemaCookie(),
            'csrfTokenP10' => buatTokenCsrf(),
        ]);
    }

    /**
     * Menampilkan halaman login untuk modul Pertemuan 10.
     */
    public function tampilLogin(): View|RedirectResponse
    {
        mulaiSessionNative();

        if (sudahLoginPertemuan10()) {
            return redirect()->route('pertemuan10.katalog');
        }

        $galat = $_SESSION['p10_login_galat'] ?? [];
        $lama = $_SESSION['p10_login_lama'] ?? ['email' => ''];
        unset($_SESSION['p10_login_galat'], $_SESSION['p10_login_lama']);

        return view('pertemuan10.login', [
            'galat' => is_array($galat) ? $galat : [],
            'lama' => is_array($lama) ? $lama : ['email' => ''],
            'flash' => ambilFlashPertemuan10(),
            'tema' => ambilTemaCookie(),
            'csrfTokenP10' => buatTokenCsrf(),
        ]);
    }

    /**
     * Memproses login POST dengan verifikasi CSRF, password_verify(), dan session_regenerate_id().
     */
    public function prosesLogin(Request $request): RedirectResponse
    {
        mulaiSessionNative();
        $post = $_POST !== [] ? $_POST : $request->post();

        if (! validasiTokenCsrf($post['csrf_token_p10'] ?? null)) {
            setFlashPertemuan10('galat', 'Token CSRF tidak valid atau sesi kedaluwarsa.');

            return redirect()->route('pertemuan10.login');
        }

        $hasil = prosesLoginPertemuan10($post);

        if (! $hasil['berhasil']) {
            $_SESSION['p10_login_galat'] = $hasil['galat'];
            $_SESSION['p10_login_lama'] = $hasil['lama'];
            $pesan = $hasil['galat']['umum'] ?? 'Login gagal. Periksa email dan kata sandi Anda.';
            setFlashPertemuan10('galat', $pesan);

            return redirect()->route('pertemuan10.login');
        }

        $pengguna = penggunaAktifPertemuan10();
        setFlashPertemuan10('sukses', 'Berhasil login sebagai '.($pengguna['name'] ?? 'Pengguna').'.');

        return redirect()->route('pertemuan10.katalog');
    }

    /**
     * Memproses logout POST dengan verifikasi CSRF dan session_regenerate_id().
     */
    public function logout(Request $request): RedirectResponse
    {
        mulaiSessionNative();
        $post = $_POST !== [] ? $_POST : $request->post();

        if (! validasiTokenCsrf($post['csrf_token_p10'] ?? null)) {
            setFlashPertemuan10('galat', 'Token CSRF tidak valid.');

            return redirect()->route('pertemuan10.katalog');
        }

        prosesLogoutPertemuan10();
        setFlashPertemuan10('sukses', 'Anda telah berhasil logout.');

        return redirect()->route('pertemuan10.katalog');
    }

    /**
     * Menampilkan form tambah fasilitas (halaman terlindungi, wajib login).
     */
    public function tampilTambah(): View|RedirectResponse
    {
        mulaiSessionNative();

        if (! sudahLoginPertemuan10()) {
            setFlashPertemuan10('galat', 'Silakan login terlebih dahulu untuk mengakses form tambah fasilitas.');

            return redirect()->route('pertemuan10.login');
        }

        $galat = $_SESSION['p10_form_galat'] ?? [];
        $lama = $_SESSION['p10_form_lama'] ?? [];
        unset($_SESSION['p10_form_galat'], $_SESSION['p10_form_lama']);

        $daftarRuangan = array_map(
            static fn (array $item): array => [
                'kode' => (string) ($item['kode'] ?? ''),
                'nama' => (string) ($item['nama'] ?? ''),
            ],
            ambilDataFasilitasSession(),
        );

        return view('pertemuan10.tambah', [
            'galat' => is_array($galat) ? $galat : [],
            'lama' => is_array($lama) ? $lama : [],
            'daftarRuangan' => $daftarRuangan,
            'daftarTipe' => daftarTipeTersedia(),
            'daftarGedung' => daftarGedungTersedia(),
            'daftarStatus' => daftarStatusTersedia(),
            'daftarPerlengkapan' => daftarPerlengkapanTersedia(),
            'pengguna' => penggunaAktifPertemuan10(),
            'flash' => ambilFlashPertemuan10(),
            'tema' => ambilTemaCookie(),
            'csrfTokenP10' => buatTokenCsrf(),
        ]);
    }

    /**
     * Memproses form POST tambah fasilitas, validasi sisi server, simpan ke $_SESSION (PRG).
     */
    public function simpanTambah(Request $request): RedirectResponse
    {
        mulaiSessionNative();

        if (! sudahLoginPertemuan10()) {
            setFlashPertemuan10('galat', 'Akses ditolak. Silakan login terlebih dahulu.');

            return redirect()->route('pertemuan10.login');
        }

        $post = $_POST !== [] ? $_POST : $request->post();

        if (! validasiTokenCsrf($post['csrf_token_p10'] ?? null)) {
            setFlashPertemuan10('galat', 'Token CSRF tidak valid.');

            return redirect()->route('pertemuan10.tambah');
        }

        $dataSaatIni = ambilDataFasilitasSession();
        $hasil = validasiInputFasilitas($post, $dataSaatIni);

        if (! $hasil['valid']) {
            $_SESSION['p10_form_galat'] = $hasil['galat'];
            $_SESSION['p10_form_lama'] = $hasil['lama'];
            setFlashPertemuan10('galat', 'Data belum valid. Mohon perbaiki kolom yang ditandai.');

            return redirect()->route('pertemuan10.tambah');
        }

        tambahFasilitasSession($hasil['data']);
        setFlashPertemuan10(
            'sukses',
            'Fasilitas '.$hasil['data']['nama'].' ('.$hasil['data']['kode'].') berhasil ditambahkan ke session.',
        );

        return redirect()->route('pertemuan10.katalog');
    }

    /**
     * Menyimpan preferensi tema tampilan ke cookie (httponly, samesite) via JSON atau PRG.
     */
    public function simpanPreferensi(Request $request): RedirectResponse|JsonResponse
    {
        mulaiSessionNative();
        $post = $this->ambilPayloadPost($request);
        $expectsJson = $request->expectsJson();
        $csrfToken = is_string($post['csrf_token_p10'] ?? null) ? $post['csrf_token_p10'] : null;

        if (! validasiTokenCsrf($csrfToken)) {
            if ($expectsJson) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Token CSRF tidak valid.',
                ], 419);
            }

            setFlashPertemuan10('galat', 'Token CSRF tidak valid.');

            return redirect()->route('pertemuan10.katalog');
        }

        $tema = trim((string) ($post['tema'] ?? ''));

        if (! simpanTemaCookie($tema)) {
            if ($expectsJson) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Pilihan tema tidak valid.',
                ], 422);
            }

            setFlashPertemuan10('galat', 'Pilihan tema tidak valid.');

            return redirect()->route('pertemuan10.katalog');
        }

        $temaCookie = cookie('p10_tema', $tema, 60 * 24 * 30, '/', null, false, true, false, 'lax');

        if ($expectsJson) {
            return response()->json([
                'ok' => true,
                'tema' => $tema,
                'csrf_token_p10' => buatTokenCsrf(),
            ], 200)->withCookie($temaCookie);
        }

        setFlashPertemuan10('sukses', 'Preferensi tema diubah menjadi mode '.$tema.' (tersimpan di cookie).');

        $tujuan = ($post['kembali'] ?? '') === 'tambah' && sudahLoginPertemuan10()
            ? route('pertemuan10.tambah')
            : route('pertemuan10.katalog');

        return redirect()
            ->to($tujuan)
            ->withCookie($temaCookie);
    }

    /**
     * Mengambil payload POST dari $_POST native, body JSON, atau form request Laravel.
     *
     * @return array<string, mixed>
     */
    private function ambilPayloadPost(Request $request): array
    {
        if ($_POST !== []) {
            return $_POST;
        }

        if ($request->isJson()) {
            return $request->json()->all();
        }

        return $request->post();
    }

    /**
     * Mengembalikan daftar fasilitas di $_SESSION ke 12 data awal (wajib login + CSRF).
     */
    public function resetData(Request $request): RedirectResponse
    {
        mulaiSessionNative();

        if (! sudahLoginPertemuan10()) {
            setFlashPertemuan10('galat', 'Silakan login terlebih dahulu.');

            return redirect()->route('pertemuan10.login');
        }

        $post = $_POST !== [] ? $_POST : $request->post();

        if (! validasiTokenCsrf($post['csrf_token_p10'] ?? null)) {
            setFlashPertemuan10('galat', 'Token CSRF tidak valid.');

            return redirect()->route('pertemuan10.katalog');
        }

        resetDataFasilitasSession();
        setFlashPertemuan10('sukses', 'Daftar fasilitas di session dikembalikan ke 12 data awal.');

        return redirect()->route('pertemuan10.katalog');
    }
}
