import UpcomingBlackoutsBanner from '@/Components/Blackout/UpcomingBlackoutsBanner';
import TablePicker from '@/Components/Booking/TablePicker';
import EditorialShell from '@/Components/Landing/EditorialShell';
import { BottomEditorialBackdrop } from '@/Components/Landing/LandingIllustrations';
import useAvailability from '@/Hooks/useAvailability';
import useEditorialTheme from '@/Hooks/useEditorialTheme';
import { CATALOG_SWR } from '@/lib/navigationCache';
import { Link } from '@inertiajs/react';
import { useCallback, useState } from 'react';

export default function CanteenShow({
    canteen,
    initialDate = '',
    initialParticipants = 2,
    initialAvailability = null,
}) {
    const { isDark, toggleTheme } = useEditorialTheme();
    const hasSlots = canteen.slots.length > 0;
    const hasTables = canteen.tables.length > 0;
    const maxParticipants = Math.max(1, Number(canteen.max_seats) || 1);

    const [date, setDate] = useState(initialDate);
    const [participants, setParticipants] = useState(initialParticipants);

    const initialSlots = initialAvailability?.slots ?? [];
    const initialSlot =
        initialSlots.find((slot) => slot.available) ?? initialSlots[0] ?? null;
    const [selectedSlotId, setSelectedSlotId] = useState(
        initialSlot?.time_slot_id ?? null,
    );
    const [selectedTableId, setSelectedTableId] = useState(
        () =>
            (
                initialSlot?.tables?.find((table) => table.available) ??
                initialSlot?.tables?.[0] ??
                null
            )?.id ?? null,
    );

    const availability = useAvailability({
        resourceType: 'canteen',
        resourceId: canteen.id,
        date,
        participants,
        slotCount: 1,
        initialData: initialAvailability,
    });

    const liveSlots = availability.data?.slots ?? [];
    const selectedSlot =
        liveSlots.find(
            (slot) => Number(slot.time_slot_id) === Number(selectedSlotId),
        ) ?? null;

    const stripSlots =
        liveSlots.length > 0
            ? liveSlots
            : canteen.slots.map((slot) => ({
                  time_slot_id: slot.id,
                  local_start: slot.start_time,
                  local_end: slot.end_time,
                  label: slot.label,
                  available: undefined,
                  remaining_tables: undefined,
                  total_tables: undefined,
                  reason: null,
              }));

    const highlightedTable =
        (selectedSlot?.tables ?? canteen.tables).find(
            (table) => Number(table.id) === Number(selectedTableId),
        ) ?? null;

    const handleSelectSlot = useCallback((slotId) => {
        setSelectedSlotId(slotId);
    }, []);

    const handleSelectTable = useCallback((table) => {
        setSelectedTableId(table.id);
    }, []);

    const handleDateChange = (nextDate) => {
        if (!nextDate) {
            return;
        }

        setDate(nextDate);
    };

    const handleParticipantsChange = (nextCount) => {
        const parsed = Math.min(
            maxParticipants,
            Math.max(1, Number(nextCount) || 1),
        );

        setParticipants(parsed);
    };

    const bookingHref = route('bookings.create', {
        resource_type: 'table_slot',
        canteen_id: canteen.id,
        ...(date ? { date } : {}),
        participants,
        ...(selectedSlotId ? { time_slot_id: selectedSlotId } : {}),
        ...(selectedTableId ? { table_id: selectedTableId } : {}),
    });

    const cardSurface = isDark
        ? 'border-slate-800 bg-slate-900 shadow-[0_10px_28px_rgba(0,0,0,0.35)]'
        : 'border-slate-100/90 bg-white shadow-[0_8px_28px_rgba(15,23,42,0.06)]';

    const heroContent = (
        <div>
            {/* Editorial Breadcrumb */}
            <nav
                aria-label="Breadcrumb"
                className={`mb-4 flex flex-wrap items-center gap-1.5 text-xs font-medium ${
                    isDark ? 'text-slate-300' : 'text-[#475569]'
                }`}
            >
                <Link
                    href="/"
                    prefetch="hover"
                    cacheFor={CATALOG_SWR}
                    aria-label="Beranda"
                    className="inline-flex items-center transition hover:text-[#0F766E]"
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
                    className="h-3.5 w-3.5 opacity-60"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                >
                    <path d="M9 18l6-6-6-6" />
                </svg>
                <Link
                    href={route('canteens.index')}
                    prefetch="hover"
                    cacheFor={CATALOG_SWR}
                    className="transition hover:text-[#0F766E]"
                >
                    Kantin
                </Link>
                <svg
                    aria-hidden="true"
                    className="h-3.5 w-3.5 opacity-60"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                >
                    <path d="M9 18l6-6-6-6" />
                </svg>
                <span
                    className={`font-bold ${
                        isDark ? 'text-white' : 'text-[#0B1739]'
                    }`}
                >
                    {canteen.name}
                </span>
            </nav>

            {/* Elevated Glassmorphic Canteen Hero Card */}
            <div
                className={`rounded-[24px] border p-5 shadow-[0_20px_50px_rgba(15,23,42,0.11)] backdrop-blur-md sm:p-6 ${
                    isDark
                        ? 'border-slate-700/80 bg-slate-900/95'
                        : 'border-white/95 bg-white/95'
                }`}
            >
                <div className="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-center">
                        <div className="relative h-24 w-full shrink-0 overflow-hidden rounded-2xl bg-slate-100 sm:h-24 sm:w-32">
                            <img
                                src="/images/landing/space-canteen.webp"
                                alt={`Foto ${canteen.name}`}
                                decoding="async"
                                className="h-full w-full object-cover"
                            />
                        </div>

                        <div>
                            <div className="flex flex-wrap items-center gap-2.5">
                                <span className="inline-flex items-center gap-1.5 rounded-full border border-[#99F6E4]/80 bg-[#CCFBF1]/80 px-3 py-1 text-xs font-bold text-[#0F766E]">
                                    <svg
                                        aria-hidden="true"
                                        className="h-3.5 w-3.5 text-[#0D9488]"
                                        viewBox="0 0 24 24"
                                        fill="currentColor"
                                    >
                                        <path d="M13 2L3 14h7l-1 8 10-12h-7l1-8z" />
                                    </svg>
                                    <span>Auto-Approve · Konfirmasi Instan</span>
                                </span>
                                <span
                                    className={`inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold ${
                                        isDark
                                            ? 'bg-slate-800 text-slate-300'
                                            : 'bg-slate-100 text-[#475569]'
                                    }`}
                                >
                                    {canteen.code}
                                </span>
                            </div>

                            <h1
                                className={`mt-2.5 font-display text-2xl font-extrabold tracking-tight sm:text-[30px] sm:leading-tight ${
                                    isDark ? 'text-white' : 'text-[#0B1739]'
                                }`}
                            >
                                {canteen.name}
                            </h1>

                            <div className="mt-2.5 flex flex-wrap items-center gap-2 text-xs font-medium">
                                <span
                                    className={`inline-flex items-center gap-1.5 rounded-full border px-3 py-1 ${
                                        isDark
                                            ? 'border-slate-700 bg-slate-800 text-slate-200'
                                            : 'border-slate-200 bg-[#FAFBFD] text-[#334155]'
                                    }`}
                                >
                                    {canteen.location ?? 'Lokasi belum diisi'}
                                </span>
                                <span
                                    className={`inline-flex items-center gap-1.5 rounded-full border px-3 py-1 ${
                                        isDark
                                            ? 'border-slate-700 bg-slate-800 text-slate-200'
                                            : 'border-slate-200 bg-[#FAFBFD] text-[#334155]'
                                    }`}
                                >
                                    Buka {canteen.open_time}–{canteen.close_time}{' '}
                                    WIB
                                </span>
                                <span
                                    className={`inline-flex items-center gap-1.5 rounded-full border px-3 py-1 ${
                                        isDark
                                            ? 'border-slate-700 bg-slate-800 text-slate-200'
                                            : 'border-slate-200 bg-[#FAFBFD] text-[#334155]'
                                    }`}
                                >
                                    {canteen.tables.length} meja ·{' '}
                                    {canteen.total_seats} kursi
                                </span>
                            </div>
                        </div>
                    </div>

                    {hasSlots && hasTables && (
                        <Link
                            href={bookingHref}
                            prefetch
                            className="inline-flex shrink-0 items-center justify-center gap-2 rounded-full bg-gradient-to-r from-[#0F766E] to-[#0D9488] px-6 py-3 text-sm font-bold text-white shadow-[0_10px_24px_rgba(15,118,110,0.34)] transition hover:from-[#115E59] hover:to-[#0F766E]"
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
            </div>
        </div>
    );

    return (
        <EditorialShell
            title={canteen.name}
            activeNav="canteens"
            accent="teal"
            heroImage="/images/landing/space-canteen.webp"
            heroImagePosition="object-[75%_center]"
            compactHero={true}
            isDark={isDark}
            onToggleTheme={toggleTheme}
            heroContent={heroContent}
        >
            <section className="relative overflow-hidden pb-16 pt-2">
                <div className="relative z-10 mx-auto max-w-[1360px] px-4 sm:px-8 lg:px-12">
                    <UpcomingBlackoutsBanner
                        blackouts={canteen.upcoming_blackouts}
                        resourceLabel="kantin"
                    />

                    {/* Slot Waktu Preview Strip */}
                    <section
                        className={`mb-6 rounded-[22px] border p-4 sm:p-6 ${cardSurface}`}
                    >
                        <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
                            <div className="flex items-center gap-2.5">
                                <span
                                    aria-hidden="true"
                                    className={`inline-flex h-9 w-9 items-center justify-center rounded-xl ${
                                        isDark
                                            ? 'bg-teal-500/15 text-teal-400'
                                            : 'bg-[#F0FDFA] text-[#0F766E]'
                                    }`}
                                >
                                    <svg
                                        className="h-5 w-5"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2"
                                    >
                                        <circle cx="12" cy="12" r="9" />
                                        <polyline points="12 7 12 12 15 15" />
                                    </svg>
                                </span>
                                <div>
                                    <h2
                                        className={`font-display text-base font-extrabold tracking-tight ${
                                            isDark
                                                ? 'text-white'
                                                : 'text-[#0B1739]'
                                        }`}
                                    >
                                        Slot Waktu Tersedia (30 Menit)
                                    </h2>
                                    <p
                                        className={`text-xs ${
                                            isDark
                                                ? 'text-slate-400'
                                                : 'text-[#64748B]'
                                        }`}
                                    >
                                        Klik slot untuk memilih jadwal dan
                                        melihat ketersediaan meja secara live
                                    </p>
                                </div>
                            </div>

                            {availability.loading && (
                                <span className="inline-flex items-center gap-1.5 rounded-full bg-teal-500/10 px-3 py-1 text-xs font-semibold text-[#0F766E]">
                                    Memuat ketersediaan…
                                </span>
                            )}
                        </div>

                        {/* Date & Participants Controls */}
                        <div className="mb-5 flex flex-wrap items-end gap-3">
                            <div>
                                <label
                                    htmlFor="canteen_live_date"
                                    className={`block text-[11px] font-bold uppercase tracking-wide ${
                                        isDark
                                            ? 'text-slate-400'
                                            : 'text-[#64748B]'
                                    }`}
                                >
                                    Tanggal
                                </label>
                                <input
                                    id="canteen_live_date"
                                    type="date"
                                    min={initialDate}
                                    value={date}
                                    onChange={(e) =>
                                        handleDateChange(e.target.value)
                                    }
                                    className={`mt-1 block rounded-xl text-sm font-semibold focus:border-[#0F766E] focus:ring-[#0F766E] ${
                                        isDark
                                            ? 'border-slate-700 bg-slate-800 text-white'
                                            : 'border-slate-200 bg-[#FAFBFD] text-[#0F172A]'
                                    }`}
                                />
                            </div>
                            <div>
                                <label
                                    htmlFor="canteen_live_participants"
                                    className={`block text-[11px] font-bold uppercase tracking-wide ${
                                        isDark
                                            ? 'text-slate-400'
                                            : 'text-[#64748B]'
                                    }`}
                                >
                                    Jumlah Orang
                                </label>
                                <input
                                    id="canteen_live_participants"
                                    type="number"
                                    min={1}
                                    max={canteen.max_seats ?? 1}
                                    value={participants}
                                    onChange={(e) =>
                                        handleParticipantsChange(e.target.value)
                                    }
                                    className={`mt-1 block w-28 rounded-xl text-sm font-semibold focus:border-[#0F766E] focus:ring-[#0F766E] ${
                                        isDark
                                            ? 'border-slate-700 bg-slate-800 text-white'
                                            : 'border-slate-200 bg-[#FAFBFD] text-[#0F172A]'
                                    }`}
                                />
                            </div>
                        </div>

                        {availability.error && (
                            <div
                                role="alert"
                                className="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-[#B91C1C]"
                            >
                                <span>
                                    Gagal memuat ketersediaan live.{' '}
                                    {availability.error}
                                </span>
                                <button
                                    type="button"
                                    onClick={availability.refresh}
                                    className="rounded-full bg-[#B91C1C] px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-red-800"
                                >
                                    Coba lagi
                                </button>
                            </div>
                        )}

                        {hasSlots ? (
                            <div className="flex flex-wrap gap-2.5">
                                {stripSlots.map((slot) => {
                                    const isSelected =
                                        Number(selectedSlotId) ===
                                        Number(slot.time_slot_id);
                                    const indicator =
                                        slot.available === true
                                            ? `${slot.remaining_tables}/${slot.total_tables} meja tersedia`
                                            : slot.available === false
                                              ? /lewat|belum ada meja/i.test(
                                                    slot.reason ?? '',
                                                )
                                                  ? 'Tutup'
                                                  : 'Penuh'
                                              : null;

                                    return (
                                        <button
                                            key={slot.time_slot_id}
                                            type="button"
                                            aria-pressed={isSelected}
                                            onClick={() =>
                                                handleSelectSlot(
                                                    slot.time_slot_id,
                                                )
                                            }
                                            title={slot.reason ?? undefined}
                                            className={`inline-flex flex-col items-center rounded-2xl border px-4 py-2.5 text-center transition ${
                                                isSelected
                                                    ? 'border-[#0F766E] bg-gradient-to-r from-[#0F766E] to-[#0D9488] shadow-sm'
                                                    : isDark
                                                      ? 'border-slate-700 bg-slate-800/80 hover:border-teal-500'
                                                      : 'border-slate-200 bg-[#FAFBFD] hover:border-[#0F766E] hover:bg-teal-50/50'
                                            }`}
                                        >
                                            <span
                                                className={`text-xs font-bold ${
                                                    isSelected
                                                        ? 'text-white'
                                                        : isDark
                                                          ? 'text-white'
                                                          : 'text-[#0F172A]'
                                                }`}
                                            >
                                                {slot.local_start}–
                                                {slot.local_end}
                                            </span>
                                            <span
                                                className={`text-[11px] ${
                                                    isSelected
                                                        ? 'text-teal-100'
                                                        : isDark
                                                          ? 'text-slate-400'
                                                          : 'text-[#64748B]'
                                                }`}
                                            >
                                                {slot.label}
                                            </span>
                                            {indicator && (
                                                <span
                                                    className={`mt-0.5 text-[11px] font-semibold ${
                                                        isSelected
                                                            ? 'text-teal-50'
                                                            : isDark
                                                              ? 'text-teal-400'
                                                              : 'text-[#0F766E]'
                                                    }`}
                                                >
                                                    {indicator}
                                                </span>
                                            )}
                                        </button>
                                    );
                                })}
                            </div>
                        ) : (
                            <div
                                className={`rounded-2xl border border-dashed p-6 text-center ${
                                    isDark
                                        ? 'border-slate-700 bg-slate-800/50'
                                        : 'border-slate-300 bg-[#FAFBFD]'
                                }`}
                            >
                                <p
                                    className={`text-sm font-semibold ${
                                        isDark
                                            ? 'text-white'
                                            : 'text-[#0F172A]'
                                    }`}
                                >
                                    Belum ada slot tersedia
                                </p>
                                <p
                                    className={`mt-1 text-xs ${
                                        isDark
                                            ? 'text-slate-400'
                                            : 'text-[#64748B]'
                                    }`}
                                >
                                    Admin belum membuat slot untuk kantin ini.
                                    Coba kantin lain atau kembali lagi nanti.
                                </p>
                                <Link
                                    href={route('canteens.index')}
                                    className="mt-4 inline-block rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-[#0F172A] transition hover:bg-slate-50"
                                >
                                    Lihat kantin lain
                                </Link>
                            </div>
                        )}
                    </section>

                    {/* Main 2-Column Content: Denah Kantin Preview + Info Sidebar */}
                    <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_370px]">
                        <div
                            className={`overflow-hidden rounded-[22px] border p-1 ${
                                isDark
                                    ? 'border-slate-800 bg-white text-[#0F172A]'
                                    : 'border-transparent'
                            }`}
                        >
                            <TablePicker
                                tables={selectedSlot?.tables ?? []}
                                participants={participants}
                                selectedTableId={selectedTableId}
                                onSelectTable={handleSelectTable}
                                emptyTitle={
                                    hasTables
                                        ? undefined
                                        : 'Belum ada meja aktif'
                                }
                                emptyDescription={
                                    hasTables
                                        ? undefined
                                        : 'Admin belum menambahkan meja aktif untuk kantin ini.'
                                }
                            />
                        </div>

                        <aside className="space-y-5 lg:sticky lg:top-6">
                            <section
                                className={`rounded-[22px] border p-5 sm:p-6 ${cardSurface}`}
                            >
                                <div className="flex items-center gap-2.5">
                                    <span
                                        aria-hidden="true"
                                        className="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-[#0F766E] to-[#14B8A6] text-white shadow-sm"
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
                                            <line
                                                x1="8"
                                                y1="13"
                                                x2="16"
                                                y2="13"
                                            />
                                            <line
                                                x1="8"
                                                y1="17"
                                                x2="13"
                                                y2="17"
                                            />
                                        </svg>
                                    </span>
                                    <h2
                                        className={`font-display text-lg font-extrabold tracking-tight ${
                                            isDark
                                                ? 'text-white'
                                                : 'text-[#0B1739]'
                                        }`}
                                    >
                                        Informasi Kantin
                                    </h2>
                                </div>

                                <dl className="mt-5 space-y-3 text-sm">
                                    {highlightedTable && (
                                        <div
                                            className={`flex items-start justify-between gap-3 rounded-2xl border px-3.5 py-2.5 ${
                                                isDark
                                                    ? 'border-teal-500/30 bg-teal-500/10'
                                                    : 'border-teal-100 bg-[#F0FDFA]'
                                            }`}
                                        >
                                            <dt className="text-xs font-semibold text-[#0F766E]">
                                                Pratinjau Meja
                                            </dt>
                                            <dd
                                                className={`text-right text-xs font-bold ${
                                                    isDark
                                                        ? 'text-white'
                                                        : 'text-[#0F172A]'
                                                }`}
                                            >
                                                Meja {highlightedTable.code} ·{' '}
                                                {highlightedTable.seat_count}{' '}
                                                kursi
                                                {highlightedTable.zone
                                                    ? ` · Zona ${highlightedTable.zone}`
                                                    : ''}
                                            </dd>
                                        </div>
                                    )}
                                    <div className="flex justify-between gap-3">
                                        <dt
                                            className={
                                                isDark
                                                    ? 'text-slate-400'
                                                    : 'text-[#475569]'
                                            }
                                        >
                                            Jam Operasional
                                        </dt>
                                        <dd
                                            className={`font-semibold ${
                                                isDark
                                                    ? 'text-white'
                                                    : 'text-[#0F172A]'
                                            }`}
                                        >
                                            {canteen.open_time}–
                                            {canteen.close_time} WIB
                                        </dd>
                                    </div>
                                    <div className="flex justify-between gap-3">
                                        <dt
                                            className={
                                                isDark
                                                    ? 'text-slate-400'
                                                    : 'text-[#475569]'
                                            }
                                        >
                                            Meja Terbesar
                                        </dt>
                                        <dd
                                            className={`font-semibold ${
                                                isDark
                                                    ? 'text-white'
                                                    : 'text-[#0F172A]'
                                            }`}
                                        >
                                            {canteen.max_seats
                                                ? `${canteen.max_seats} kursi`
                                                : '—'}
                                        </dd>
                                    </div>
                                    <div className="flex justify-between gap-3">
                                        <dt
                                            className={
                                                isDark
                                                    ? 'text-slate-400'
                                                    : 'text-[#475569]'
                                            }
                                        >
                                            Total Kursi
                                        </dt>
                                        <dd
                                            className={`font-semibold ${
                                                isDark
                                                    ? 'text-white'
                                                    : 'text-[#0F172A]'
                                            }`}
                                        >
                                            {canteen.total_seats} kursi
                                        </dd>
                                    </div>
                                    <div className="flex justify-between gap-3">
                                        <dt
                                            className={
                                                isDark
                                                    ? 'text-slate-400'
                                                    : 'text-[#475569]'
                                            }
                                        >
                                            Auto Release
                                        </dt>
                                        <dd
                                            className={`font-semibold ${
                                                isDark
                                                    ? 'text-white'
                                                    : 'text-[#0F172A]'
                                            }`}
                                        >
                                            {
                                                canteen.auto_release_before_minutes
                                            }{' '}
                                            menit sebelum slot
                                        </dd>
                                    </div>
                                </dl>

                                {hasSlots && hasTables && (
                                    <Link
                                        href={bookingHref}
                                        prefetch
                                        className="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-full bg-gradient-to-r from-[#0F766E] to-[#0D9488] px-5 py-3 text-sm font-bold text-white shadow-[0_10px_24px_rgba(15,118,110,0.34)] transition hover:from-[#115E59] hover:to-[#0F766E]"
                                    >
                                        <span>
                                            Pilih Slot &amp; Booking Meja
                                        </span>
                                    </Link>
                                )}

                                <div className="mt-4 flex items-start gap-2.5 rounded-2xl border border-[#CCFBF1] bg-[#F0FDFA] p-3.5 text-xs leading-relaxed text-[#334155]">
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
                                        Check-in dibuka 30 menit sebelum slot;
                                        meja otomatis dilepas jika telat &gt;
                                        {canteen.no_show_grace_minutes ?? 15}{' '}
                                        menit (No-Show).
                                    </p>
                                </div>
                            </section>
                        </aside>
                    </div>
                </div>

                <BottomEditorialBackdrop isDark={isDark} accent="teal" />
            </section>
        </EditorialShell>
    );
}
