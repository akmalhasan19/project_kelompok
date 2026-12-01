# Laporan Audit Aksesibilitas & Responsivitas — CampusSpace (F10)

## 1. Design System & Token (WCAG AA)

Seluruh token warna, spacing (skala 4 px), radius, shadow, dan tipografi terpusat di `resources/css/app.css` dan dipetakan di `tailwind.config.js`.

| Pasangan warna | Rasio kontras | Status WCAG AA (≥ 4.5:1) |
|---|---:|---|
| Primary `#1D4ED8` di atas `#FFFFFF` | 6.70 : 1 | Lolos (AA/AAA) |
| Primary Dark `#1E40AF` di atas `#FFFFFF` | 8.72 : 1 | Lolos (AAA) |
| Accent `#0F766E` di atas `#FFFFFF` | 5.47 : 1 | Lolos (AA) |
| Text `#0F172A` di atas `#F8FAFC` | 17.10 : 1 | Lolos (AAA) |
| Secondary `#475569` di atas `#FFFFFF` | 7.58 : 1 | Lolos (AAA) |
| Success `#15803D` di atas `#FFFFFF` | 5.02 : 1 | Lolos (AA) |
| Warning `#92400E` di atas `#FFFBEB` | 6.20 : 1 | Lolos (AA) |
| Danger `#B91C1C` di atas `#FEF2F2` | 5.83 : 1 | Lolos (AA) |

Perbaikan kontras yang dilakukan pada F10:
- Teks slot nonaktif pada `TimeGrid.jsx` dan pagination nonaktif pada `DataTable.jsx` ditingkatkan dari `text-slate-400` menjadi `text-[#475569]` agar memenuhi WCAG AA.
- `BadgeStatus.jsx` ditingkatkan agar setiap status menampilkan **ikon SVG berbeda + warna + label teks**, tidak bergantung pada warna saja.

## 2. Komponen UI Inti (`resources/js/Components/UI/`)

- `Button.jsx`: varian `primary`, `secondary`, `ghost`, `danger`, state `loading` (`aria-busy`) dan `disabled`, focus ring 2 px offset 2 px.
- `BadgeStatus.jsx`: mapping tunggal 9 status reservasi dengan ikon + label Indonesia.
- `Card.jsx`: kontainer standar `min-w-0` untuk mencegah overflow CSS Grid.
- `FormField.jsx`: label eksplisit, helper text, error alert (`role="alert"`), `aria-describedby`, `aria-invalid`.
- `Modal.jsx`: `role="dialog"`, `aria-modal="true"`, focus trap (`useFocusTrap`), tutup ESC, scroll lock body, dan pengembalian fokus ke elemen pemicu.
- `Toast.jsx`: `role="alert"` (`aria-live="assertive"`) untuk error penting tanpa auto-dismiss; `role="status"` (`aria-live="polite"`) untuk sukses/info/peringatan.
- `EmptyState.jsx`: ilustrasi ringan, pesan penyebab, dan CTA berikutnya.
- `DataTable.jsx`: skeleton loading (`motion-safe:animate-pulse`), error + retry, empty state, pagination server-side, serta transformasi otomatis menjadi **card list** pada breakpoint mobile (`< 768 px`).

## 3. Responsivitas (360 / 390 / 768 / 1287 px)

- **Mobile (360–390 px):**
  - `body { overflow-x: clip; }` dan `min-w-0` pada kontainer grid memastikan tidak ada horizontal scroll.
  - `MobileBottomNav` (`fixed bottom-0 md:hidden`, tinggi tombol ≥ 56 px) untuk navigasi satu tangan; `<main>` memiliki `pb-24 md:pb-8` sehingga navigasi bawah tidak menutupi konten.
  - `TimeGrid.jsx` tampil 1 kolom (`grid-cols-1`) dengan area sentuh minimal 52 px (`min-h-[52px]`).
  - `DataTable.jsx` mengubah tabel menjadi kartu dengan label field eksplisit.
- **Tablet (768 px):** Header navigasi utama tampil di top bar, grid 2 kolom.
- **Desktop (1287 px+):** `DesktopSidebar` ringkas (`w-60`) untuk pengguna login, grid 2–3 kolom, dan tabel penuh.

## 4. Aksesibilitas Keyboard & Reduced Motion

- Skip link `Lewati ke konten utama` (`#main-content`) di `AppLayout.jsx`.
- `useFocusFirstError` diterapkan pada `Auth/Login.jsx`, `Auth/Register.jsx`, `BookingWizard.jsx`, dan `Admin/Reports.jsx`.
- Navigasi panah keyboard (`ArrowLeft`/`ArrowRight`/`ArrowUp`/`ArrowDown`) pada `TimeGrid.jsx`.
- `prefers-reduced-motion: reduce` aktif di `resources/css/app.css` dan kelas animasi memakai `motion-safe:`.

## 5. Hasil Verifikasi Otomatis

- `tests/Browser/AccessibilitySmokeTest.php`: **lulus** (alur guest, user booking ruangan & kantin, manager approval, admin dashboard & laporan, serta audit primitif a11y/UI).
- `composer check` (Pint + PHPStan level 5 + Pest full suite) dan `npm run build`: **lulus tanpa error**.
