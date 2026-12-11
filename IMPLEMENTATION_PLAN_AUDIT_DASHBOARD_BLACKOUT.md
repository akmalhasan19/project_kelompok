# Implementation Plan — Audit Log Explorer Admin, Dashboard Live Role-Aware, dan Resolusi Dampak Blackout

> Sumber desain: `docs/superpowers/specs/2026-12-11-live-dashboard-audit-log-blackout-resolution-design.md`
> File ini adalah checklist eksekusi. Centang **[ ]** = belum, **[x]** = selesai.
> Aturan tracking: centang sub-task saat selesai dikerjakan, centang task saat semua sub-task-nya selesai, dan centang fase saat semua task-nya selesai.

## Konvensi sebelum mulai (berlaku untuk semua fase)

- Kerjakan selalu di branch fitur, jangan langsung di `main`; satu fase = satu branch = satu PR bila memungkinkan.
- PHP lokal dijalankan dengan `C:/xampp/php/php.exe` (tidak ada di PATH). Contoh: `C:/xampp/php/php.exe artisan test --compact --filter=...`
- Setiap perubahan PHP ditutup dengan `C:/xampp/php/php.exe vendor/bin/pint --format agent`, lalu `C:/xampp/php/php.exe vendor/bin/phpstan analyse --memory-limit=512M`, lalu test terkait.
- Test baru dibuat dengan `C:/xampp/php/php.exe artisan make:test --pest <NamaTest> --no-interaction` (tanpa awalan folder `Feature/` pada nama).
- State factory yang tersedia: `Reservation` (`pending`, `approved`, `checkedIn`, `cancelled`, `expired`, `completed`, `rejected`, `noShow`) dan `User` (`admin`, `manager`, `canteenStaff`, `user`).
- Prinsip yang tidak boleh dilanggar: seluruh perubahan status hanya lewat `StateTransitionService`; controller tipis; logika di Action/Service; FormRequest untuk mutasi/filter; `ReservationPolicy::forceCancel()` dan `cancel()` tidak diubah; tidak ada dependency Composer/npm baru.

---

- [x] **Fase 1 — Audit Log Explorer Admin (§5.2 desain)**

  - [x] **Task 1.1 — Migrasi index performa pada tabel `audit_logs`**
    - [x] Buat migrasi aditif dengan `C:/xampp/php/php.exe artisan make:migration add_action_and_created_at_indexes_to_audit_logs_table --table=audit_logs --no-interaction`
    - [x] Tambahkan index komposit `['action', 'created_at']` (`audit_logs_action_created_at_index`) dan index `['created_at']` (`audit_logs_created_at_index`) pada `up()`, serta drop keduanya pada `down()`
    - [x] Jalankan migrasi lokal dengan `C:/xampp/php/php.exe artisan migrate` dan pastikan sukses tanpa error

  - [x] **Task 1.2 — Daftarkan Gate `audit.view`**
    - [x] Di `app/Providers/AppServiceProvider.php` dalam `boot()`, tambahkan `Gate::define('audit.view', fn (User $user) => $user->can('audit.view'));` sejajar dengan `manage-users` dan `verify-canteen`
    - [x] Verifikasi `RolePermissionSeeder` tetap memberikan permission `audit.view` hanya kepada role `Admin`

  - [x] **Task 1.3 — Buat FormRequest `Admin\AuditLogFilterRequest`**
    - [x] Buat `app/Http/Requests/Admin/AuditLogFilterRequest.php` dengan `C:/xampp/php/php.exe artisan make:request Admin/AuditLogFilterRequest --no-interaction`
    - [x] Implementasikan `authorize(): bool` mengembalikan `Gate::allows('audit.view')`
    - [x] Definisikan rules: `action` (`nullable|string|max:80`), `auditable_type` (`nullable|string|in:Reservation,BlackoutDate,User,Facility,Canteen`), `actor` (`nullable|string|max:100`), `from` (`nullable|date_format:Y-m-d`), `to` (`nullable|date_format:Y-m-d|after_or_equal:from`), `q` (`nullable|string|max:100`) beserta pesan validasi Bahasa Indonesia

  - [x] **Task 1.4 — Buat `Admin\AuditLogController` dan route `/admin/audit-logs`**
    - [x] Buat `app/Http/Controllers/Admin/AuditLogController.php` dengan `C:/xampp/php/php.exe artisan make:controller Admin/AuditLogController --no-interaction`
    - [x] Implementasikan `index(AuditLogFilterRequest $request): Response`: panggil `Gate::authorize('audit.view')`, bangun query `AuditLog::query()->with('user:id,name,email')->latest('id')`
    - [x] Terapkan filter tervalidasi: `action` (exact match), `auditable_type` (cocokkan FQCN model seperti `App\Models\Reservation`), `actor` (jika `'system'` → `whereNull('user_id')`, selain itu `whereHas('user', ...)` `LIKE` pada `name`/`email`), `from`/`to` (konversi awal/akhir hari `Asia/Jakarta` ke UTC pada `created_at`), dan `q` (jika numerik cocokkan `auditable_id`, plus `LIKE` pada `ip_address` atau `action`)
    - [x] Paginasi `20` per halaman dengan `withQueryString()`, format timestamp `created_at_local` (WIB), sertakan `auditable_url` (`route('bookings.show', $log->auditable_id)` khusus `Reservation`), `old_values`, `new_values`, `ip_address`, `user_agent`
    - [x] Sertakan props `filters`, `actionOptions` (distinct `action` di DB, urut alfabetis), dan `auditableTypeOptions`
    - [x] Daftarkan route `GET /admin/audit-logs` (`admin.audit-logs.index`) di dalam grup `role:Admin` pada `routes/web.php`
    - [x] Jalankan `C:/xampp/php/php.exe artisan route:list --name=admin.audit-logs` untuk memastikan route terdaftar

  - [x] **Task 1.5 — Buat UI `Pages/Admin/AuditLogs/Index.jsx` dan perbaiki tautan navigasi**
    - [x] Buat `resources/js/Pages/Admin/AuditLogs/Index.jsx` dengan bar filter (Aksi, Tipe Resource, Aktor/Sistem, Dari Tanggal, Sampai Tanggal, Kata Kunci ID/IP) dan tombol Reset
    - [x] Tampilkan tabel responsif (Waktu WIB, Aktor, Badge Aksi, Target Resource + link bila Reservasi, IP Address, tombol "Detail") beserta paginasi mengikuti pola `Admin/Users/Index.jsx`
    - [x] Buat modal detail (pakai ulang `Modal` yang ada) menampilkan metadata (`ip_address`, `user_agent`, `created_at_local`) dan dua kolom berdampingan **Nilai Lama (`old_values`)** vs **Nilai Baru (`new_values`)** dalam format JSON rapi (`JSON.stringify(..., null, 2)`), dengan fallback `"—"` bila kosong
    - [x] Di `resources/js/Pages/Admin/Dashboard.jsx` (sekitar baris 397–402), ubah tautan **"Lihat Semua →"** dari `route('admin.reports.index')` ke `route('admin.audit-logs.index')`
    - [x] Di `resources/js/Components/ResponsiveNav.jsx`, tambahkan menu **"Audit Log"** (`route('admin.audit-logs.index')`) pada `adminLinks` (desktop sidebar) dan `MobileDrawer`

  - [x] **Task 1.6 — Test fitur Audit Log Explorer**
    - [x] Buat `tests/Feature/Admin/AuditLogExplorerTest.php` dengan `C:/xampp/php/php.exe artisan make:test --pest Admin/AuditLogExplorerTest --no-interaction`
    - [x] Uji otorisasi: guest (redirect login), `User`, `Manager`, dan `CanteenStaff` menerima 403
    - [x] Uji akses Admin: halaman merender log lengkap dengan `old_values` dan `new_values`
    - [x] Uji semua filter: `action`, `auditable_type`, `actor=system`, `actor=<nama/email>`, `from`/`to` (termasuk batas hari WIB/UTC), dan `q` (ID numerik & IP)
    - [x] Uji validasi gagal: `to < from` dan `auditable_type` tak dikenal menghasilkan 422
    - [x] Uji privasi: field sensitif yang disaring `AuditLogService::sanitize()` tidak pernah bocor di payload response
    - [x] Jalankan `C:/xampp/php/php.exe vendor/bin/pest --compact tests/Feature/Admin/AuditLogExplorerTest.php`

  - [x] **Task 1.7 — Verifikasi Fase 1**
    - [x] `C:/xampp/php/php.exe vendor/bin/pint --format agent`
    - [x] `C:/xampp/php/php.exe vendor/bin/phpstan analyse --memory-limit=512M`
    - [x] `C:/xampp/php/php.exe vendor/bin/pest --compact tests/Feature/Admin tests/Feature/AuditLogTest.php tests/Feature/AuditTrailTest.php`
    - [x] `npm run build` sukses
    - [x] Commit dengan pesan `feat(admin): halaman audit log explorer dengan filter dan diff`

---

- [x] **Fase 2 — Dashboard Pendaratan yang Hidup & Role-Aware (§5.1 desain)**

  - [x] **Task 2.1 — Ekstrak `UserBookingSummaryService` dari `BookingController`**
    - [x] Buat `app/Services/Booking/UserBookingSummaryService.php` dengan `C:/xampp/php/php.exe artisan make:class Services/Booking/UserBookingSummaryService --no-interaction`
    - [x] Pindahkan logika perhitungan kuota mingguan (`weekly_active_count`, `weekly_quota_limit = 3`), jumlah status aktif (`pending_count`, `approved_count`, `checked_in_count`), dan `nearest_reservation` (status `approved`/`checked_in`/`pending`, `ends_at >= now UTC`, prioritas `approved` → `checked_in` → `pending`) ke method `forUser(User $user): array`
    - [x] Sertakan flag aksi pada `nearest_reservation`: `can_check_in` (via `Gate` + `CheckInReservationAction::canCheckIn()`), `can_complete` (via `Gate` + `CompleteReservationAction::canComplete()`), dan `has_qr_pass`
    - [x] Refaktor `app/Http/Controllers/BookingController.php@index` untuk memanggil `UserBookingSummaryService` (pertahankan bentuk props `summary` pada `Bookings/Index` agar tidak ada breaking change)
    - [x] Jalankan test regresi booking: `C:/xampp/php/php.exe vendor/bin/pest --compact tests/Feature/Booking`

  - [x] **Task 2.2 — Buat `DashboardController` dan ganti closure `/dashboard`**
    - [x] Buat `app/Http/Controllers/DashboardController.php` dengan `C:/xampp/php/php.exe artisan make:controller DashboardController --invokable --no-interaction`
    - [x] Di `__invoke(Request $request): Response`, selalu sertakan `bookingSummary` dari `UserBookingSummaryService::forUser($user)`
    - [x] Hitung `canteenSummary` **hanya** bila `$user->can('canteen.verify')`: `assigned_canteens_count`, `approved_today`, `checked_in_today` (ter-scope pada kantin aktif assignan, atau semua kantin aktif untuk Admin)
    - [x] Hitung `managerSummary` **hanya** bila `$user->can('reservation.approve')`: `assigned_facilities_count`, `pending_count`, `approved_today` (ter-scope pada `Facility::manageableBy($user)`, atau global untuk Admin; kembalikan `0` bila Manager tanpa assignan)
    - [x] Hitung `adminSummary` **hanya** bila `$user->hasRole('Admin')`: `active_today` (total holding hari ini WIB) dan `audit_logs_today` (jumlah `audit_logs` hari ini WIB)
    - [x] Ganti closure `Route::get('/dashboard', ...)` di `routes/web.php` (baris 89–91) menjadi `Route::get('/dashboard', DashboardController::class)->name('dashboard');`

  - [x] **Task 2.3 — Perbarui UI `resources/js/Pages/Dashboard.jsx`**
    - [x] Terima props `bookingSummary`, `canteenSummary`, `managerSummary`, `adminSummary`
    - [x] Tambahkan seksi **Jadwal Terdekat & Kuota Mingguan** tepat di bawah header sambutan:
      - [x] Kartu Kuota Mingguan menampilkan `weekly_active_count / weekly_quota_limit` dengan progress bar dan ringkasan angka `pending` / `approved` / `checked_in`
      - [x] Kartu Jadwal Terdekat menampilkan detail `nearest_reservation` + badge "Hari Ini", tombol aksi langsung (`Check-in` via `router.post(route('bookings.check-in', id))`, `Selesai Sekarang` via `router.post(route('bookings.complete', id))`, `Lihat QR Pass` / `Lihat Detail` ke `bookings.show`), serta empty state sopan bila belum ada jadwal aktif
    - [x] Tambahkan seksi **Ringkasan Operasional** kondisional sesuai peran:
      - [x] Kartu `CanteenStaff` (tampil bila `canteenSummary !== null`): angka menunggu check-in & sedang berlangsung hari ini + tombol utama **"Buka Scanner Kantin →"** (`route('canteen.scanner.index')`)
      - [x] Kartu `Manager` (tampil bila `managerSummary !== null`): badge antrean `pending_count` + jadwal hari ini + tautan ke `manager.reservations.index` dan `manager.index`
      - [x] Kartu `Admin` (tampil bila `adminSummary !== null`): angka aktivitas hari ini + tautan cepat ke `admin.index`, `admin.audit-logs.index`, dan `admin.users.index`
    - [x] Pertahankan 3 kartu katalog utama (`Booking Saya`, `Katalog Ruangan`, `Kantin Kampus`) dengan gaya visual konsisten

  - [x] **Task 2.4 — Test fitur Dashboard Live Role-Aware**
    - [x] Buat `tests/Feature/DashboardTest.php` dengan `C:/xampp/php/php.exe artisan make:test --pest DashboardTest --no-interaction`
    - [x] Uji `User` biasa: `bookingSummary` akurat (`nearest_reservation`, `weekly_active_count`, `can_check_in`/`can_complete`), sedangkan `canteenSummary`, `managerSummary`, `adminSummary` semuanya `null`
    - [x] Uji `CanteenStaff`: `canteenSummary` hanya menghitung booking hari ini dari kantin assignannya (booking kantin lain tidak bocor)
    - [x] Uji `Manager`: `managerSummary` hanya menghitung pending & approved hari ini dari fasilitas `facility_user`-nya; Manager tanpa assignan mendapat `0` tanpa error
    - [x] Uji `Admin`: menerima seluruh summary (`bookingSummary`, `canteenSummary`, `managerSummary`, `adminSummary`) dengan angka akurat
    - [x] Jalankan `C:/xampp/php/php.exe vendor/bin/pest --compact tests/Feature/DashboardTest.php`

  - [x] **Task 2.5 — Verifikasi Fase 2**
    - [x] `C:/xampp/php/php.exe vendor/bin/pint --format agent`
    - [x] `C:/xampp/php/php.exe vendor/bin/phpstan analyse --memory-limit=512M`
    - [x] `C:/xampp/php/php.exe vendor/bin/pest --compact tests/Feature/DashboardTest.php tests/Feature/Booking`
    - [x] `npm run build` sukses
    - [x] Commit dengan pesan `feat(dashboard): dashboard live role-aware dan shortcut scanner kantin`

---

- [ ] **Fase 3 — Alur Resolusi Dampak Blackout (§5.3 desain)**

  - [ ] **Task 3.1 — Tambahkan helper batch & overlap pada `BlackoutDateService`**
    - [ ] Di `app/Services/BlackoutDateService.php`, tambahkan `overlapsReservation(BlackoutDate $blackout, Reservation $reservation): bool` yang memeriksa kesamaan `facility_id` dan irisan waktu UTC (`starts_at < blackout.ends_at && ends_at > blackout.starts_at`)
    - [ ] Tambahkan `affectedReservationsByBlackout(Collection $blackouts): array` (key = `blackout_id`, value = `Collection<int, Reservation>`) menggunakan **satu query** untuk seluruh fasilitas pada koleksi blackout dengan batas `[min(starts_at), max(ends_at)]`, eager-load `user:id,name,email,nim_nip`, lalu kelompokkan per blackout di PHP (hindari N+1)

  - [ ] **Task 3.2 — Tambahkan `ReservationPolicy::resolveBlackoutImpact()`**
    - [ ] Di `app/Policies/ReservationPolicy.php`, tambahkan method `resolveBlackoutImpact(User $user, Reservation $reservation): bool` yang mendelegasikan ke `$this->canModerate($user, $reservation)`
    - [ ] **Wajib:** jangan mengubah `cancel()` maupun `forceCancel()` — kontrak EC-06 bahwa hanya Admin yang boleh force-cancel sembarang reservasi harus tetap terjaga

  - [ ] **Task 3.3 — Buat `ResolveBlackoutReservationAction` dan `ResolveBlackoutReservationRequest`**
    - [ ] Buat `app/Actions/Booking/ResolveBlackoutReservationAction.php` dengan `C:/xampp/php/php.exe artisan make:class Actions/Booking/ResolveBlackoutReservationAction --no-interaction`
    - [ ] Implementasikan `execute(BlackoutDate $blackout, Reservation $reservation, User $actor, ?string $reason = null): Reservation` di dalam `DB::transaction()` + `lockForUpdate()` pada baris reservasi
    - [ ] Di dalam transaksi: verifikasi ulang `BlackoutDate` masih ada di DB dan `BlackoutDateService::overlapsReservation($lockedBlackout, $current)` bernilai `true`; bila tidak, lempar `BookingConflictException` (409)
    - [ ] Tangani status saat ini:
      - [ ] `Pending` → `StateTransitionService::apply(..., ReservationStatus::Rejected, $actor, $resolvedReason, ['blackout_id' => $blackout->getKey(), 'triggered_by' => 'blackout:resolve'])`, lalu `DB::afterCommit()` men-dispatch `ReservationRejected`
      - [ ] `Approved` → `StateTransitionService::apply(..., ReservationStatus::Cancelled, $actor, $resolvedReason, ['blackout_id' => $blackout->getKey(), 'triggered_by' => 'blackout:resolve'])`, lalu `DB::afterCommit()` men-dispatch `ReservationCancelled` (tanpa cutoff 2 jam)
      - [ ] `CheckedIn` → lempar `BookingConflictException` (409) dengan pesan: `'Reservasi sedang berlangsung (check-in). Selesaikan pemakaian atau hubungi Admin untuk force-cancel.'`
      - [ ] Status terminal lain → lempar `BookingConflictException` (409)
    - [ ] Buat `app/Http/Requests/ResolveBlackoutReservationRequest.php` dengan rule `reason => ['nullable', 'string', 'max:255']`

  - [ ] **Task 3.4 — Endpoint controller, payload dampak, dan flash warning**
    - [ ] Di `app/Http/Controllers/Admin/BlackoutDateController.php`:
      - [ ] Perbarui `store()` agar menghitung `$service->affectedReservations($blackout)->count()` dan mem-flash `'warning'` bila `> 0` (menyamai `Manager\BlackoutDateController@store`)
      - [ ] Tambahkan method `resolve(ResolveBlackoutReservationRequest $request, Facility $facility, BlackoutDate $blackout, Reservation $reservation, ResolveBlackoutReservationAction $action): JsonResponse|RedirectResponse` — pastikan `$blackout->facility_id === $facility->id`, `Gate::authorize('manageCalendar', $facility)`, `Gate::authorize('resolveBlackoutImpact', $reservation)`, jalankan action, kembalikan JSON atau `back()->with('success', ...)`
    - [ ] Di `app/Http/Controllers/Manager/BlackoutDateController.php`:
      - [ ] Perbarui `index()` agar memakai `BlackoutDateService::affectedReservationsByBlackout()` pada item halaman aktif dan menyertakan array `affected_reservations` pada setiap item blackout
      - [ ] Tambahkan method `resolve(ResolveBlackoutReservationRequest $request, BlackoutDate $blackout, Reservation $reservation, ResolveBlackoutReservationAction $action): JsonResponse|RedirectResponse` dengan `Gate::authorize('manageCalendar', $blackout->facility)` dan `Gate::authorize('resolveBlackoutImpact', $reservation)`
    - [ ] Di `app/Http/Controllers/Admin/FacilityController.php@blackoutRows`:
      - [ ] Pakai `BlackoutDateService::affectedReservationsByBlackout($facility->blackouts)` untuk menyertakan `affected_reservations` pada setiap baris blackout di halaman edit fasilitas Admin
    - [ ] Tambahkan kedua route di `routes/web.php`:
      - [ ] Grup `role:Admin`: `POST facilities/{facility}/blackouts/{blackout}/reservations/{reservation}/resolve` (`admin.facilities.blackouts.resolve`) dengan `whereNumber(['facility', 'blackout', 'reservation'])`
      - [ ] Grup `permission:reservation.approve`: `POST /blackouts/{blackout}/reservations/{reservation}/resolve` (`manager.blackouts.resolve`) dengan `whereNumber(['blackout', 'reservation'])`
    - [ ] Jalankan `C:/xampp/php/php.exe artisan route:list --name=blackouts` untuk memastikan semua route blackout terdaftar benar

  - [ ] **Task 3.5 — Buat komponen UI `AffectedReservationsPanel.jsx` dan integrasikan**
    - [ ] Buat `resources/js/Components/Blackout/AffectedReservationsPanel.jsx` menerima props `blackout`, `affectedReservations`, `resolveRouteBuilder` (fungsi `(blackoutId, reservationId) => url`)
    - [ ] Bila `affectedReservations.length === 0`, kembalikan `null`
    - [ ] Tampilkan kotak peringatan amber dengan badge `"N reservasi terdampak"`, daftar tiap reservasi (kode dengan link ke `route('bookings.show', id)`, nama pemesan, jam WIB, `BadgeStatus`)
    - [ ] Untuk item dengan `can_resolve === true` (`pending`/`approved`): sediakan tombol aksi (`Tolak` / `Batalkan`) yang membuka `Modal` konfirmasi berisi textarea alasan (pre-filled `"Terdampak jadwal blackout: <judul>"`, dapat diedit) dan submit POST dengan `preserveScroll: true`
    - [ ] Untuk item berstatus `checked_in`: tampilkan keterangan *"Sedang berlangsung — gunakan Selesai Sekarang atau force-cancel Admin"* + tautan ke detail booking
    - [ ] Integrasikan `AffectedReservationsPanel` ke dalam daftar blackout pada `resources/js/Pages/Manager/Blackouts.jsx`
    - [ ] Integrasikan `AffectedReservationsPanel` ke dalam daftar blackout pada `resources/js/Pages/Admin/Facilities/Partials/BlackoutManager.jsx`

  - [ ] **Task 3.6 — Test fitur Resolusi Dampak Blackout**
    - [ ] Buat `tests/Feature/BlackoutImpactResolutionTest.php` dengan `C:/xampp/php/php.exe artisan make:test --pest BlackoutImpactResolutionTest --no-interaction`
    - [ ] Uji payload daftar: `admin.facilities.edit` dan `manager.blackouts.index` memuat `affected_reservations` yang tepat untuk blackout beririsan dan array kosong untuk blackout tanpa irisan
    - [ ] Uji `Admin\BlackoutDateController@store` mem-flash `warning` saat blackout baru menabrak reservasi aktif
    - [ ] Uji resolusi `pending` oleh Manager ter-assign → status `rejected`, history + audit tercatat (dengan `blackout_id`), notifikasi `reservation_rejected` terkirim ke pemilik
    - [ ] Uji resolusi `approved` oleh Manager ter-assign (termasuk kurang dari 2 jam sebelum mulai) → status `cancelled`, history + audit tercatat, notifikasi `reservation_cancelled` terkirim ke pemilik
    - [ ] Uji resolusi oleh Admin lewat route `admin.facilities.blackouts.resolve` → berhasil untuk `pending` dan `approved`
    - [ ] Uji penolakan keamanan & integritas: Manager fasilitas lain / `User` biasa / `CanteenStaff` → 403; status `checked_in` → 409; reservasi yang tidak beririsan dengan blackout → 409; request kedua setelah di-resolve → 409 dan history tetap 1
    - [ ] Jalankan `C:/xampp/php/php.exe vendor/bin/pest --compact tests/Feature/BlackoutImpactResolutionTest.php tests/Feature/BlackoutDateTest.php tests/Feature/Hardening/SecurityAndPerformanceHardeningTest.php`

  - [ ] **Task 3.7 — Verifikasi Fase 3**
    - [ ] `C:/xampp/php/php.exe vendor/bin/pint --format agent`
    - [ ] `C:/xampp/php/php.exe vendor/bin/phpstan analyse --memory-limit=512M`
    - [ ] `C:/xampp/php/php.exe vendor/bin/pest --compact tests/Feature/BlackoutImpactResolutionTest.php tests/Feature/BlackoutDateTest.php tests/Feature/Manager tests/Feature/Hardening`
    - [ ] `npm run build` sukses
    - [ ] Commit dengan pesan `feat(blackout): tampilkan dan tindak lanjuti reservasi terdampak blackout`

---

- [ ] **Fase 4 — Verifikasi Akhir & Handover**

  - [ ] **Task 4.1 — Gerbang kualitas penuh**
    - [ ] `C:/xampp/php/php.exe vendor/bin/pint --test` bersih (0 pelanggaran)
    - [ ] `C:/xampp/php/php.exe vendor/bin/phpstan analyse --memory-limit=512M` bersih (level 5, 0 error)
    - [ ] `C:/xampp/php/php.exe vendor/bin/pest --compact tests/Feature/BusinessRules tests/Feature/Concurrency` hijau
    - [ ] Suite penuh `C:/xampp/php/php.exe artisan test --compact` hijau termasuk ketiga test suite baru
    - [ ] `npm run build` sukses tanpa error manifest Vite

  - [ ] **Task 4.2 — QA manual menyeluruh (browser)**
    - [ ] **Audit Log Explorer:** login Admin → klik *"Lihat Semua →"* di Dashboard Admin → mendarat di `/admin/audit-logs` → uji filter aksi, tipe resource, aktor/sistem, rentang tanggal → klik *"Detail"* dan pastikan diff `old_values` vs `new_values` tampil rapi
    - [ ] **Dashboard Live:** login sebagai `User` (cek kartu kuota & jadwal terdekat + tombol cepat), `CanteenStaff` (cek kartu & tombol *"Buka Scanner Kantin"*), `Manager` (cek badge antrean pending ter-scope), dan `Admin` (cek kartu ringkasan + link Audit Log)
    - [ ] **Resolusi Blackout:** buat booking ruangan `pending` dan `approved` → tambah blackout yang menabrak keduanya dari halaman Manager Blackout dan Admin Fasilitas → pastikan panel *"reservasi terdampak"* muncul → klik *Tolak* pada `pending` dan *Batalkan* pada `approved` → verifikasi status berubah, notifikasi pemilik masuk, dan catatan muncul di `/admin/audit-logs`

  - [ ] **Task 4.3 — Penutup & Sinkronisasi**
    - [ ] Pastikan tidak ada `TODO`/`FIXME`/`dd()`/`console.log` baru tertinggal di `app/` dan `resources/js/`
    - [ ] Pastikan seluruh checkbox di file ini sudah diperbarui sesuai progres aktual
    - [ ] Push branch/PR ke GitHub dan pastikan keempat job gate CI (`backend-static`, `frontend-build`, `tests`, `concurrency`) berstatus hijau

---

## Lampiran — Perintah verifikasi cepat

```powershell
# Format PHP (wajib setelah mengubah file PHP)
C:/xampp/php/php.exe vendor/bin/pint --format agent

# Static analysis level 5
C:/xampp/php/php.exe vendor/bin/phpstan analyse --memory-limit=512M

# Jalankan test fitur baru
C:/xampp/php/php.exe vendor/bin/pest --compact tests/Feature/Admin/AuditLogExplorerTest.php tests/Feature/DashboardTest.php tests/Feature/BlackoutImpactResolutionTest.php

# Suite penuh
C:/xampp/php/php.exe artisan test --compact

# Build frontend produksi
npm run build
```
