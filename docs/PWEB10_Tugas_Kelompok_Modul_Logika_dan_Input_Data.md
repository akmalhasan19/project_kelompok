# Brief Presentasi Proyek Akhir — CampusSpace

> **Mata Kuliah:** Pemrograman Web
> **Proyek:** CampusSpace — sistem reservasi ruangan dan kantin kampus
> **Kelompok:** PW01
> **Audiens:** Dosen Mata Kuliah Pemrograman Web dan mahasiswa
> **Target:** 10–11 slide, ringkas, durasi bebas

Dokumen ini adalah **brief untuk agent penyusun PPT**. Isinya mencakup ruang lingkup proyek secara utuh, rencana slide, dan di bagian akhir lampiran spesifikasi tugas Pertemuan 10.

---

## Daftar Isi

1. [Identitas Proyek](#1-identitas-proyek)
2. [Latar Belakang dan Tujuan](#2-latar-belakang-dan-tujuan)
3. [Ruang Lingkup Fitur](#3-ruang-lingkup-fitur)
4. [Teknologi](#4-teknologi)
5. [Arsitektur dan Model Data](#5-arsitektur-dan-model-data)
6. [Aturan Bisnis dan Edge Case](#6-aturan-bisnis-dan-edge-case)
7. [Keamanan](#7-keamanan)
8. [Performa dan Konkurensi](#8-performa-dan-konkurensi)
9. [Pengujian](#9-pengujian)
10. [Pengalaman Pengguna](#10-pengalaman-pengguna)
11. [Batasan Ruang Lingkup](#11-batasan-ruang-lingkup)
12. [Pembagian Kerja](#12-pembagian-kerja)
13. [Posisi Modul Pertemuan 10](#13-posisi-modul-pertemuan-10)
14. [Rencana Slide](#14-rencana-slide)
15. [Aturan Penyusunan Slide](#15-aturan-penyusunan-slide)
16. [Lampiran A — Spesifikasi Tugas Pertemuan 10](#lampiran-a--spesifikasi-tugas-pertemuan-10)
17. [Lampiran B — Sumber Data](#lampiran-b--sumber-data)

---

## 1. Identitas Proyek

| Aspek | Keterangan |
|---|---|
| Nama proyek | CampusSpace |
| Deskripsi singkat | Sistem reservasi ruangan dan kantin kampus berbasis web |
| Kelompok | PW01 |
| Mata kuliah | Pemrograman Web |

**Anggota kelompok:**

| No | Nama | NIM |
|---|---|---|
| 1 | Aliya Salsabila Mufidah | 2320501083 |
| 2 | Siti Rizqiyati | 2320501053 |
| 3 | Anin Junita | 2320501042 |
| 4 | Akmal Hasan Mulyadi | 2220501053 |

---

## 2. Latar Belakang dan Tujuan

### Masalah

- Peminjaman ruangan kampus sering dilakukan lewat chat atau formulir manual, sehingga sulit dilacak dan rawan bentrok jadwal.
- Tidak ada satu tempat untuk melihat ketersediaan ruangan dan meja kantin secara langsung.
- Persetujuan peminjaman tidak punya alur yang jelas dan tidak ada catatan siapa mengubah apa.
- Sulit diketahui apakah suatu ruangan benar-benar dipakai atau hanya dipesan lalu tidak hadir.

### Tujuan

- Menyediakan satu aplikasi web untuk mencari, memesan, dan melacak reservasi ruangan dan meja kantin.
- Mencegah double-booking secara otomatis, termasuk ketika banyak request datang bersamaan.
- Memberi alur persetujuan yang jelas untuk manajer, lengkap dengan notifikasi dan audit trail.
- Melepas slot yang tidak dipakai agar ruangan dapat dipakai orang lain.

### Target pengguna

| Peran | Kebutuhan utama |
|---|---|
| User (mahasiswa, dosen, staf) | Mencari ruangan/kantin, memesan, melihat riwayat, membatalkan, check-in |
| Manager | Menyetujui/menolak reservasi fasilitas yang di-assign, melihat kalender, mengatur blackout |
| Admin | Mengelola master data, jam operasional, gambar, laporan, dan export |

---

## 3. Ruang Lingkup Fitur

Aplikasi terbagi menjadi **7 modul**.

### Modul 1 — Katalog Ruangan dan Kantin

- Halaman depan menampilkan fasilitas unggulan, daftar tipe fasilitas, dan katalog kantin.
- Daftar fasilitas dengan filter dan pagination.
- Detail fasilitas: kapasitas, gedung, tipe, jam operasional, aturan booking, galeri gambar.
- Katalog kantin beserta denah meja dan slot waktu.

### Modul 2 — Booking Ruangan dan Meja Kantin

- **Booking ruangan** memakai model interval waktu (mulai–selesai) dengan wizard 4 langkah.
- **Booking kantin** memakai model slot waktu + meja, dengan auto-approve.
- Pemeriksaan ketersediaan real-time lewat endpoint `/availability`.
- Validasi kapasitas, jam operasional, blackout, buffer antar-booking, minimal notice, dan kuota mingguan.
- Input peserta, tujuan, dan nomor kontak.

### Modul 3 — Dashboard User, Riwayat, dan Detail Reservasi

- Dashboard ringkasan reservasi user.
- Riwayat reservasi dengan filter dan pagination.
- Detail reservasi: status, jadwal, fasilitas/meja, riwayat perubahan status.
- Pembatalan reservasi dengan alasan dan aturan cutoff.
- Check-in mandiri dalam jendela waktu yang diizinkan.

### Modul 4 — Antrean Persetujuan Manajer

- Dashboard manajer.
- Antrean reservasi yang perlu disetujui, dengan approve dan reject.
- Kalender fasilitas untuk melihat okupansi jadwal.
- Pengelolaan blackout date per fasilitas.
- Manager hanya dapat memoderasi fasilitas yang di-assign kepadanya.

### Modul 5 — Admin: Master Data dan Laporan

- CRUD fasilitas, gedung, tipe fasilitas, kantin, meja kantin, dan slot waktu.
- Pengaturan jam operasional per fasilitas.
- Manajemen gambar fasilitas: upload, urutan, cover, hapus.
- Dashboard admin dengan metrik agregat.
- Laporan reservasi dengan filter dan export CSV.

### Modul 6 — Autentikasi, Role, dan Notifikasi

- Login, registrasi, reset password, verifikasi email, konfirmasi password.
- Tiga role: **Admin**, **Manager**, **User** dengan 6 permission granular.
- Notifikasi in-app (dibaca, tandai sudah dibaca, tandai semua).
- Email notifikasi reservasi melalui antrean.
- Profil user: ubah data, ubah password, hapus akun.

### Modul 7 — Audit, Penjadwalan, dan Modul Pertemuan 10

- Audit log untuk setiap perubahan status dan aksi admin, dengan sanitasi field sensitif.
- Riwayat status reservasi (`reservation_status_histories`).
- Tiga command terjadwal tiap menit: expire pending hold, release no-show, complete reservasi.
- Modul Pertemuan 10 (katalog ringkasan fasilitas, login, form tambah, preferensi cookie) — lihat [bagian 13](#13-posisi-modul-pertemuan-10).

---

## 4. Teknologi

| Lapisan | Teknologi | Versi |
|---|---|---|
| Framework backend | Laravel | 12.75 |
| Bahasa | PHP | 8.2 (XAMPP) |
| Frontend | Inertia.js + React | Inertia 2, React 18 |
| Styling | Tailwind CSS | 3 |
| Build tool | Vite | 8 |
| Otorisasi | Spatie Laravel Permission | 6.25 |
| Autentikasi | Laravel Breeze + Sanctum | 2.4 / 4.0 |
| Routing frontend | Ziggy | 2.0 |
| Pengujian | Pest + PHPUnit | 3.8 |
| Analisis statis | PHPStan (Larastan) | level 5 |
| Formatter | Laravel Pint | 1.27 |
| Database | PostgreSQL (Supabase) | — |
| Deployment | Render (Docker + Nginx + PHP-FPM) | — |
| Storage gambar | S3-compatible (Supabase Storage) | — |
| Email | Brevo SMTP | — |

**Skala kode:** 121 file PHP di `app/`, 30 controller, 15 model, 22 file migrasi, 38 halaman React, 29 komponen React, 62 file test.

---

## 5. Arsitektur dan Model Data

### Pola arsitektur

```
Request → FormRequest (validasi + normalisasi)
       → Action (transaksional)
       → Availability Strategy (aturan & konflik)
       → StateTransitionService (satu-satunya pintu ubah status)
       → AuditLogService + ReservationStatusHistory
       → Event → Notifikasi (in-app + email via queue)
```

Prinsip yang dipegang:

- Controller tipis; logika bisnis di Action dan Service.
- Status reservasi **tidak pernah** ditulis langsung oleh controller.
- Availability memakai pola Strategy: `IntervalBookingStrategy` untuk ruangan, `TableSlotBookingStrategy` untuk kantin.
- Semua mutasi berada dalam transaksi database.

### Model utama (15 model)

| Model | Peran |
|---|---|
| `User` | Akun, role, permission, fasilitas yang dikelola |
| `Reservation` | Inti reservasi (ruangan atau meja kantin) |
| `Facility` | Ruangan yang dapat dipinjam |
| `FacilityType` | Tipe fasilitas + flag perlu approval |
| `Building` | Gedung |
| `FacilityImage` | Gambar fasilitas |
| `OperatingHour` | Jam operasional |
| `BlackoutDate` | Tanggal tutup/blockir |
| `Canteen` | Kantin |
| `CanteenTable` | Meja kantin |
| `TimeSlot` | Slot waktu kantin |
| `SlotClaim` | Klaim unik meja + slot (pencegah double-booking) |
| `ReservationStatusHistory` | Riwayat perubahan status |
| `AuditLog` | Audit trail |
| `Notification` | Notifikasi in-app |

### State machine reservasi (9 status)

`draft` → `pending` → `approved` → `checked_in` → `completed`, dengan cabang `cancelled`, `rejected`, `expired`, `no_show`.

Aturan transisi:

| Dari | Ke |
|---|---|
| `draft` | `pending`, `approved`, `cancelled`, `expired` |
| `pending` | `approved`, `rejected`, `cancelled`, `expired` |
| `approved` | `checked_in`, `cancelled`, `no_show`, `expired` |
| `checked_in` | `completed`, `cancelled` |
| `completed`, `cancelled`, `rejected`, `expired`, `no_show` | — (terminal) |

Status yang masih menahan slot: `pending`, `approved`, `checked_in`.

---

## 6. Aturan Bisnis dan Edge Case

### Business rules — BR-01 s.d. BR-20

| Kelompok aturan | Contoh |
|---|---|
| Ketersediaan | BR-01 interval ruangan tidak overlap; BR-02 buffer dua arah + jam operasional; BR-03 blackout menolak booking baru |
| Batas peminjaman | BR-04 minimal notice + maksimal advance; BR-05 durasi min/max + kuota mingguan; BR-06 peserta ≤ kapasitas |
| Siklus hidup | BR-07 pembatalan sebelum check-in dan sebelum cutoff; BR-08 no-show melepas slot setelah grace; BR-09 transisi hanya sesuai state machine; BR-20 pending hold expiry 24 jam |
| Konkurensi | BR-11 dua request bersamaan tidak double-booking; BR-12 kantin hanya slot aktif + kursi cukup |
| Persetujuan | BR-13 ruangan manual approval, kantin auto-approve; BR-14 approval wajib revalidasi kapasitas/blackout/konflik; BR-16 manager hanya fasilitas yang di-assign |
| Integritas | BR-10 audit trail tiap perubahan status; BR-15 input tanggal ke UTC, aturan harian tetap lokal; BR-17 notifikasi idempotent; BR-18 check-in sekali dalam window; BR-19 upload hanya JPEG/PNG/WebP ≤ 2 MB |

### Edge case — EC-01 s.d. EC-18

| Contoh edge case | Perilaku yang dijamin |
|---|---|
| EC-01 perbandingan instan saat DST berganti | Urutan waktu tetap benar, tanggal lokal tidak bergeser |
| EC-02 booking melewati tengah malam | Disimpan benar di UTC, `ends_at > starts_at` |
| EC-05 slot penuh setelah pending, lalu approval | 409, status tetap `pending`, pemilik dinotifikasi |
| EC-07 expiry vs approval race | Salah satu menang, tepat 1 audit, tanpa transisi ganda |
| EC-08 dua user memesan meja + slot sama | Tepat 1 reservasi dan 1 claim aktif |
| EC-13 check-in ganda | Request kedua 409, audit tetap 1 |
| EC-15 email gagal tetapi booking sukses | Reservasi tetap ada, email dapat di-retry tanpa duplikat |
| EC-17 input tanggal tidak valid | 422, tidak ada query ke tabel reservasi |

Seluruh 20 BR dan 18 EC memiliki test positif dan negatif yang terpetakan di `docs/BR_EC_TRACEABILITY.md`.

---

## 7. Keamanan

| Aspek | Implementasi |
|---|---|
| Proteksi route | Semua route privat berada dalam middleware `auth` + `verified` |
| Otorisasi | `/admin/*` memakai `role:Admin` + policy; `/manager/*` memakai `permission:reservation.approve` + scope pivot `facility_user` |
| Validasi input | Seluruh endpoint mutasi memakai FormRequest; tidak ada `$request->all()` yang diteruskan ke `create()`/`update()` |
| CSRF | Middleware CSRF pada seluruh route mutasi + XSRF cookie untuk Inertia |
| Mass assignment | 15 model memakai atribut `#[Fillable]` eksplisit; tidak ada `$guarded = []` |
| Password | `password_hash` / `password_verify`, lockout login |
| Session | `session_regenerate_id` saat login |
| Rate limiting | Login 10/menit, availability 60/menit, bookings 10/menit, check-in 15/menit — seluruhnya teruji mengembalikan 429 |
| Upload gambar | Hanya JPEG/PNG/WebP ≤ 2 MB, dimensi minimum, nama file ULID (tidak memakai nama asli user), dibersihkan saat transaksi gagal |
| Sanitasi audit log | Menghapus `password`, `token`, `remember_token`, `secret`, `api_key`, `authorization` secara rekursif |
| Privasi notifikasi | Email dan shared props Inertia tidak memuat kredensial maupun data peserta lain |
| Error handling | Konflik booking dan transisi ilegal dirender 409 dengan pesan aman tanpa membocorkan SQL atau nama tabel |
| Kebersihan repo | 0 file `.env`, `.pem`, `.key`, dump database, atau log yang tertrack di git |

Detail lengkap di `SECURITY_CHECKLIST.md`.

---

## 8. Performa dan Konkurensi

### Uji konkurensi — 50 request paralel

Dijalankan terhadap server lokal dengan database hasil `migrate:fresh --seed`.

| Skenario | Request | 201 Created | 409 Conflict | 5xx | Error rate | p95 |
|---|---:|---:|---:|---:|---:|---:|
| Kantin (meja 4 kursi) | 50 | **1** | 49 | 0 | **0%** | 9,97 ms |
| Ruangan (interval 13:00–14:00) | 50 | **1** | 49 | 0 | **0%** | 10,04 ms |

Hasil: tepat satu request berhasil, tidak ada deadlock, tidak ada double-booking, dan tidak ada claim ganda di database.

### Performa query

| Pengujian | Hasil |
|---|---|
| Availability dengan 1.000 reservasi | p95 = **93,06 ms** (target < 500 ms) |
| N+1 pada `/availability`, `/admin`, `/manager/reservations` | Jumlah query tetap konstan saat data bertambah dari 2 ke 10 baris |

### Optimasi

- Index komposit pada reservasi: `(status, starts_at)`, `(status, ends_at)`, `(service_date, status)`, `(facility_id, status, starts_at, ends_at)`.
- Cache katalog dan aturan fasilitas dengan TTL 300 detik.
- Invalidasi cache otomatis pada event `saved`/`deleted` model master data.
- Pencegahan double-booking memakai kombinasi `Cache::lock`, `lockForUpdate`, dan unique claim pada `slot_claims`.

---

## 9. Pengujian

| Suite | Hasil |
|---|---|
| Full test suite (`php artisan test`) | **377 test, 2.070 assertion, 0 gagal** |
| Regression suite (`composer regression`) | 108 test, 365 assertion |
| Browser E2E — critical flows | PASS (2 test, 66 assertion) |
| Browser E2E — booking journey | PASS (3 test, 104 assertion) |
| Browser E2E — accessibility smoke | PASS (2 test, 80 assertion) |
| Laravel Pint | 0 pelanggaran style |
| PHPStan level 5 | 0 error |
| Vite production build | Sukses, 1.043 modul |

### Line coverage

| Kelompok | Coverage | Target |
|---|---:|---:|
| Availability engine & strategy | **90,5%** | 85% |
| Booking action & state transition | **87,2%** | 85% |
| Policy kritis | **91,9%** | 90% |
| Controller, FormRequest & middleware | **88,1%** | 70% |
| Keseluruhan backend (`app/`) | **88,7%** | 70% |

### Cakupan jenis pengujian

Feature test, unit test, browser E2E, uji konkurensi level proses dan HTTP, uji N+1, uji rate limit, uji aksesibilitas, dan benchmark performa.

Detail di `docs/TEST_REPORT.md`, `docs/COVERAGE_REPORT.md`, `docs/BR_EC_TRACEABILITY.md`.

---

## 10. Pengalaman Pengguna

### Usability

| Journey | Target | Aktual |
|---|---|---|
| Booking ruangan dari detail fasilitas | ≤ 5 klik | **4 klik** |
| Booking kantin dari katalog kantin | ≤ 4 klik | **4 klik** |

State UI yang ditangani: loading (skeleton), empty state dengan CTA, error/konflik 409 dan 422 dengan input user tetap terjaga, serta tombol submit yang menonaktif saat memproses.

### Aksesibilitas

- Seluruh pasangan warna memenuhi WCAG AA (rasio kontras 4,5:1 atau lebih); teks utama 17,10:1.
- Badge status memakai ikon SVG + warna + label teks, tidak bergantung pada warna saja.
- Navigasi keyboard: skip link, focus trap pada modal, navigasi panah pada grid waktu, `useFocusFirstError` pada form.
- `prefers-reduced-motion` dihormati.
- Komponen UI: Button, BadgeStatus, Card, FormField, Modal, Toast, EmptyState, DataTable.

### Responsivitas

Diuji pada 360, 390, 768, dan 1287 px. Pada mobile, tabel berubah menjadi daftar kartu, navigasi pindah ke bottom nav, dan tidak ada horizontal scroll.

Detail di `docs/USABILITY_REPORT.md` dan `docs/ACCESSIBILITY_REPORT.md`.

---

## 11. Batasan Ruang Lingkup

Hal yang **sengaja tidak termasuk** dalam proyek, agar ruang lingkup jelas saat presentasi:

- Pembayaran dan tagihan — tarif hanya ditampilkan sebagai informasi, tidak ada transaksi.
- Integrasi dengan SSO kampus atau sistem akademik yang sudah ada.
- Aplikasi mobile native — hanya web responsif.
- Booking berulang (recurring) dan delegasi booking ke orang lain.
- Chat atau diskusi antar pengguna di dalam aplikasi.
- Dashboard analitik lanjutan di luar laporan reservasi dan export CSV.
- Multi-kampus — satu instalasi melayani satu kampus.

---

## 12. Pembagian Kerja

> **Catatan penting:** riwayat commit git saat ini hanya menunjukkan satu kontributor (`akmalhasan19`, 20 commit). Tabel di bawah **wajib diisi manual** oleh kelompok sesuai pembagian kerja yang sebenarnya, karena data commit tidak cukup untuk merekonstruksinya. Jangan mengarang pembagian kerja.

| No | Nama | Modul / bagian yang dikerjakan | Bukti |
|---|---|---|---|
| 1 | Aliya Salsabila Mufidah | `<isi>` | `<commit / file>` |
| 2 | Siti Rizqiyati | `<isi>` | `<commit / file>` |
| 3 | Anin Junita | `<isi>` | `<commit / file>` |
| 4 | Akmal Hasan Mulyadi | `<isi>` | `<commit / file>` |

---

## 13. Posisi Modul Pertemuan 10

Modul Pertemuan 10 adalah **satu bagian di dalam aplikasi**, bukan keseluruhan proyek. Terdaftar pada grup route `/pertemuan10` dengan 9 route sendiri.

| Route | Fungsi |
|---|---|
| `GET /pertemuan10` | Katalog ringkasan fasilitas dengan filter `$_GET` |
| `GET /pertemuan10/login` | Form login |
| `POST /pertemuan10/login` | Proses login |
| `POST /pertemuan10/logout` | Logout |
| `GET /pertemuan10/tambah` | Form tambah fasilitas |
| `POST /pertemuan10/tambah` | Simpan fasilitas ke session |
| `POST /pertemuan10/preferensi` | Simpan preferensi tema ke cookie |
| `POST /pertemuan10/reset` | Reset data session |

Berkas pendukung: `app/Support/Pertemuan10/` (data dan fungsi), `Pertemuan10Controller.php`, dan tiga view Blade di `resources/views/pertemuan10/`.

Modul ini memenuhi tugas **Modul Logika** dan **Modul Input Data** — rincian syaratnya ada di [Lampiran A](#lampiran-a--spesifikasi-tugas-pertemuan-10).

---

## 14. Rencana Slide

Target **11 slide**. Setiap slide punya satu pesan utama.

| # | Judul slide | Isi | Sumber bagian |
|---|---|---|---|
| 1 | **Cover** | Nama proyek, kelompok PW01, 4 anggota dengan NIM, mata kuliah | [1](#1-identitas-proyek) |
| 2 | **Masalah dan tujuan** | 4 masalah → 4 tujuan; 3 peran pengguna | [2](#2-latar-belakang-dan-tujuan) |
| 3 | **Ruang lingkup: 7 modul** | Tabel 7 modul, dipetakan ke 3 role. Ini slide inti | [3](#3-ruang-lingkup-fitur) |
| 4 | **Teknologi dan deployment** | Stack utama, skala kode, deploy ke Render + Supabase | [4](#4-teknologi) |
| 5 | **Arsitektur dan model data** | Alur request→action→state→audit; 15 model; state machine 9 status | [5](#5-arsitektur-dan-model-data) |
| 6 | **Aturan bisnis** | 20 BR dalam 6 kelompok + contoh edge case penting | [6](#6-aturan-bisnis-dan-edge-case) |
| 7 | **Keamanan** | 13 aspek keamanan, sorot rate limit, CSRF, upload, sanitasi audit | [7](#7-keamanan) |
| 8 | **Performa dan konkurensi** | Tabel 50 request paralel (1 sukses, 49 konflik, 0 error) + p95 93 ms + anti N+1 | [8](#8-performa-dan-konkurensi) |
| 9 | **Pengujian** | 377 test, coverage 88,7%, jenis-jenis suite | [9](#9-pengujian) |
| 10 | **Pengalaman pengguna** | 4 klik booking, WCAG AA, responsif 360–1287 px | [10](#10-pengalaman-pengguna) |
| 11 | **Penutup** | Batasan ruang lingkup, pembagian kerja, posisi modul Pertemuan 10, tanya jawab | [11](#11-batasan-ruang-lingkup), [12](#12-pembagian-kerja), [13](#13-posisi-modul-pertemuan-10) |

**Jika harus memotong menjadi 10 slide:** gabungkan slide 9 dan 10 (pengujian + UX) menjadi satu slide "Kualitas", karena keduanya sama-sama membahas verifikasi.

**Jika ada slot untuk demo:** demo langsung paling efektif untuk slide 3 (ruang lingkup) — tampilkan alur booking ruangan dan kantin, lalu antrean persetujuan manajer.

---

## 15. Aturan Penyusunan Slide

Untuk agent penyusun PPT:

1. **Jangan lebih dari 11 slide.** Ringkas, satu pesan utama per slide.
2. **Audiens adalah dosen Pemrograman Web dan mahasiswa.** Mereka paham istilah teknis dasar (MVC, migration, session, middleware), jadi tidak perlu menjelaskan konsep umum. Namun istilah spesifik proyek seperti "blackout date" atau "slot claim" perlu diberi konteks singkat.
3. **Angka harus persis seperti di dokumen ini.** Semua angka berasal dari laporan resmi di repo. Jangan membulatkan, mengarang, atau memperbesar.
4. **Utamakan tabel dan diagram daripada paragraf.** Slide 3, 5, 6, 7, 8, 9 paling cocok berbentuk tabel atau diagram.
5. **Slide 3 adalah slide terpenting** — ruang lingkup. Pastikan 7 modul dan 3 role terbaca jelas.
6. **Slide 8 adalah pembeda paling kuat** — uji konkurensi 50 request paralel dengan 0 error jarang dilakukan di proyek mahasiswa. Tampilkan tabelnya, jangan hanya menyebutnya.
7. **Jangan mengklaim sesuatu yang tidak ada di dokumen.** Misalnya jangan menyebut fitur pembayaran, SSO, atau mobile app — semuanya ada di daftar batasan.
8. **Bagian 12 (pembagian kerja) masih kosong.** Tanyakan ke kelompok, jangan diisi sendiri.
9. **Gunakan bahasa Indonesia** yang rapi dan konsisten.
10. **Sisipkan tangkapan layar** dari `docs/screenshots/` bila ruang slide memungkinkan, terutama untuk slide 3 dan 10.

---

## Lampiran A — Spesifikasi Tugas Pertemuan 10

Bagian ini adalah spesifikasi tugas dari slide perkuliahan. Berguna bila presentasi juga perlu menyinggung pemenuhan tugas Pertemuan 10.

### A.1 Gambaran Umum

| Aspek | Modul Logika | Modul Input Data |
|---|---|---|
| Topik materi | Struktur Kontrol dan Fungsi PHP | Form, Session, dan Cookie PHP |
| Posisi | Menambahkan satu halaman/fitur baru | Melanjutkan modul logika dari pertemuan sebelumnya |
| Total bobot | 100 | 100 |
| Berkas laporan | `PWEB10_Kel<no>_<NamaProyek>.pdf` | `PWEB10_Kel<no>_<NamaProyek>_Form.pdf` |
| Bukti uji | Tangkapan layar ≥ 2 nilai parameter `$_GET` berbeda | Tabel uji ≥ 8 skenario beserta hasil |

Ketentuan yang berlaku untuk kedua tugas:

- Fitur yang dibuat menjadi bagian aplikasi yang didemokan di akhir semester.
- Kode di-commit ke repositori kelompok yang sama.
- Berikutnya: data array diganti dengan data dari form/basis data; session diganti dengan tabel basis data.

### A.2 Tugas 1 — Modul Logika

**Syarat:**

1. Data array multidimensi asosiatif, minimal 10 baris, sesuai topik proyek.
2. Minimal 1 percabangan `if`/`elseif` dan 1 `switch` atau `match`.
3. Minimal 1 perulangan `foreach` untuk menampilkan tabel HTML dan 1 `for`/`while`.
4. Minimal 3 fungsi buatan sendiri dengan parameter bertipe dan `return`; 1 memakai nilai default, 1 mengembalikan array.
5. Minimal 2 fungsi bawaan array (`array_column`, `array_filter`, `array_sum`, dll.).
6. Input dari `$_GET` dengan `??` dan `htmlspecialchars()` untuk data teks.

**Format pengumpulan:**

| No | Komponen | Keterangan |
|---|---|---|
| 1 | Kode | Commit ke repositori GitHub kelompok; folder `/pertemuan10` atau fitur di aplikasi utama |
| 2 | Laporan singkat | PDF 3–6 halaman: deskripsi fitur, potongan kode tiap syarat, tangkapan layar hasil |
| 3 | Nama berkas | `PWEB10_Kel<no>_<NamaProyek>.pdf` |
| 4 | Bukti uji | Tangkapan layar dengan minimal dua nilai parameter `$_GET` berbeda |
| 5 | Batas waktu | Diunggah ketua kelompok ke LMS sebelum Pertemuan 11 |
| 6 | Kontribusi | Tabel kontribusi anggota; riwayat commit sebagai bukti pendukung |

**Rubrik penilaian:**

| Aspek | Indikator kinerja | Bobot |
|---|---|---:|
| Percabangan | `if`/`elseif` dan `switch`/`match` tepat dan sesuai logika fitur | 15 |
| Perulangan | `foreach` menampilkan data dengan benar; `for`/`while` dipakai secara tepat | 15 |
| Array | Struktur data rapi, sesuai topik; fungsi bawaan array dipakai tepat | 15 |
| Function | ≥ 3 fungsi bertipe, parameter dan return benar, nama bermakna | 25 |
| Integrasi proyek | Fitur menyatu dengan aplikasi kelompok dan berjalan tanpa galat | 15 |
| Keamanan input | `$_GET` dengan `??` dan `htmlspecialchars()` | 5 |
| Laporan dan kontribusi | Sesuai format, tangkapan layar jelas, kontribusi tercatat | 10 |
| **Total** | | **100** |

### A.3 Tugas 2 — Modul Input Data

**Syarat:**

1. Form POST tambah data dengan ≥ 4 field (termasuk 1 `select`/`radio` dan 1 `checkbox` array).
2. Fungsi validasi sisi server ≥ 3 aturan, galat per field, sticky form, `htmlspecialchars`.
3. Data disimpan di `$_SESSION` dengan pola PRG dan flash message.
4. Halaman daftar dengan filter/pencarian GET memakai fungsi dari modul logika.
5. Login/logout dengan `password_hash`, `session_regenerate_id`, dan token CSRF.
6. Minimal 1 preferensi pengguna disimpan di cookie dengan `httponly` dan `samesite`.

**Format pengumpulan:**

| No | Komponen | Keterangan |
|---|---|---|
| 1 | Kode | Commit ke repositori GitHub kelompok; fitur menyatu dengan aplikasi utama |
| 2 | Laporan singkat | PDF 3–6 halaman: deskripsi fitur, potongan kode tiap syarat, tangkapan layar |
| 3 | Tabel uji | Minimal 8 skenario (input salah, benar, login, filter, cookie) beserta hasil |
| 4 | Nama berkas | `PWEB10_Kel<no>_<NamaProyek>_Form.pdf` |
| 5 | Batas waktu | Diunggah ketua kelompok ke LMS sebelum pertemuan berikutnya |
| 6 | Kontribusi | Tabel kontribusi anggota; riwayat commit sebagai bukti pendukung |

**Rubrik penilaian:**

| Aspek | Indikator kinerja | Bobot |
|---|---|---:|
| Form & metode | Atribut form benar, GET untuk membaca, POST untuk mengubah | 10 |
| Validasi input | ≥ 3 aturan sisi server, galat per field, sticky form | 20 |
| Keamanan keluaran | `htmlspecialchars` pada semua data pengguna; token CSRF | 15 |
| Array & PRG | Input array diolah benar; PRG + flash message berjalan | 15 |
| Session | Login/logout aman, halaman terlindungi, regenerate ID | 15 |
| Cookie | Preferensi tersimpan dengan opsi aman dan divalidasi | 10 |
| Integrasi & pengujian | Menyatu dengan proyek; tabel uji lengkap | 10 |
| Laporan & kontribusi | Sesuai format, kontribusi tercatat | 5 |
| **Total** | | **100** |

---

## Lampiran B — Sumber Data

Seluruh angka dan klaim dalam dokumen ini berasal dari berkas berikut di repositori:

| Berkas | Isi |
|---|---|
| `docs/TEST_REPORT.md` | Hasil suite, coverage, E2E, benchmark, load test 50 request |
| `docs/BR_EC_TRACEABILITY.md` | Matriks BR-01…BR-20 dan EC-01…EC-18 |
| `docs/COVERAGE_REPORT.md` | Metode dan detail coverage per file |
| `docs/RELEASE_CANDIDATE.md` | Audit build, migrasi, kebersihan repo, policy |
| `SECURITY_CHECKLIST.md` | Audit keamanan dan performa |
| `docs/CONCURRENCY_REPORT.md` | Bukti eksekusi uji konkurensi |
| `docs/USABILITY_REPORT.md` | Jumlah klik, state UI, responsivitas |
| `docs/ACCESSIBILITY_REPORT.md` | Kontras WCAG, komponen UI, keyboard, breakpoint |
| `modul_guide.md` | Pemetaan 7 modul ke berkas target |
| `docs/pertemuan10/laporan.html` | Laporan modul logika, daftar anggota |
| `composer.json`, `package.json` | Versi dependensi |
| `render.yaml`, `Dockerfile` | Konfigurasi deployment |
| `routes/web.php`, `routes/console.php` | Daftar route dan jadwal command |
| `app/Enums/ReservationStatus.php` | State machine reservasi |
| `database/seeders/RolePermissionSeeder.php` | Role dan permission |

**Catatan verifikasi:** jumlah file migrasi saat ini 22, sedangkan `docs/RELEASE_CANDIDATE.md` mencatat 21 pada saat audit (2 Desember 2026). Selisih satu berkas berasal dari migrasi `2026_12_08_000001_add_slot_count_to_reservations_table.php` yang ditambahkan setelah audit. Bila angka ini ditampilkan di slide, gunakan 22 dan sertakan catatan ini.
