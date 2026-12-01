# Matriks Regresi Business Rule & Edge Case — CampusSpace F11.T01

Dokumen ini memetakan **BR-01…BR-20** (section 8.1) dan **EC-01…EC-18** (section 8.2)
ke implementasi dan test yang dapat diulang. Setiap BR memiliki minimal satu kasus
**positif** dan satu kasus **negatif**; setiap EC memiliki assertion pada perilaku yang
diharapkan. Semua test baru berada di `tests/Feature/BusinessRules/*` dan
`tests/Feature/Concurrency/*`, melengkapi suite yang sudah ada sejak F00–F10.

Perintah verifikasi:

```bash
composer regression          # suite regresi BR/EC + concurrency
php artisan test             # seluruh suite
composer coverage            # line coverage (lihat docs/COVERAGE_REPORT.md)
```

---

## 1. Business rules (BR-01…BR-20)

| BR | Aturan ringkas | Implementasi | Test positif | Test negatif |
|---|---|---|---|---|
| BR-01 | Interval ruangan tidak overlap `pending`/`approved`/`checked_in` | `IntervalBookingStrategy`, `RoomAvailabilityQuery::conflictCount`, `CreateIntervalReservationAction` | `RoomBookingRulesRegressionTest.php` → *BR-01 positive: a free interval…*, *BR-01 positive: terminal reservations never hold an interval* | *BR-01 negative: pending, approved, and checked_in intervals all block an overlap* |
| BR-02 | Buffer dua arah + jam operasional | `IntervalBookingStrategy::withinOperatingHours`, `RoomAvailabilityQuery` | *BR-02 positive: buffer and operating hours allow bookings…* | *BR-02 negative: buffer and operating hours reject…* |
| BR-03 | Blackout menolak booking baru dan memicu review | `RoomAvailabilityQuery::blackoutCount`, `Manager\BlackoutDateController`, `BlackoutDateService` | *BR-03 positive: a blackout outside the interval…*, *BR-03 positive: a blackout added after approval flags…* | *BR-03 negative: a blackout overlapping the interval…* |
| BR-04 | Minimal notice + maksimal advance | `RuleResolver`, `IntervalBookingStrategy::evaluate` | *BR-04 positive: a booking inside the notice and advance window…* | *BR-04 negative: bookings too soon or too far away…* (dataset 2 kasus) |
| BR-05 | Durasi min/max + kuota mingguan | `IntervalBookingStrategy`, `RoomAvailabilityQuery::activeCountForUser` | *BR-05 positive: duration at both allowed bounds…* (dataset 2 batas) | *BR-05 negative: duration outside the bounds…*, *BR-05 negative: the weekly quota counts only active reservations* |
| BR-06 | Peserta ≤ kapasitas ruangan/meja | `BookingRulesDto::capacity`, `IntervalBookingStrategy`, `TableSlotBookingStrategy` | *BR-06 positive: a participant count exactly at capacity…* | *BR-06 negative: participants above capacity…*; `ConcurrencyRegressionTest.php` → *BR-12 negative: inactivating a slot, a table, or exceeding seats…* |
| BR-07 | Pembatalan sebelum check-in dan sebelum cutoff | `CancelReservationAction::canCancel`, `ReservationPolicy::cancel`, `CancelReservationRequest` | *BR-07 positive: the owner cancels…*, *BR-07 positive: an admin force-cancels…* | *BR-07 negative: cancellation after the cutoff…*, *…after check-in…*, *…without a reason…* |
| BR-08 | No-show melepas slot setelah grace | `ReleaseNoShowReservationsCommand`, `StateTransitionService` | *BR-08 positive: an approved reservation with no check-in past grace…* | *BR-08 negative: reservations inside grace or already checked in…* |
| BR-09 | Transisi hanya sesuai state machine | `ReservationStatus::allowedTransitions`, `StateTransitionService::apply` | *BR-09 positive: pending to approved is a valid transition…* | *BR-09 negative: an illegal transition is rejected…* |
| BR-10 | Audit trail pada tiap perubahan status / aksi admin | `StateTransitionService::writeHistory`, `AuditLogService` | *BR-10 positive: every status change writes history and audit…* | *BR-10 negative: audit never persists passwords or tokens* |
| BR-11 | Dua request bersamaan tidak double-booking | `Cache::lock`, `lockForUpdate`, `SlotClaimService` unique claim | `ConcurrencyRegressionTest.php` → *BR-11 positive: the first of two competing interval requests wins*, *BR-11 positive: a released claim makes the same slot bookable again…* | *BR-11 negative: the losing interval request…*, *BR-11 negative: even a raw duplicate interval row…*; `tests/Concurrency/ReservationConcurrencyTest.php` (50 request paralel) |
| BR-12 | Kantin hanya slot aktif + kursi cukup | `TableSlotBookingStrategy`, `CreateTableSlotReservationAction`, `SlotClaimService` | *BR-12 positive: an active slot with enough seats is approved and claimed once* | *BR-12 negative: inactivating a slot, a table, or exceeding seats…*, *…a claimed slot…*, *…a direct duplicate claim violates the unique index* |
| BR-13 | Ruangan manual approval, kantin auto-approve | `RuleResolver`, `CreateIntervalReservationAction`, `CreateTableSlotReservationAction` | *BR-13 positive: rooms require approval while canteen slots auto approve* | *BR-13 negative: the approval default is never inverted* |
| BR-14 | Approval wajib revalidasi kapasitas/blackout/konflik | `ApproveReservationAction::revalidateFacility` / `revalidateCanteenSlot` | *BR-14 positive: approval succeeds when capacity, blackout, and conflicts are still clean* | *BR-14 negative: approval revalidates capacity and conflicts…* (dataset kapasitas + konflik) |
| BR-15 | Input tanggal ke UTC, aturan harian tetap lokal | `BookingSchedule`, `AvailabilityContext`, `UtcDateTime` | *BR-15 positive: local and ISO-8601 inputs normalize to the same UTC instant* | *BR-15 negative: invalid date or time input is rejected before any availability query* |
| BR-16 | Manager hanya fasilitas yang di-assign | `ReservationPolicy::canModerate`, `Facility::manageableBy`, `EnsureFacilityScope` | *BR-16 positive: a manager may approve a reservation of an assigned facility* | *BR-16 negative: a manager cannot approve a reservation of an unassigned facility* |
| BR-17 | Notifikasi idempotent dan tidak memblokir transaksi | `NotificationService::notify`, `SendReservationEmailJob` | *BR-17 positive: one event key produces exactly one notification and one queued email* | *BR-17 negative: retrying an email job never sends a duplicate message*; EC-15 |
| BR-18 | Check-in sekali dan hanya dalam window | `CheckInReservationAction::canCheckIn`, `StateTransitionService` | *BR-18 positive: check-in within the early window succeeds once* | *BR-18 negative: duplicate or out-of-window check-in…* |
| BR-19 | Upload hanya JPEG/PNG/WebP ≤ 2 MB | `UploadFacilityImageRequest`, `FacilityImageService` | *BR-19 positive: jpeg and png images within 2 MB are stored…* | *BR-19 negative: disallowed MIME and oversized files…* (dataset `.php` + 3 MB) |
| BR-20 | Pending hold expiry dilepas otomatis | `ExpireReservationsCommand`, `CreateIntervalReservationAction` | *BR-20 positive: a pending hold carries a 24 hour expiry* | *BR-20 negative: only overdue holds expire and the freed interval becomes available again* |

Suite lama yang tetap menjadi bukti pendukung: `tests/Unit/Availability/IntervalBookingStrategyTest.php`,
`tests/Unit/StateTransitionServiceTest.php`, `tests/Feature/Booking/*`,
`tests/Feature/Manager/*`, `tests/Feature/Notification/*`, `tests/Concurrency/ReservationConcurrencyTest.php`.

---

## 2. Edge case (EC-01…EC-18)

Seluruh baris berikut ada di `tests/Feature/BusinessRules/EdgeCaseRegressionTest.php`, kecuali
EC-08 yang juga ditegaskan di `tests/Feature/Concurrency/ConcurrencyRegressionTest.php`.

| EC | Perilaku yang diharapkan | Assertion utama pada test |
|---|---|---|
| EC-01 | Perbandingan instan benar walau timezone berganti DST | Dua instan `01:30 -04:00` / `-05:00` menjadi `05:30Z` / `06:30Z`, urutan tetap, tanggal lokal tidak bergeser |
| EC-02 | Booking melewati tengah malam | DB menyimpan `16:30:00` → `17:30:00` UTC, `ends_at > starts_at`, `service_date` lokal |
| EC-03 | Booking melintasi jam tutup ditolak | `20:00–21:00` tersedia, `20:30–21:30` ditolak dengan alasan jam operasional |
| EC-04 | Slot kantin penuh tidak mengganggu approval ruangan lain | Approval ruangan 200, jumlah claim kantin tetap 1 |
| EC-05 | Slot penuh setelah `pending` → approval ditolak + user dinotifikasi | 409 `availability`, status tetap `pending`, 1 notifikasi `approval_blocked` |
| EC-06 | Cancel setelah check-in | User 403; admin force-cancel 200 + alasan + 1 audit |
| EC-07 | Expiry vs approval race | Scheduler menang → approval 409; approval menang → scheduler tidak mengubah status; masing-masing tepat 1 audit |
| EC-08 | Dua user memesan meja + slot sama | Tepat 1 reservasi dan 1 `slot_claims` aktif |
| EC-09 | Blackout ditambahkan setelah approved | Status tetap `approved`, notifikasi `blackout_impact` terkirim, session `warning` |
| EC-10 | Buffer membuat dua booking tampak bersinggungan | `11:10` ditolak, `11:20` diterima |
| EC-11 | Kuota hanya menghitung status aktif | 4 status terminal tidak mengurangi kuota; setelah diubah `pending`, kuota penuh |
| EC-12 | Peserta melebihi kapasitas | 409 dengan pesan `kapasitas fasilitas`, tidak ada reservasi |
| EC-13 | Check-in ganda | Request kedua 409, audit `checked_in` tetap 1, history tetap 1 |
| EC-14 | No-show berjalan bersamaan check-in | Scheduler menang → check-in 409; check-in menang → scheduler tidak menulis transisi kedua |
| EC-15 | Email gagal tetapi booking sukses | Reservasi tetap 1, `emailed_at` masih `null` (retryable), job `tries=3`, `backoff=[10,30,60]` |
| EC-16 | Upload file berbahaya | Validasi `image` gagal, 0 record, storage kosong |
| EC-17 | Input tanggal tidak valid | 422 `service_date`, tidak ada query `from "reservations"`, 0 reservasi |
| EC-18 | `closes_at <= opens_at` dianggap overnight | `isOvernight()` true, `01:00–01:30` diterima, `03:00–03:30` ditolak |

---

## 3. Perubahan kode yang ditemukan saat regresi

| Temuan | Perbaikan | Bukti |
|---|---|---|
| EC-05: approval yang gagal karena konflik hanya mengembalikan 409 tanpa memberi tahu pemilik reservasi | `NotificationService::notifyApprovalBlocked()` + `ApproveReservationAction` menangkap `BookingConflictException` di luar transaksi yang sudah di-rollback, lalu mengirim notifikasi in-app idempotent (`approval_blocked`) sebelum melempar ulang exception | EC-05, BR-14 negative |

Perubahan ini tidak mengubah status dari controller; notifikasi tetap berada di lapisan
action/service, dan controller `Manager\ReservationController` tetap tipis.

---

## 4. Ringkasan jumlah test baru

| File | Test (termasuk dataset) |
|---|---:|
| `tests/Feature/BusinessRules/RoomBookingRulesRegressionTest.php` | 30 |
| `tests/Feature/BusinessRules/LifecycleRulesRegressionTest.php` | 24 |
| `tests/Feature/BusinessRules/EdgeCaseRegressionTest.php` | 18 |
| `tests/Feature/Concurrency/ConcurrencyRegressionTest.php` | 10 |
| **Total** | **82** |

Angka di atas dihitung dari nama test dikali jumlah dataset; angka pasti selalu mengikuti
output `php artisan test` / `composer regression` yang disimpan di `docs/TEST_REPORT.md`.
