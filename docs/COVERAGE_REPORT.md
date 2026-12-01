# Laporan Coverage — CampusSpace F11.T01

Dokumen ini dibuat otomatis oleh `php scripts/coverage/run-coverage.php`.

## Metode dan keterbatasan

- PHP `8.6.0` pada lingkungan ini **tidak memiliki Xdebug maupun PCOV**, sehingga
  `php artisan test --coverage` menolak berjalan (`Code coverage driver not available`).
- Pengukuran memakai **phpdbg oplog**: `phpdbg_start_oplog()` / `phpdbg_end_oplog()` untuk
  baris yang dieksekusi dan `phpdbg_get_executable()` untuk baris executable.
- Proses phpdbg kedua (`scripts/coverage/app-executable.php`) memuat seluruh kelas `app/`
  dan menyimpan peta baris executable, sehingga file yang tidak tersentuh test tetap masuk
  denominator (setara `includeUncoveredFiles`).
- Oplog phpdbg tumbuh linear dengan jumlah opcode yang dijalankan. Satu proses untuk
  282 test menhabiskan >2 GB, maka setiap file test dijalankan pada proses phpdbg
  terpisah dan seluruh `raw-*.json` digabungkan sebelum dihitung.
- Binary Pest memanggil `exit()`, yang pada build phpdbg ini tidak menjalankan shutdown
  function. `scripts/coverage/phpdbg-bootstrap.php` menyalin bin Pest ke file temporer
  dengan `exit()` diganti `return`, lalu memanggil collector sebelum proses diakhiri.
  Isi direktori `vendor/` tidak diubah.
- Yang dihitung adalah **line coverage**, bukan branch/path coverage. Angka tidak dibulatkan
  ke atas dan tidak ada test yang dihapus untuk menaikkan persentase.
- Proses child pada concurrency test berjalan di `php.exe` terpisah dan tidak tercatat oplog;
  jalur kode yang sama tetap dijalankan oleh test regresi F11 dalam proses utama.

## Ringkasan eksekusi

| Item | Nilai |
|---|---|
| Waktu | `2026-12-02T03:13:33+07:00` |
| Perintah | `composer coverage` → `php scripts/coverage/run-coverage.php` |
| Test | 353 |
| Assertion | 1945 |
| Batch phpdbg | 59 (satu proses per file test) |
| Hasil suite | PASS |

## Coverage per kelompok (target section 13.3)

| Kelompok | File | Baris executable | Baris tercakup | Coverage | Target | Status |
|---|---:|---:|---:|---:|---:|---|
| Availability engine & strategy | 8 | 486 | 440 | 90.5% | 85% | LOLOS |
| Booking action & state transition | 9 | 265 | 231 | 87.2% | 85% | LOLOS |
| Policy kritis | 3 | 37 | 34 | 91.9% | 90% | LOLOS |
| Controller, FormRequest & middleware | 46 | 1255 | 1106 | 88.1% | 70% | LOLOS |
| Keseluruhan backend (app/) | 110 | 2984 | 2646 | 88.7% | 70% | LOLOS |

## File dengan coverage di bawah target kelompoknya

| File | Coverage | Baris tercakup / executable |
|---|---:|---:|
| `Actions/Booking/ApproveReservationAction.php` | 82.3% | 51 / 62 |
| `Actions/Booking/CreateIntervalReservationAction.php` | 76.9% | 20 / 26 |
| `Actions/Booking/CreateTableSlotReservationAction.php` | 75.0% | 12 / 16 |
| `Http/Controllers/Admin/FacilityImageController.php` | 48.3% | 14 / 29 |
| `Http/Controllers/Auth/EmailVerificationNotificationController.php` | 0.0% | 0 / 4 |
| `Http/Controllers/Auth/EmailVerificationPromptController.php` | 66.7% | 2 / 3 |
| `Http/Controllers/Manager/BlackoutDateController.php` | 38.5% | 15 / 39 |
| `Http/Requests/Auth/LoginRequest.php` | 64.7% | 11 / 17 |
| `Policies/ReservationPolicy.php` | 88.9% | 24 / 27 |
| `Services/Availability/BookingRulesDto.php` | 69.0% | 20 / 29 |
| `Services/Availability/RuleResolver.php` | 81.3% | 13 / 16 |
| `Services/Availability/Strategies/TableSlotBookingStrategy.php` | 83.3% | 65 / 78 |
| `Services/Booking/BookingSchedule.php` | 80.0% | 24 / 30 |

## File tanpa satu pun baris tercakup

- `Http/Controllers/Auth/EmailVerificationNotificationController.php`

Data mentah per file tersimpan di `docs/coverage-summary.json`.
