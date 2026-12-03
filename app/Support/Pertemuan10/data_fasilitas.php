<?php

declare(strict_types=1);

/**
 * Data array multidimensi asosiatif fasilitas kampus (topik CampusSpace).
 *
 * Sementara hard-coded sesuai tugas Pertemuan 10; pada pertemuan berikutnya
 * diganti dengan data dari form/basis data. Enam baris pertama mengikuti
 * FacilitySeeder, sisanya adalah fasilitas contoh tambahan.
 *
 * @return array<int, array{kode: string, nama: string, tipe: string, gedung: string, kapasitas: int, tarif_per_jam: int, perlu_approval: bool, status: string}>
 */
function ambilDataFasilitas(): array
{
    return [
        ['kode' => 'A-201', 'nama' => 'Ruang Kelas A-201', 'tipe' => 'Ruang Kelas', 'gedung' => 'Gedung A', 'kapasitas' => 40, 'tarif_per_jam' => 50000, 'perlu_approval' => true, 'status' => 'tersedia'],
        ['kode' => 'A-202', 'nama' => 'Ruang Kelas A-202', 'tipe' => 'Ruang Kelas', 'gedung' => 'Gedung A', 'kapasitas' => 35, 'tarif_per_jam' => 50000, 'perlu_approval' => true, 'status' => 'dipakai'],
        ['kode' => 'A-LAB1', 'nama' => 'Lab Komputer A', 'tipe' => 'Laboratorium', 'gedung' => 'Gedung A', 'kapasitas' => 30, 'tarif_per_jam' => 120000, 'perlu_approval' => true, 'status' => 'tersedia'],
        ['kode' => 'A-LAB2', 'nama' => 'Lab Multimedia', 'tipe' => 'Laboratorium', 'gedung' => 'Gedung A', 'kapasitas' => 28, 'tarif_per_jam' => 135000, 'perlu_approval' => true, 'status' => 'perawatan'],
        ['kode' => 'B-101', 'nama' => 'Ruang Kelas B-101', 'tipe' => 'Ruang Kelas', 'gedung' => 'Gedung B', 'kapasitas' => 36, 'tarif_per_jam' => 45000, 'perlu_approval' => true, 'status' => 'tersedia'],
        ['kode' => 'B-102', 'nama' => 'Ruang Diskusi B-102', 'tipe' => 'Ruang Kelas', 'gedung' => 'Gedung B', 'kapasitas' => 16, 'tarif_per_jam' => 30000, 'perlu_approval' => false, 'status' => 'tersedia'],
        ['kode' => 'B-LAB2', 'nama' => 'Laboratorium Jaringan', 'tipe' => 'Laboratorium', 'gedung' => 'Gedung B', 'kapasitas' => 24, 'tarif_per_jam' => 150000, 'perlu_approval' => true, 'status' => 'dipakai'],
        ['kode' => 'B-LAB3', 'nama' => 'Laboratorium Fisika Dasar', 'tipe' => 'Laboratorium', 'gedung' => 'Gedung B', 'kapasitas' => 32, 'tarif_per_jam' => 110000, 'perlu_approval' => true, 'status' => 'tersedia'],
        ['kode' => 'C-AULA', 'nama' => 'Aula Serbaguna', 'tipe' => 'Aula', 'gedung' => 'Gedung C', 'kapasitas' => 300, 'tarif_per_jam' => 500000, 'perlu_approval' => true, 'status' => 'perawatan'],
        ['kode' => 'C-AULA2', 'nama' => 'Aula Seminar Mini', 'tipe' => 'Aula', 'gedung' => 'Gedung C', 'kapasitas' => 120, 'tarif_per_jam' => 300000, 'perlu_approval' => true, 'status' => 'tersedia'],
        ['kode' => 'C-LAP', 'nama' => 'Lapangan Futsal', 'tipe' => 'Lapangan', 'gedung' => 'Gedung C', 'kapasitas' => 22, 'tarif_per_jam' => 150000, 'perlu_approval' => false, 'status' => 'tersedia'],
        ['kode' => 'C-BAS', 'nama' => 'Lapangan Basket', 'tipe' => 'Lapangan', 'gedung' => 'Gedung C', 'kapasitas' => 20, 'tarif_per_jam' => 130000, 'perlu_approval' => false, 'status' => 'dipakai'],
    ];
}
