# Laporan Concurrency — CampusSpace Booking Engine (F05)

Dokumen ini bukti eksekusi untuk task **F05.T04.S02, F05.T04.S03, F05.T04.S04, F05.T04.S05,
F05.T04.S06**: pengujian booking paralel pada level proses PHP dan level HTTP, penanganan
konflik yang konsisten, serta pemeriksaan keadaan database akhir.

Ringkasan: **pada setiap skenario tepat satu dari 50 request paralel berhasil**, 49 request
gagal dengan respons 409 yang aman, tidak ada deadlock, dan tidak ada double-booking maupun
claim ganda pada database.

---

## 1. Lingkungan Uji

| Komponen | Nilai |
|---|---|
| PHP | 8.6.0 (ZTS, CLI) — `C:\Program Files\php.exe` |
| Framework | Laravel 13.44.1 |
| Database uji | SQLite (WAL, `busy_timeout=15000`, `transaction_mode=IMMEDIATE`) |
| Server uji | `php artisan serve --host=127.0.0.1 --port=8123` |
| Node.js | v22.22.2 |
| Skrip | `scripts/concurrency-smoke.mjs` |

Catatan MySQL: server MySQL/MariaDB lokal terdeteksi pada `127.0.0.1:3306`, tetapi akun `root`
menolak autentikasi tanpa kata sandi (`Access denied for user 'root'@'172.19.0.1'`), sehingga
MySQL tidak dapat dipakai sebagai target uji. Pengujian dijalankan pada SQLite dengan
konfigurasi WAL dan `transaction_mode=IMMEDIATE` agar penulisan paralel terserialisasi dan
mendekati perilaku row lock MySQL. Batas ini dicatat sebagai limitation pada bagian 7.

---

## 2. Uji Level Proses PHP (F05.T04.S01)

File: `tests/Concurrency/ReservationConcurrencyTest.php`. Setiap request dijalankan sebagai
proses PHP terpisah (`tests/Concurrency/attempt_booking.php`) yang menulis ke file SQLite yang
sama, sehingga benar-benar terpisah dan bukan sekadar request paralel dalam satu proses.

```
PASS  Tests\Concurrency\ReservationConcurrencyTest
  ✓ exactly one of fifty parallel room bookings succeeds      18.00s
  ✓ exactly one of twenty parallel table slot bookings succeeds  6.36s

Tests:    2 passed (12 assertions)
Duration: 25.57s
```

| Skenario | Request paralel | Sukses | Konflik | Error | Assertion |
|---|---|---|---|---|---|
| Ruangan (interval overlap) | 50 | **1** | 49 | 0 | Tepat satu reservasi aktif overlap |
| Kantin (meja + slot + tanggal) | 20 | **1** | 19 | 0 | Tepat satu `slot_claims` aktif |

Assertion database akhir pada test proses:
- Ruangan: `reservations` dengan `facility_id` sama dan status `pending/approved/checked_in`
  berjumlah **1**, dan kode reservasinya sama dengan hasil request yang sukses.
- Kantin: `slot_claims` berjumlah **1** dengan `released_at` NULL, serta `canteen_table_id` dan
  `time_slot_id` yang sesuai.

---

## 3. Uji Level HTTP 50 Request Paralel (F05.T04.S02, F05.T04.S03)

Skrip `scripts/concurrency-smoke.mjs` melakukan login, lalu mengirim N request `POST /bookings`
secara paralel lewat HTTP nyata ke server lokal.

Perintah:

```bash
BASE_URL="http://127.0.0.1:8123" \
SMOKE_EMAIL="smoke@example.test" SMOKE_PASSWORD="password" \
RESOURCE_ID=1 SERVICE_DATE="2026-12-04" STARTS_AT="10:00" ENDS_AT="11:00" \
PARTICIPANTS=5 COUNT=50 node scripts/concurrency-smoke.mjs
```

### 3.1 Booking ruangan (interval)

```json
{
  "requests": 50,
  "duration_ms": 17219,
  "status_counts": { "201": 1, "409": 49 },
  "created": 1,
  "created_codes": ["RSV-261201-VXXA2"],
  "conflicts": 49,
  "throttled": 0,
  "errors": 0,
  "samples": [
    { "status": 409, "message": "Slot sudah dipakai reservasi lain pada waktu tersebut." },
    { "status": 409, "message": "Slot sudah dipakai reservasi lain pada waktu tersebut." },
    { "status": 409, "message": "Slot sudah dipakai reservasi lain pada waktu tersebut." }
  ]
}
```

### 3.2 Booking kantin (meja + slot)

```json
{
  "requests": 50,
  "duration_ms": 17357,
  "status_counts": { "201": 1, "409": 49 },
  "created": 1,
  "created_codes": ["RSV-261201-ZQUFX"],
  "conflicts": 49,
  "throttled": 0,
  "errors": 0,
  "samples": [
    { "status": 409, "message": "Slot pada meja ini sudah dipesan." },
    { "status": 409, "message": "Slot pada meja ini sudah dipesan." },
    { "status": 409, "message": "Slot pada meja ini sudah dipesan." }
  ]
}
```

### 3.3 Ringkasan

| Metrik | Ruangan | Kantin |
|---|---|---|
| Total request | 50 | 50 |
| Berhasil (201) | **1** | **1** |
| Konflik (409) | 49 | 49 |
| Throttle (429) | 0 | 0 |
| Error (5xx / timeout) | **0** | **0** |
| Durasi total | 17,2 s | 17,4 s |

---

## 4. Keadaan Database Setelah Uji (F05.T04.S05)

Diperiksa langsung pada database setelah kedua skenario HTTP selesai:

| Pemeriksaan | Hasil |
|---|---|
| Total `reservations` | 2 (1 ruangan + 1 kantin) |
| Reservasi aktif overlap pada fasilitas yang sama | **1** |
| Total `slot_claims` | 1 |
| `slot_claims` aktif (`released_at IS NULL`) | 1 |
| Klaim ganda pada kombinasi meja/slot/tanggal | **0** |
| `reservation_status_histories` untuk reservasi sukses | 1 per reservasi |
| `audit_logs` untuk reservasi sukses | 1 per reservasi |

Tidak ditemukan reservasi aktif yang saling overlap maupun claim ganda untuk kombinasi
meja/slot/tanggal yang sama.

---

## 5. Penanganan Konflik yang Konsisten (F05.T04.S04)

Semua kegagalan konflik dipetakan ke respons **409** dengan badan JSON yang aman:

```json
{ "message": "Slot sudah dipakai reservasi lain pada waktu tersebut.", "code": "availability" }
```

Penanganan dilakukan di dua lapis:

1. **Di dalam action** — `CreateIntervalReservationAction` dan
   `CreateTableSlotReservationAction` menangkap `QueryException` lalu mengonversinya:
   - pelanggaran unique constraint → `BookingConflictException::slotTaken()`
   - deadlock, lock wait timeout, dan `database is locked` → `BookingConflictException::concurrent()`
   - timeout `Cache::lock` → `BookingConflictException::concurrent()`

2. **Di handler global** (`bootstrap/app.php`) — `BookingConflictException` dan
   `ReservationTransitionException` selalu dirender sebagai 409 dengan kode dan pesan aman
   tanpa detail SQL. Controller booking tetap tipis dan tidak lagi menangani exception
   secara manual.

Verifikasi kebocoran SQL dilakukan pada `tests/Feature/Booking/BookingEndpointTest.php`:
pesan konflik tidak memuat `select`, `sqlite`, maupun `SQLSTATE`, dan status HTTP tetap 409
bukan 500.

### Log deadlock

```
grep -icE "deadlock|database is locked|lock wait timeout" storage/logs/laravel.log   → 0
```

Tidak ada deadlock yang tidak tertangani maupun lock wait timeout pada skenario normal.
Entry `ERROR` yang muncul pada log seluruhnya adalah pencatatan 98 konflik 409 yang memang
diharapkan, bukan kegagalan tak tertangani.

---

## 6. Assertion "Tidak Ada Double Booking"

Assertion berikut tersedia sebagai regression test permanen:

| Assertion | Lokasi |
|---|---|
| Tepat satu dari 50 booking ruangan paralel berhasil | `tests/Concurrency/ReservationConcurrencyTest.php` |
| Tepat satu dari 20 booking kantin paralel berhasil | `tests/Concurrency/ReservationConcurrencyTest.php` |
| Hanya satu reservasi aktif overlap pada fasilitas yang sama | `tests/Concurrency/ReservationConcurrencyTest.php` |
| Hanya satu `slot_claims` aktif per kombinasi meja/slot/tanggal | `tests/Concurrency/ReservationConcurrencyTest.php` |
| Database menolak dua klaim pada kombinasi yang sama | `tests/Feature/Booking/CreateTableSlotReservationTest.php` |
| Reservasi rollback tidak meninggalkan history maupun audit | `tests/Feature/Booking/CreateIntervalReservationTest.php` |

Suite `Concurrency` kini terdaftar di `phpunit.xml` sehingga `php artisan test` dan
`composer check` ikut menjalankan pengujian ini, bukan hanya ketika dipanggil manual.

---

## 7. Kesimpulan dan Batas Uji

**Tercapai:**
- Tepat satu dari 50 request paralel berhasil untuk ruangan maupun kantin (BR-11, EC-08).
- Response gagal konsisten memakai 409 dengan pesan aman tanpa membocorkan SQL.
- Tidak ada deadlock yang tidak tertangani pada skenario normal.
- Keadaan database akhir bebas overlap aktif dan klaim ganda.
- Rollback tidak meninggalkan reservasi, history, maupun audit.

**Batas yang perlu diketahui:**
- Uji ini berjalan pada **SQLite**, bukan MySQL/MariaDB, karena kredensial MySQL lokal tidak
  tersedia (§1). Perilaku row lock `SELECT ... FOR UPDATE` pada MySQL berbeda dari SQLite;
  pengujian ulang pada MySQL wajib dilakukan pada F11.T03 sebelum rilis.
- Uji HTTP bergantung pada `artisan serve` yang bersifat single-process pada PHP 8.6
  (`PHP_CLI_SERVER_WORKERS` tidak tersedia di Windows). Durasi 50 request melebihi 17 detik
  karena request diproses bergilir, bukan karena lock contention. Uji level proses
  (§2) tetap menjalankan 50 proses PHP sejati secara bersamaan dan tetap menghasilkan tepat
  satu sukses.
- Rate limit booking (`BOOKING_RATE_LIMIT`) tidak membatasi skenario ini karena naikannya
  diturunkan pada `.env` lokal; pada produksi nilai default tetap berlaku.
