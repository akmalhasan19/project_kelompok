import TablePicker from '@/Components/Booking/TablePicker';
import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head, Link } from '@inertiajs/react';
import { useCallback, useMemo, useState } from 'react';

export default function CanteenShow({ canteen }) {
    const hasSlots = canteen.slots.length > 0;
    const hasTables = canteen.tables.length > 0;
    const [highlightedTableId, setHighlightedTableId] = useState(
        canteen.tables[0]?.id ?? null,
    );

    const previewTables = useMemo(
        () =>
            canteen.tables.map((table) => ({
                ...table,
                available: true,
                sufficient_seats: true,
            })),
        [canteen.tables],
    );

    const highlightedTable = useMemo(
        () =>
            canteen.tables.find(
                (table) => Number(table.id) === Number(highlightedTableId),
            ) ?? null,
        [canteen.tables, highlightedTableId],
    );

    const handleSelectTable = useCallback(
        (table) => setHighlightedTableId(table.id),
        [],
    );

    const bookingHref = route('bookings.create', {
        resource_type: 'table_slot',
        canteen_id: canteen.id,
    });

    return (
        <>
            <Head title={canteen.name} />

            {/* Breadcrumb */}
            <nav
                aria-label="Breadcrumb"
                className="mb-2 flex items-center gap-1.5 text-xs font-medium text-[#64748B]"
            >
                <Link
                    href="/"
                    aria-label="Beranda"
                    className="inline-flex items-center text-[#64748B] transition hover:text-[#0F172A]"
                >
                    <svg
                        aria-hidden="true"
                        className="h-3.5 w-3.5"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2"
                        strokeLinecap="round"
                        strokeLinejoin="round"
                    >
                        <path d="M3 9.5L12 3l9 6.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V9.5z" />
                    </svg>
                </Link>
                <svg
                    aria-hidden="true"
                    className="h-3.5 w-3.5 text-[#94A3B8]"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                >
                    <path d="M9 18l6-6-6-6" />
                </svg>
                <Link
                    href={route('canteens.index')}
                    className="transition hover:text-[#0F766E]"
                >
                    Katalog Kantin
                </Link>
                <svg
                    aria-hidden="true"
                    className="h-3.5 w-3.5 text-[#94A3B8]"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                >
                    <path d="M9 18l6-6-6-6" />
                </svg>
                <span className="font-semibold text-[#0F172A]">
                    {canteen.name}
                </span>
            </nav>

            {/* Header Hero */}
            <div className="mb-5 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div className="flex flex-wrap items-center gap-3">
                        <h1 className="text-2xl font-extrabold tracking-tight text-[#0F172A] sm:text-[28px]">
                            {canteen.name}
                        </h1>
                        <span className="inline-flex items-center gap-1.5 rounded-full border border-[#99F6E4]/80 bg-[#CCFBF1]/70 px-3 py-1 text-xs font-semibold text-[#0F766E]">
                            <svg
                                aria-hidden="true"
                                className="h-3.5 w-3.5 text-[#0284C7]"
                                viewBox="0 0 24 24"
                                fill="currentColor"
                            >
                                <path d="M13 2L3 14h7l-1 8 10-12h-7l1-8z" />
                            </svg>
                            <span>Auto-Approve · Konfirmasi Instan</span>
                        </span>
                    </div>

                    <div className="mt-2.5 flex flex-wrap items-center gap-2 text-xs font-medium text-[#475569]">
                        <span className="inline-flex items-center gap-1.5 rounded-full border border-[#E2E8F0] bg-white px-3 py-1 font-semibold text-[#0F172A]">
                            {canteen.code}
                        </span>
                        <span className="inline-flex items-center gap-1.5 rounded-full border border-[#E2E8F0] bg-white px-3 py-1">
                            {canteen.location ?? 'Lokasi belum diisi'}
                        </span>
                        <span className="inline-flex items-center gap-1.5 rounded-full border border-[#E2E8F0] bg-white px-3 py-1">
                            Buka {canteen.open_time}–{canteen.close_time} WIB
                        </span>
                        <span className="inline-flex items-center gap-1.5 rounded-full border border-[#E2E8F0] bg-white px-3 py-1">
                            {canteen.tables.length} meja · {canteen.total_seats}{' '}
                            kursi
                        </span>
                    </div>
                </div>

                {hasSlots && hasTables && (
                    <Link
                        href={bookingHref}
                        prefetch
                        className="inline-flex items-center justify-center gap-2 rounded-xl bg-[#0F766E] px-5 py-2.5 text-sm font-bold text-white shadow-sm transition-colors hover:bg-[#115E59]"
                    >
                        <svg
                            aria-hidden="true"
                            className="h-4 w-4"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2.2"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                        >
                            <rect
                                x="3"
                                y="4"
                                width="18"
                                height="18"
                                rx="2"
                            />
                            <path d="M16 2v4" />
                            <path d="M8 2v4" />
                            <path d="M3 10h18" />
                            <path d="M9 16l2 2 4-4" />
                        </svg>
                        <span>Booking Meja Sekarang</span>
                    </Link>
                )}
            </div>

            {/* Slot Waktu Preview Strip */}
            <section className="mb-6 rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-[0_1px_3px_rgba(15,23,42,0.04)] sm:p-5">
                <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h2 className="text-sm font-bold text-[#0F172A]">
                        Slot Waktu Tersedia (30 Menit)
                    </h2>
                    <span className="text-xs text-[#64748B]">
                        Klik slot untuk lanjut ke halaman booking
                    </span>
                </div>

                {hasSlots ? (
                    <div className="flex flex-wrap gap-2.5">
                        {canteen.slots.map((slot) => (
                            <Link
                                key={slot.id}
                                href={bookingHref}
                                className="inline-flex flex-col items-center rounded-full border border-[#E2E8F0] bg-white px-4 py-2 text-center transition hover:border-[#0F766E] hover:bg-teal-50/50"
                            >
                                <span className="text-xs font-bold text-[#0F172A]">
                                    {slot.start_time}–{slot.end_time}
                                </span>
                                <span className="text-[11px] text-[#64748B]">
                                    {slot.label}
                                </span>
                            </Link>
                        ))}
                    </div>
                ) : (
                    <div className="rounded-xl border border-dashed border-[#CBD5E1] bg-[#F8FAFC] p-5 text-center">
                        <p className="text-sm font-semibold text-[#0F172A]">
                            Belum ada slot tersedia
                        </p>
                        <p className="mt-1 text-xs text-[#64748B]">
                            Admin belum membuat slot untuk kantin ini. Coba
                            kantin lain atau kembali lagi nanti.
                        </p>
                        <Link
                            href={route('canteens.index')}
                            className="mt-3 inline-block rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-1.5 text-xs font-semibold text-[#0F172A] transition hover:bg-slate-50"
                        >
                            Lihat kantin lain
                        </Link>
                    </div>
                )}
            </section>

            {/* Main 2-Column Content: Denah Kantin Preview + Info Sidebar */}
            <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
                <TablePicker
                    tables={previewTables}
                    participants={1}
                    selectedTableId={highlightedTableId}
                    onSelectTable={handleSelectTable}
                    emptyTitle="Belum ada meja aktif"
                    emptyDescription="Admin belum menambahkan meja aktif untuk kantin ini."
                />

                <aside className="space-y-5 lg:sticky lg:top-20">
                    <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-[0_1px_3px_rgba(15,23,42,0.04)] sm:p-6">
                        <div className="flex items-center gap-2.5">
                            <span
                                aria-hidden="true"
                                className="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-[#CCFBF1]/80 text-[#0F766E]"
                            >
                                <svg
                                    className="h-4 w-4"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2.2"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                >
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                    <polyline points="14 2 14 8 20 8" />
                                    <line x1="8" y1="13" x2="16" y2="13" />
                                    <line x1="8" y1="17" x2="13" y2="17" />
                                </svg>
                            </span>
                            <h2 className="text-lg font-bold text-[#0F172A]">
                                Informasi Kantin
                            </h2>
                        </div>

                        <dl className="mt-5 space-y-3 text-sm">
                            {highlightedTable && (
                                <div className="flex items-start justify-between gap-3 rounded-xl border border-teal-100 bg-[#F0FDFA] px-3 py-2.5">
                                    <dt className="text-xs font-semibold text-[#0F766E]">
                                        Pratinjau Meja
                                    </dt>
                                    <dd className="text-right text-xs font-bold text-[#0F172A]">
                                        Meja {highlightedTable.code} ·{' '}
                                        {highlightedTable.seat_count} kursi
                                        {highlightedTable.zone
                                            ? ` · Zona ${highlightedTable.zone}`
                                            : ''}
                                    </dd>
                                </div>
                            )}
                            <div className="flex justify-between gap-3">
                                <dt className="text-[#475569]">
                                    Jam Operasional
                                </dt>
                                <dd className="font-semibold text-[#0F172A]">
                                    {canteen.open_time}–{canteen.close_time} WIB
                                </dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-[#475569]">
                                    Meja Terbesar
                                </dt>
                                <dd className="font-semibold text-[#0F172A]">
                                    {canteen.max_seats
                                        ? `${canteen.max_seats} kursi`
                                        : '—'}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-[#475569]">Total Kursi</dt>
                                <dd className="font-semibold text-[#0F172A]">
                                    {canteen.total_seats} kursi
                                </dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-[#475569]">Auto Release</dt>
                                <dd className="font-semibold text-[#0F172A]">
                                    {canteen.auto_release_before_minutes} menit
                                    sebelum slot
                                </dd>
                            </div>
                        </dl>

                        {hasSlots && hasTables && (
                            <Link
                                href={bookingHref}
                                prefetch
                                className="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#0F766E] px-4 py-3 text-sm font-bold text-white shadow-sm transition-colors hover:bg-[#115E59]"
                            >
                                <span>Pilih Slot &amp; Booking Meja</span>
                            </Link>
                        )}

                        <div className="mt-4 flex items-start gap-2.5 rounded-xl border border-[#CCFBF1] bg-[#F0FDFA] p-3.5 text-xs leading-relaxed text-[#334155]">
                            <span
                                aria-hidden="true"
                                className="mt-0.5 inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-[#0F766E] text-[10px] font-bold text-white"
                            >
                                i
                            </span>
                            <p>
                                <strong className="font-semibold text-[#0F766E]">
                                    Auto-approve langsung aktif.
                                </strong>{' '}
                                Check-in dibuka 30 menit sebelum slot; meja
                                otomatis dilepas jika telat &gt;
                                {canteen.no_show_grace_minutes ?? 15} menit
                                (No-Show).
                            </p>
                        </div>
                    </section>
                </aside>
            </div>
        </>
    );
}

CanteenShow.layout = renderAppLayout;
