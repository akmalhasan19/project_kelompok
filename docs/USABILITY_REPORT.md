# Usability & Booking Journey Report — Fase F06

Tanggal: 1 Desember 2026  
Cakupan: Wizard Booking Ruangan (`CreateRoom`), Booking Meja Kantin (`CreateCanteen`), Riwayat (`Bookings/Index`), Detail & Pembatalan (`Bookings/Show`, `CancelReservationModal`).

## 1. Ringkasan Jumlah Klik (Target vs Aktual)

| Journey | Titik Awal | Target AC | Aktual | Langkah Klik | Status |
|---|---|---|---|---|---|
| **Booking Ruangan** | Detail Fasilitas (`/facilities/{id}`) | ≤ 5 klik | **4 klik** | 1) `Booking Ruangan Ini` → 2) Pilih slot tersedia di `TimeGrid` → 3) `Lanjut ke Konfirmasi` → 4) `Ajukan Reservasi` | ✅ Memenuhi |
| **Booking Kantin** | Katalog Kantin (`/canteens`) | ≤ 4 klik | **4 klik** | 1) `Booking Meja` → 2) Pilih slot di `SlotPicker` → 3) Pilih meja di `TablePicker` → 4) `Konfirmasi Booking Kantin` | ✅ Memenuhi |

## 2. Verifikasi State UI & Penanganan Konflik

- **Loading state**:
  - `TimeGrid` dan `SlotPicker` menampilkan skeleton pulse saat memuat ketersediaan.
  - Tombol submit pada `BookingWizard`, `CreateCanteen`, dan `CancelReservationModal` menonaktifkan tombol (`disabled={processing}`) dan menampilkan teks progres untuk mencegah double-click.
- **Empty state**:
  - Hari tutup operasional menampilkan pesan informatif di `TimeGrid`.
  - Kantin tanpa slot aktif menampilkan empty state di `SlotPicker`.
  - Daftar reservasi kosong (`Bookings/Index`) menampilkan empty state beserta CTA menuju katalog ruangan dan kantin (atau tombol reset filter).
- **Error & Conflict state (409/422)**:
  - Saat terjadi bentrok slot (`BookingConflictException`), controller mengembalikan error pada key `booking` dengan `withInput()`, sehingga input user (`purpose`, `participant_count`, `contact_phone`) tetap terjaga.
  - Banner konflik tampil dekat pemilihan waktu disertai tombol **"Pilih slot lain & segarkan ketersediaan"** yang memanggil `availability.refresh()`.
- **Konsistensi Label & Badge**:
  - Seluruh waktu ditampilkan dalam zona waktu lokal `Asia/Jakarta (WIB)`.
  - `BadgeStatus` menampilkan warna, titik indikator, dan label bahasa Indonesia untuk seluruh status (`pending`, `approved`, `checked_in`, `completed`, `cancelled`, `rejected`, `expired`, `no_show`, `draft`).

## 3. Responsivitas & Aksesibilitas (1287 px & 360 px)

- **Desktop (1287 px)**:
  - `BookingWizard` dan `CreateCanteen` memakai layout dua kolom (`lg:grid-cols-[1.5fr_1fr]`) dengan ringkasan & aturan booking di sidebar.
  - `Bookings/Index` menampilkan tabel operasional lengkap dengan pagination server-side.
- **Mobile (360 px)**:
  - Wizard dan form kantin jatuh ke satu kolom penuh (`grid` responsif tanpa elemen lebar tetap yang memicu horizontal overflow).
  - `Bookings/Index` otomatis beralih dari tabel menjadi daftar kartu (`md:hidden`).
  - `CancelReservationModal` memakai Headless UI `Dialog` (focus trap, tutup dengan `ESC`, scroll lock).
- **Catatan verifikasi browser**:
  - Seluruh journey end-to-end (ruangan, kantin, filter riwayat, detail, pembatalan, dan konflik mempertahankan input) terverifikasi otomatis pada `tests/Browser/BookingJourneyTest.php` dan `tests/Feature/Booking/CancelReservationTest.php`.
  - Pengujian langsung lewat Chrome DevTools tidak dapat tersambung pada lingkungan ini karena Chrome remote debugging belum aktif (`DevToolsActivePort` tidak tersedia); verifikasi visual manual di Chrome disarankan saat menjalankan `php artisan serve` + `npm run dev`.

## 4. Hasil Pengujian Otomatis

- `tests/Feature/Booking/*` + `tests/Concurrency/*` + `tests/Browser/BookingJourneyTest.php`: **41 passed (250 assertions)**
- `npm run build` (Vite 8): **sukses tanpa error**
- `vendor/bin/pint --test` & `vendor/bin/phpstan analyse`: **passed**
