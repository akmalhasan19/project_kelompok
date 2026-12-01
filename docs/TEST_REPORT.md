# Test & Concurrency Report — CampusSpace (F11)

Laporan resmi hasil pengujian regresi, coverage, performa, browser E2E, dan load test concurrency 50 request paralel untuk Release Candidate CampusSpace.

## 1. Ringkasan Suite Pengujian

| Suite / Perintah | Hasil | Detail |
|---|---|---|
| `vendor/bin/pint --test` | PASS | 0 pelanggaran style |
| `vendor/bin/phpstan analyse` | PASS | 0 error (level 5) |
| `composer regression` | PASS | 108 test, 365 assertion (BR-01…BR-20, EC-01…EC-18, Concurrency) |
| `php artisan test` | PASS | 377 test, 2.070 assertion, 0 gagal |
| `npm run build` | PASS | 1.043 modul Vite terbangun dalam 5.89s tanpa error |

## 2. Line Coverage (F11.T01 — `composer coverage`)

Metode pengukuran memakai `phpdbg` oplog pada PHP `8.6.0` (tanpa Xdebug/PCOV) per file test dengan peta executable lengkap seluruh `app/` (114 file). Detail per file tersimpan di `docs/COVERAGE_REPORT.md` dan `docs/coverage-summary.json`.

| Kelompok | Coverage Aktual | Target | Status |
|---|---:|---:|---|
| Availability engine & strategy | **90.5%** | 85% | LOLOS |
| Booking action & state transition | **87.2%** | 85% | LOLOS |
| Policy kritis | **91.9%** | 90% | LOLOS |
| Controller, FormRequest & middleware | **88.1%** | 70% | LOLOS |
| Keseluruhan backend (`app/`) | **88.7%** | 70% | LOLOS |

## 3. Traceability BR-01…BR-20 & EC-01…EC-18

Seluruh 20 business rule (positif & negatif) dan 18 edge case terpetakan ke file test aktif pada `docs/BR_EC_TRACEABILITY.md`:
- `tests/Feature/BusinessRules/RoomBookingRulesRegressionTest.php`
- `tests/Feature/BusinessRules/LifecycleRulesRegressionTest.php`
- `tests/Feature/BusinessRules/EdgeCaseRegressionTest.php`
- `tests/Feature/Concurrency/ConcurrencyRegressionTest.php`
- `tests/Feature/Hardening/SecurityAndPerformanceHardeningTest.php`
- `tests/Unit/Booking/SlotClaimServiceTest.php`

## 4. Browser E2E & Critical Flows (F11.T03.S01)

| File | Alur yang Diuji | Hasil |
|---|---|---|
| `tests/Browser/CriticalFlowsTest.php` | Login User → Booking Ruangan → Logout → Login Manager → Approve → Notifikasi → Check-in; Login User → Booking Kantin Auto-Approve → SlotClaim → Check-in | PASS (2 test, 66 assertion) |
| `tests/Browser/BookingJourneyTest.php` | Journey ruangan, journey kantin, konflik mempertahankan input user | PASS (3 test, 104 assertion) |
| `tests/Browser/AccessibilitySmokeTest.php` | Halaman kritis Guest/User/Manager/Admin + komponen UI & primitif aksesibilitas | PASS (2 test, 80 assertion) |

## 5. Performa Availability & Query N+1 (F11.T02.S05 / F11.T03.S04)

- **Availability Benchmark (1.000 reservasi):** `p95 = 93.06 ms` (target `< 500 ms` — LOLOS).
- **N+1 Verification (`SecurityAndPerformanceHardeningTest.php`):** Jumlah query pada `GET /availability`, `GET /admin` (Dashboard), dan `GET /manager/reservations` (Approval Queue) tetap konstan ketika jumlah reservasi bertambah dari 2 menjadi 10 baris.
- **Rate Limit 429:** Terverifikasi aktif pada `POST /login`, `GET /availability`, `POST /bookings`, dan `POST /bookings/{reservation}/check-in`.

## 6. Load Test Concurrency 50 Request Paralel (F11.T03.S02–S03)

Dijalankan terhadap server lokal `php artisan serve --host=127.0.0.1 --port=8011` (`BOOKING_RATE_LIMIT=200`) pada database hasil `php artisan migrate:fresh --seed` menggunakan `node scripts/concurrency-smoke.mjs`:

| Skenario | Total Request | 201 Created | 409 Conflict | 5xx / Error | Error Rate | Durasi Total | p50 | p95 | Verifikasi DB |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---|
| Kantin (`table_slot`, meja 4 kursi, 2026-12-08) | 50 | **1** (`RSV-261202-VUTYW`) | 49 | 0 | **0%** | 10.547 ms | 5.384 ms | 9.971 ms | `canteen_reservations=1`, `canteen_active_claims=1` |
| Ruangan (`interval`, 13:00–14:00, 2026-12-08) | 50 | **1** (`RSV-261202-ME2PI`) | 49 | 0 | **0%** | 10.454 ms | 5.098 ms | 10.035 ms | `room_reservations=1`, 0 overlap |

## 7. Temuan yang Diperbaiki Selama F11

1. **EC-05 (Approval konflik tanpa notifikasi pemilik):** Ditambahkan `NotificationService::notifyApprovalBlocked()` dari `ApproveReservationAction` saat revalidasi approval gagal karena konflik.
2. **Foreign key classification di `SlotClaimService::isUniqueViolation()`:** Ditambahkan guard `str_contains($message, 'foreign key')` agar pelanggaran foreign key tidak salah diklasifikasikan sebagai unique constraint violation.
3. **Rate limiting endpoint sensitif:** Ditambahkan limiter bernama `login`, `availability`, dan `check-in` melengkapi `bookings` di `AppServiceProvider` dan `config/booking.php`.
4. **Index & Caching:** Ditambahkan migration `2026_12_07_000001_add_performance_indexes_to_reservations_table.php` dan `CatalogCacheService` dengan invalidation otomatis pada event model master data.
