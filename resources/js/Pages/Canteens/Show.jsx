import AppLayout from '@/Layouts/AppLayout';
import { Head, Link } from '@inertiajs/react';

export default function CanteenShow({ canteen }) {
    const hasSlots = canteen.slots.length > 0;

    return (
        <AppLayout title={canteen.name}>
            <Head title={canteen.name} />

            <nav className="mb-3 text-sm">
                <Link
                    href={route('canteens.index')}
                    className="font-medium text-[#0D9488] hover:text-[#0F766E]"
                >
                    ← Katalog kantin
                </Link>
            </nav>

            <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                <p className="text-xs font-semibold uppercase tracking-wide text-[#0D9488]">
                    {canteen.code}
                </p>
                <h1 className="mt-1 text-2xl font-bold text-[#0F172A]">
                    {canteen.name}
                </h1>
                <p className="mt-1 text-sm text-[#475569]">
                    {canteen.location ?? 'Lokasi belum diisi'}
                </p>

                <div className="mt-4 flex flex-wrap items-center justify-between gap-3">
                    <div className="flex flex-wrap gap-2 text-xs font-semibold">
                        <span className="rounded-full bg-slate-100 px-3 py-1 text-[#475569]">
                            Buka {canteen.open_time}–{canteen.close_time}
                        </span>
                        <span className="rounded-full bg-slate-100 px-3 py-1 text-[#475569]">
                            {canteen.tables.length} meja aktif
                        </span>
                        <span className="rounded-full bg-slate-100 px-3 py-1 text-[#475569]">
                            Total {canteen.total_seats} kursi
                        </span>
                    </div>

                    {hasSlots && canteen.tables.length > 0 && (
                        <Link
                            href={route('bookings.create', {
                                resource_type: 'table_slot',
                                canteen_id: canteen.id,
                            })}
                            className="inline-flex items-center justify-center rounded-lg bg-[#0F766E] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800"
                        >
                            Booking Meja Sekarang
                        </Link>
                    )}
                </div>
            </section>

            <div className="mt-6 grid gap-6 lg:grid-cols-[1.3fr_1fr]">
                <div className="space-y-6">
                    <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                        <h2 className="text-base font-bold text-[#0F172A]">
                            Slot waktu
                        </h2>
                        <p className="mt-1 text-sm text-[#475569]">
                            Setiap slot dapat dipesan satu meja. Slot yang sudah
                            lewat tidak ditampilkan sebagai tersedia.
                        </p>

                        {hasSlots ? (
                            <ul className="mt-4 grid gap-3 sm:grid-cols-2">
                                {canteen.slots.map((slot) => (
                                    <li
                                        key={slot.id}
                                        className="flex items-center justify-between rounded-xl border border-[#E2E8F0] px-3 py-2.5"
                                    >
                                        <span className="text-sm font-semibold text-[#0F172A]">
                                            {slot.label}
                                        </span>
                                        <span className="rounded-full bg-teal-50 px-2 py-0.5 text-xs font-semibold text-[#0F766E]">
                                            {slot.start_time}–
                                            {slot.end_time}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        ) : (
                            <div className="mt-4 rounded-xl border border-dashed border-[#E2E8F0] p-6 text-center">
                                <p className="text-sm font-semibold text-[#0F172A]">
                                    Belum ada slot tersedia
                                </p>
                                <p className="mt-1 text-sm text-[#475569]">
                                    Admin belum membuat slot untuk kantin ini.
                                    Coba kantin lain atau kembali lagi nanti.
                                </p>
                                <Link
                                    href={route('canteens.index')}
                                    className="mt-3 inline-block rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-sm font-medium text-[#0F172A] hover:bg-slate-50"
                                >
                                    Lihat kantin lain
                                </Link>
                            </div>
                        )}
                    </section>

                    <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                        <h2 className="text-base font-bold text-[#0F172A]">
                            Meja dan kapasitas
                        </h2>
                        {canteen.tables.length === 0 ? (
                            <p className="mt-3 text-sm text-[#475569]">
                                Belum ada meja aktif pada kantin ini.
                            </p>
                        ) : (
                            <ul className="mt-3 grid gap-3 sm:grid-cols-2">
                                {canteen.tables.map((table) => (
                                    <li
                                        key={table.id}
                                        className="rounded-xl border border-[#E2E8F0] p-3"
                                    >
                                        <p className="text-sm font-semibold text-[#0F172A]">
                                            Meja {table.code}
                                        </p>
                                        <p className="text-xs text-[#475569]">
                                            {table.seat_count} kursi
                                            {table.zone
                                                ? ` · ${table.zone}`
                                                : ''}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                </div>

                <aside className="space-y-6">
                    <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                        <h2 className="text-base font-bold text-[#0F172A]">
                            Cara kerja reservasi kantin
                        </h2>
                        <ul className="mt-3 space-y-3 text-sm text-[#475569]">
                            <li>
                                <span className="font-semibold text-[#0F172A]">
                                    Auto-approve.
                                </span>{' '}
                                Reservasi kantin langsung disetujui selama meja
                                dan slot masih tersedia.
                            </li>
                            <li>
                                <span className="font-semibold text-[#0F172A]">
                                    Check-in.
                                </span>{' '}
                                Datang dan konfirmasi kedatangan pada slot yang
                                dipilih.
                            </li>
                            <li>
                                <span className="font-semibold text-[#0F172A]">
                                    No-show.
                                </span>{' '}
                                Jika tidak check-in dalam{' '}
                                {canteen.no_show_grace_minutes} menit setelah
                                slot dimulai, meja dilepas otomatis.
                            </li>
                        </ul>
                    </section>

                    <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                        <h2 className="text-base font-bold text-[#0F172A]">
                            Kapasitas meja
                        </h2>
                        <dl className="mt-3 space-y-2 text-sm">
                            <div className="flex justify-between gap-3">
                                <dt className="text-[#475569]">
                                    Meja terbesar
                                </dt>
                                <dd className="font-semibold text-[#0F172A]">
                                    {canteen.max_seats
                                        ? `${canteen.max_seats} kursi`
                                        : '—'}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-[#475569]">
                                    Total kursi
                                </dt>
                                <dd className="font-semibold text-[#0F172A]">
                                    {canteen.total_seats} kursi
                                </dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-[#475569]">
                                    Auto release
                                </dt>
                                <dd className="font-semibold text-[#0F172A]">
                                    {canteen.auto_release_before_minutes} menit
                                    sebelum slot
                                </dd>
                            </div>
                        </dl>
                    </section>
                </aside>
            </div>
        </AppLayout>
    );
}
