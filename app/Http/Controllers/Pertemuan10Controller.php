<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

require_once app_path('Support/Pertemuan10/data_fasilitas.php');
require_once app_path('Support/Pertemuan10/fungsi_katalog.php');

class Pertemuan10Controller extends Controller
{
    /**
     * Halaman Ringkasan Fasilitas untuk tugas Modul Logika (Pertemuan 10).
     *
     * Parameter filter dibaca langsung dari $_GET sesuai ketentuan tugas.
     */
    public function katalog(): View
    {
        $parameter = ambilParameterPencarian($_GET);

        $dataFasilitas = ambilDataFasilitas();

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
        ]);
    }
}
