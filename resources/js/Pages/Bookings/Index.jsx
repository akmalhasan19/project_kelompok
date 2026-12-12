import NoShowCooldownBanner from '@/Components/Booking/NoShowCooldownBanner';
import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head, Link, router } from '@inertiajs/react';
import { Suspense, lazy, useState } from 'react';

const CancelReservationModal = lazy(
    () => import('@/Components/Booking/CancelReservationModal'),
);

const STATUS_BADGE_MAP = {
    pending: {
        label: 'Menunggu',
        bg: 'bg-[#FEF3C7]',
        text: 'text-[#B45309]',
        dot: 'bg-[#F59E0B]',
    },
    approved: {
        label: 'Disetujui',
        bg: 'bg-[#DCFCE7]',
        text: 'text-[#15803D]',
        dot: 'bg-[#10B981]',
    },
    checked_in: {
        label: 'Sedang Berlangsung',
        bg: 'bg-[#DBEAFE]',
        text: 'text-[#1D4ED8]',
        dot: 'bg-[#2563EB]',
    },
    completed: {
        label: 'Selesai',
        bg: 'bg-[#D1FAE5]',
        text: 'text-[#047857]',
        dot: 'bg-[#10B981]',
    },
    cancelled: {
        label: 'Dibatalkan',
        bg: 'bg-slate-100',
        text: 'text-[#475569]',
        dot: 'bg-slate-400',
    },
    rejected: {
        label: 'Ditolak',
        bg: 'bg-red-50',
        text: 'text-[#B91C1C]',
        dot: 'bg-[#EF4444]',
    },
    expired: {
        label: 'Kedaluwarsa',
        bg: 'bg-orange-50',
        text: 'text-[#C2410C]',
        dot: 'bg-[#F97316]',
    },
    no_show: {
        label: 'Tidak Hadir',
        bg: 'bg-red-50',
        text: 'text-[#991B1B]',
        dot: 'bg-[#DC2626]',
    },
};

function StatusPill({ status, fallbackLabel }) {
    const cfg = STATUS_BADGE_MAP[status] ?? {
        label: fallbackLabel ?? status,
        bg: 'bg-slate-100',
        text: 'text-[#475569]',
        dot: 'bg-slate-400',
    };

    return (
        <span
            className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold ${cfg.bg} ${cfg.text}`}
        >
            <span className={`h-1.5 w-1.5 rounded-full ${cfg.dot}`} />
            <span>{cfg.label}</span>
        </span>
    );
}

function ResourceThumbnail({ item }) {
    const isRoom = item.resource_type === 'interval';

    return (
        <div className="relative h-36 w-full shrink-0 overflow-hidden rounded-xl bg-slate-100 sm:h-28 sm:w-44">
            {item.cover_url ? (
                <img
                    src={item.cover_url}
                    alt={item.resource_name}
                    className="h-full w-full object-cover"
                    loading="lazy"
                    decoding="async"
                />
            ) : (
                <div
                    className={`flex h-full w-full items-center justify-center ${
                        isRoom
                            ? 'bg-gradient-to-br from-slate-200 via-blue-50 to-slate-100 text-[#1D4ED8]/40'
                            : 'bg-gradient-to-br from-emerald-50 via-teal-50 to-slate-100 text-[#0F766E]/40'
                    }`}
                >
                    {isRoom ? (
                        <svg
                            aria-hidden="true"
                            className="h-10 w-10"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="1.5"
                        >
                            <path d="M3 21h18" />
                            <path d="M5 21V7l8-4v18" />
                            <path d="M19 21V11l-6-4" />
                            <path d="M9 9v.01" />
                            <path d="M9 13v.01" />
                            <path d="M9 17v.01" />
                        </svg>
                    ) : (
                        <svg
                            aria-hidden="true"
                            className="h-10 w-10"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="1.5"
                        >
                            <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2" />
                            <path d="M7 2v20" />
                            <path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7" />
                        </svg>
                    )}
                </div>
            )}

            <span
                className={`absolute bottom-2 left-2 rounded-full px-2.5 py-0.5 text-[11px] font-bold shadow-sm ${
                    isRoom
                        ? 'bg-white/95 text-[#1D4ED8]'
                        : 'bg-[#ECFDF5]/95 text-[#0F766E]'
                }`}
            >
                {isRoom ? 'Ruang' : 'Kantin'}
            </span>
        </div>
    );
}

export default function BookingsIndex({
    reservations,
    filters = { status: '', from: '', to: '' },
    summary = {
        status_counts: {},
        active_count: 0,
        weekly_quota_limit: 3,
        pending_count: 0,
        nearest_reservation: null,
    },
    noShowStatus = null,
}) {
    const [status, setStatus] = useState(filters.status ?? '');
    const [from, setFrom] = useState(filters.from ?? '');
    const [to, setTo] = useState(filters.to ?? '');
    const [showDateFilter, setShowDateFilter] = useState(
        Boolean(filters.from || filters.to),
    );
    const [loading, setLoading] = useState(false);
    const [checkingInId, setCheckingInId] = useState(null);
    const [completingId, setCompletingId] = useState(null);
    const [cancelTarget, setCancelTarget] = useState(null);

    const statusCounts = summary.status_counts ?? {};
    const activeCount = summary.active_count ?? 0;
    const weeklyQuotaLimit = summary.weekly_quota_limit ?? 3;
    const quotaPercent = Math.min(
        100,
        Math.round((activeCount / Math.max(1, weeklyQuotaLimit)) * 100),
    );
    const pendingCount = summary.pending_count ?? 0;
    const nearest = summary.nearest_reservation ?? null;

    const visitWithFilters = (nextStatus, nextFrom = from, nextTo = to) => {
        setLoading(true);
        router.get(
            route('bookings.index'),
            {
                status: nextStatus || undefined,
                from: nextFrom || undefined,
                to: nextTo || undefined,
            },
            {
                only: ['reservations', 'filters', 'summary', 'noShowStatus'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onFinish: () => setLoading(false),
            },
        );
    };

    const handleTabClick = (tabStatus) => {
        setStatus(tabStatus);
        visitWithFilters(tabStatus, from, to);
    };

    const handleDateFilterSubmit = (event) => {
        event.preventDefault();
        visitWithFilters(status, from, to);
    };

    const resetFilters = () => {
        setStatus('');
        setFrom('');
        setTo('');
        visitWithFilters('', '', '');
    };

    const handleCheckIn = (reservationId) => {
        if (checkingInId !== null) {
            return;
        }
        setCheckingInId(reservationId);
        router.post(
            route('bookings.check-in', reservationId),
            {},
            {
                preserveScroll: true,
                onFinish: () => setCheckingInId(null),
            },
        );
    };

    const handleComplete = (reservationId) => {
        if (completingId !== null) {
            return;
        }
        setCompletingId(reservationId);
        router.post(
            route('bookings.complete', reservationId),
            {},
            {
                preserveScroll: true,
                onFinish: () => setCompletingId(null),
            },
        );
    };

    const tabs = [
        { value: '', label: 'Semua', count: statusCounts.all ?? 0 },
        { value: 'pending', label: 'Menunggu', count: statusCounts.pending ?? 0 },
        { value: 'approved', label: 'Disetujui', count: statusCounts.approved ?? 0 },
        {
            value: 'checked_in',
            label: 'Sedang Berlangsung',
            count: statusCounts.checked_in ?? 0,
        },
        { value: 'completed', label: 'Selesai', count: statusCounts.completed ?? 0 },
        { value: 'cancelled', label: 'Dibatalkan', count: statusCounts.cancelled ?? 0 },
    ];

    if ((statusCounts.rejected ?? 0) > 0 || status === 'rejected') {
        tabs.push({
            value: 'rejected',
            label: 'Ditolak',
            count: statusCounts.rejected ?? 0,
        });
    }

    const items = reservations?.data ?? [];
    const links = reservations?.links ?? [];
    const hasFilter = Boolean(filters.status || filters.from || filters.to);

    return (
        <>
            <Head title="Booking Saya" />

            {/* Header */}
            <div className="flex flex-wrap items-center justify-between gap-4">
                <div className="flex items-center gap-3.5">
                    <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-[#1D4ED8] ring-1 ring-blue-100">
                        <svg
                            aria-hidden="true"
                            className="h-6 w-6"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                        >
                            <rect x="3" y="4" width="18" height="18" rx="2" />
                            <path d="M16 2v4" />
                            <path d="M8 2v4" />
                            <path d="M3 10h18" />
                            <path d="M9 16l2 2 4-4" />
                        </svg>
                    </div>
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight text-[#0F172A]">
                            Booking Saya
                        </h1>
                        <p className="mt-0.5 text-sm text-[#64748B]">
                            Kelola semua reservasi Anda di CampusSpace.
                        </p>
                    </div>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        onClick={() => setShowDateFilter((prev) => !prev)}
                        className={`inline-flex items-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-semibold transition ${
                            showDateFilter || from || to
                                ? 'border-[#1D4ED8]/30 bg-blue-50 text-[#1D4ED8]'
                                : 'border-[#E2E8F0] bg-white text-[#475569] hover:bg-slate-50'
                        }`}
                    >
                        <svg
                            aria-hidden="true"
                            className="h-4 w-4"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                        >
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3" />
                        </svg>
                        <span>Filter Tanggal</span>
                    </button>
                    <Link
                        href={route('bookings.create', {
                            resource_type: 'interval',
                        })}
                        className="inline-flex items-center gap-1.5 rounded-xl bg-[#1D4ED8] px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-[#1E40AF]"
                    >
                        + Booking Ruangan
                    </Link>
                </div>
            </div>

            <NoShowCooldownBanner
                noShowStatus={noShowStatus}
                className="mt-6"
            />

            {/* 3 KPI Summary Cards */}
            <section
                aria-label="Ringkasan reservasi"
                className="mt-6 grid grid-cols-1 gap-4 md:grid-cols-3"
            >
                {/* Card 1: Reservasi Aktif */}
                <div className="flex flex-col justify-between rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                    <div className="flex items-center gap-2 text-sm font-medium text-[#475569]">
                        <svg
                            aria-hidden="true"
                            className="h-5 w-5 text-[#1D4ED8]"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                        >
                            <rect x="3" y="4" width="18" height="18" rx="2" />
                            <path d="M16 2v4" />
                            <path d="M8 2v4" />
                            <path d="M3 10h18" />
                        </svg>
                        <span>Reservasi Aktif</span>
                    </div>

                    <div className="mt-3 flex items-baseline gap-1.5">
                        <span className="text-2xl font-bold text-[#0F172A]">
                            {activeCount}
                        </span>
                        <span className="text-2xl font-bold text-[#1D4ED8]">
                            / {weeklyQuotaLimit}
                        </span>
                        <span className="text-sm font-medium text-[#475569]">
                            kuota mingguan
                        </span>
                    </div>

                    <div className="mt-4 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                        <div
                            className="h-full w-full origin-left rounded-full bg-[#1D4ED8] transition-transform duration-300 ease-out"
                            style={{ transform: `scaleX(${quotaPercent / 100})` }}
                        />
                    </div>
                </div>

                {/* Card 2: Menunggu Persetujuan */}
                <div className="flex flex-col justify-between rounded-2xl border border-amber-200/80 bg-[#FFF8EB] p-5 shadow-sm">
                    <div className="flex items-center gap-2 text-sm font-medium text-[#475569]">
                        <svg
                            aria-hidden="true"
                            className="h-5 w-5 text-[#D97706]"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                        >
                            <circle cx="12" cy="12" r="10" />
                            <polyline points="12 6 12 12 16 14" />
                        </svg>
                        <span>Menunggu Persetujuan</span>
                    </div>

                    <div className="mt-3">
                        <p className="text-2xl font-bold text-[#0F172A]">
                            {pendingCount} Pending
                        </p>
                    </div>

                    <div className="mt-4">
                        {pendingCount > 0 ? (
                            <button
                                type="button"
                                onClick={() => handleTabClick('pending')}
                                className="text-xs font-semibold text-[#B45309] hover:underline"
                            >
                                Lihat pengajuan menunggu →
                            </button>
                        ) : (
                            <span className="text-xs text-[#92400E]/80">
                                Tidak ada pengajuan yang tertunda
                            </span>
                        )}
                    </div>
                </div>

                {/* Card 3: Jadwal Terdekat */}
                <div className="flex flex-col justify-between rounded-2xl border border-emerald-200/80 bg-[#ECFDF5]/70 p-5 shadow-sm">
                    <div className="flex items-center gap-2 text-sm font-medium text-[#475569]">
                        <svg
                            aria-hidden="true"
                            className="h-5 w-5 text-[#059669]"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                        >
                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
                        </svg>
                        <span>Jadwal Terdekat</span>
                    </div>

                    {nearest ? (
                        <>
                            <div className="mt-2.5">
                                <p className="truncate text-base font-bold text-[#0F172A]">
                                    {nearest.resource_name}
                                </p>
                                <p className="mt-1 flex items-center gap-1.5 text-xs font-medium text-[#475569]">
                                    <svg
                                        aria-hidden="true"
                                        className="h-3.5 w-3.5 shrink-0 text-[#64748B]"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2"
                                    >
                                        <rect
                                            x="3"
                                            y="4"
                                            width="18"
                                            height="18"
                                            rx="2"
                                        />
                                        <path d="M16 2v4M8 2v4M3 10h18" />
                                    </svg>
                                    <span>
                                        {nearest.is_today
                                            ? 'Hari ini'
                                            : nearest.service_date_label}
                                        , {nearest.start_time_label}
                                    </span>
                                </p>
                            </div>

                            <div className="mt-3 space-y-2">
                                {nearest.can_check_in ? (
                                    <button
                                        type="button"
                                        disabled={checkingInId === nearest.id}
                                        onClick={() =>
                                            handleCheckIn(nearest.id)
                                        }
                                        className="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-[#1D4ED8] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E40AF] disabled:opacity-60"
                                    >
                                        <span>
                                            {checkingInId === nearest.id
                                                ? 'Memproses...'
                                                : 'Check-in Sekarang →'}
                                        </span>
                                    </button>
                                ) : (
                                    <Link
                                        href={route('bookings.show', nearest.id)}
                                        className="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-[#1D4ED8] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E40AF]"
                                    >
                                        <span>Lihat Detail →</span>
                                    </Link>
                                )}

                                {nearest.has_qr_pass && (
                                    <Link
                                        href={route('bookings.show', nearest.id)}
                                        className="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-[#0F766E] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800"
                                    >
                                        <span>Buka QR Pass</span>
                                    </Link>
                                )}
                            </div>
                        </>
                    ) : (
                        <div className="mt-3 flex flex-1 flex-col justify-between gap-3">
                            <p className="text-sm font-medium text-[#475569]">
                                Belum ada jadwal aktif terdekat.
                            </p>
                            <Link
                                href={route('facilities.index')}
                                className="inline-flex w-full items-center justify-center rounded-xl bg-[#1D4ED8] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E40AF]"
                            >
                                Jelajahi Ruangan →
                            </Link>
                        </div>
                    )}
                </div>
            </section>

            {/* Collapsible Date Filter */}
            {showDateFilter && (
                <form
                    onSubmit={handleDateFilterSubmit}
                    className="mt-4 grid gap-3 rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm sm:grid-cols-3"
                >
                    <div>
                        <label
                            htmlFor="filter_from"
                            className="block text-xs font-medium text-[#475569]"
                        >
                            Dari tanggal
                        </label>
                        <input
                            id="filter_from"
                            type="date"
                            value={from}
                            onChange={(e) => setFrom(e.target.value)}
                            className="mt-1 block w-full rounded-xl border-[#E2E8F0] text-sm focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                        />
                    </div>
                    <div>
                        <label
                            htmlFor="filter_to"
                            className="block text-xs font-medium text-[#475569]"
                        >
                            Sampai tanggal
                        </label>
                        <input
                            id="filter_to"
                            type="date"
                            value={to}
                            onChange={(e) => setTo(e.target.value)}
                            className="mt-1 block w-full rounded-xl border-[#E2E8F0] text-sm focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                        />
                    </div>
                    <div className="flex items-end gap-2">
                        <button
                            type="submit"
                            disabled={loading}
                            className="flex-1 rounded-xl bg-[#0F172A] px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:opacity-60"
                        >
                            {loading ? 'Memuat…' : 'Terapkan'}
                        </button>
                        {hasFilter && (
                            <button
                                type="button"
                                onClick={resetFilters}
                                className="rounded-xl border border-[#E2E8F0] bg-white px-3.5 py-2 text-sm font-medium text-[#475569] hover:bg-slate-50"
                            >
                                Reset
                            </button>
                        )}
                    </div>
                </form>
            )}

            {/* Status Filter Pill Tabs */}
            <div
                role="tablist"
                aria-label="Filter status reservasi"
                className="mt-6 flex items-center gap-2 overflow-x-auto pb-1"
            >
                {tabs.map((tab) => {
                    const isActive = status === tab.value;
                    return (
                        <button
                            key={tab.value || 'all'}
                            type="button"
                            role="tab"
                            aria-selected={isActive}
                            onClick={() => handleTabClick(tab.value)}
                            className={`inline-flex shrink-0 items-center gap-2 rounded-full border px-4 py-2 text-xs font-semibold transition sm:text-sm ${
                                isActive
                                    ? 'border-[#1D4ED8] bg-[#1D4ED8] text-white shadow-sm'
                                    : 'border-[#E2E8F0] bg-white text-[#475569] hover:bg-slate-50 hover:text-[#0F172A]'
                            }`}
                        >
                            <span>{tab.label}</span>
                            <span
                                className={`inline-flex min-w-[20px] items-center justify-center rounded-full px-1.5 py-0.5 text-[11px] font-bold ${
                                    isActive
                                        ? 'bg-white/20 text-white'
                                        : 'bg-slate-100 text-[#475569]'
                                }`}
                            >
                                {tab.count}
                            </span>
                        </button>
                    );
                })}
            </div>

            {/* Reservation List */}
            {items.length === 0 ? (
                <div className="mt-6 rounded-2xl border border-dashed border-[#E2E8F0] bg-white p-10 text-center shadow-sm">
                    <p className="text-base font-bold text-[#0F172A]">
                        {hasFilter
                            ? 'Tidak ada reservasi yang cocok dengan filter'
                            : 'Anda belum memiliki reservasi'}
                    </p>
                    <p className="mt-1 text-sm text-[#64748B]">
                        {hasFilter
                            ? 'Ubah tab status atau rentang tanggal untuk melihat riwayat lainnya.'
                            : 'Mulai dengan memesan ruangan kampus atau meja kantin.'}
                    </p>
                    <div className="mt-5 flex flex-wrap justify-center gap-3">
                        {hasFilter ? (
                            <button
                                type="button"
                                onClick={resetFilters}
                                className="rounded-xl border border-[#E2E8F0] bg-white px-4 py-2 text-sm font-semibold text-[#0F172A] hover:bg-slate-50"
                            >
                                Reset Filter
                            </button>
                        ) : (
                            <>
                                <Link
                                    href={route('facilities.index')}
                                    className="rounded-xl bg-[#1D4ED8] px-4 py-2 text-sm font-semibold text-white hover:bg-[#1E40AF]"
                                >
                                    Jelajahi Ruangan
                                </Link>
                                <Link
                                    href={route('canteens.index')}
                                    className="rounded-xl bg-[#0F766E] px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800"
                                >
                                    Jelajahi Kantin
                                </Link>
                            </>
                        )}
                    </div>
                </div>
            ) : (
                <div className="mt-5 space-y-4">
                    {items.map((item) => {
                        const formattedCode = item.code?.startsWith('#')
                            ? item.code
                            : `#${item.code}`;

                        return (
                            <article
                                key={item.id}
                                className="cv-auto flex flex-col gap-4 rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm transition-colors hover:border-slate-300 sm:flex-row sm:items-center sm:justify-between sm:p-5"
                            >
                                <div className="flex min-w-0 flex-1 flex-col gap-4 sm:flex-row sm:items-center">
                                    <ResourceThumbnail item={item} />

                                    <div className="min-w-0 flex-1">
                                        <div className="flex flex-wrap items-center gap-2.5">
                                            <span className="font-mono text-xs font-semibold text-[#64748B]">
                                                {formattedCode}
                                            </span>
                                            <StatusPill
                                                status={item.status}
                                                fallbackLabel={item.status_label}
                                            />
                                        </div>

                                        <h2 className="mt-1.5 truncate text-lg font-bold text-[#0F172A]">
                                            {item.resource_name}
                                        </h2>

                                        <div className="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs font-medium text-[#475569] sm:text-sm">
                                            <span className="inline-flex items-center gap-1.5">
                                                <svg
                                                    aria-hidden="true"
                                                    className="h-4 w-4 text-[#64748B]"
                                                    viewBox="0 0 24 24"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    strokeWidth="2"
                                                >
                                                    <rect
                                                        x="3"
                                                        y="4"
                                                        width="18"
                                                        height="18"
                                                        rx="2"
                                                    />
                                                    <path d="M16 2v4M8 2v4M3 10h18" />
                                                </svg>
                                                <span>
                                                    {item.service_date_full_label ??
                                                        item.service_date_label}
                                                </span>
                                            </span>
                                            <span className="inline-flex items-center gap-1.5">
                                                <svg
                                                    aria-hidden="true"
                                                    className="h-4 w-4 text-[#64748B]"
                                                    viewBox="0 0 24 24"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    strokeWidth="2"
                                                >
                                                    <circle
                                                        cx="12"
                                                        cy="12"
                                                        r="10"
                                                    />
                                                    <polyline points="12 6 12 12 16 14" />
                                                </svg>
                                                <span>
                                                    {item.time_range_label}
                                                    {Number(item.slot_count) > 1 &&
                                                        item.duration_label
                                                        ? ` · ${item.duration_label}`
                                                        : ''}
                                                </span>
                                            </span>
                                        </div>

                                        <div className="mt-1.5 flex items-center gap-1.5 text-xs font-medium text-[#475569] sm:text-sm">
                                            <svg
                                                aria-hidden="true"
                                                className="h-4 w-4 text-[#64748B]"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                strokeWidth="2"
                                            >
                                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                                <circle cx="9" cy="7" r="4" />
                                                <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                            </svg>
                                            <span>
                                                {item.participant_count} Orang
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                {/* Action buttons */}
                                <div className="flex shrink-0 flex-row gap-2 sm:w-36 sm:flex-col">
                                    {item.can_check_in && (
                                        <button
                                            type="button"
                                            disabled={checkingInId === item.id}
                                            onClick={() =>
                                                handleCheckIn(item.id)
                                            }
                                            className="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl border border-[#1D4ED8]/30 bg-blue-50/70 px-3.5 py-2 text-xs font-semibold text-[#1D4ED8] transition hover:bg-blue-100/70 disabled:opacity-60 sm:flex-none sm:text-sm"
                                        >
                                            <svg
                                                aria-hidden="true"
                                                className="h-3.5 w-3.5 fill-current"
                                                viewBox="0 0 24 24"
                                            >
                                                <polygon points="5 3 19 12 5 21 5 3" />
                                            </svg>
                                            <span>
                                                {checkingInId === item.id
                                                    ? 'Proses…'
                                                    : 'Check-in'}
                                            </span>
                                        </button>
                                    )}

                                    {item.can_complete && (
                                        <button
                                            type="button"
                                            disabled={completingId === item.id}
                                            onClick={() =>
                                                handleComplete(item.id)
                                            }
                                            className="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl border border-[#0F766E]/30 bg-teal-50/70 px-3.5 py-2 text-xs font-semibold text-[#0F766E] transition hover:bg-teal-100/70 disabled:opacity-60 sm:flex-none sm:text-sm"
                                        >
                                            <svg
                                                aria-hidden="true"
                                                className="h-3.5 w-3.5"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                strokeWidth="2.5"
                                                strokeLinecap="round"
                                                strokeLinejoin="round"
                                            >
                                                <polyline points="20 6 9 17 4 12" />
                                            </svg>
                                            <span>
                                                {completingId === item.id
                                                    ? 'Proses…'
                                                    : 'Selesai'}
                                            </span>
                                        </button>
                                    )}

                                    {item.has_qr_pass && (
                                        <Link
                                            href={route('bookings.show', item.id)}
                                            prefetch
                                            className="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-[#0F766E] px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-teal-800 sm:flex-none sm:text-sm"
                                        >
                                            <span>Buka QR Pass</span>
                                        </Link>
                                    )}

                                    <Link
                                        href={route('bookings.show', item.id)}
                                        prefetch
                                        className="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl border border-[#E2E8F0] bg-white px-3.5 py-2 text-xs font-semibold text-[#1D4ED8] transition-colors hover:bg-slate-50 sm:flex-none sm:text-sm"
                                    >
                                        <span>Detail →</span>
                                    </Link>

                                    {item.can_reschedule && (
                                        <Link
                                            href={route('bookings.reschedule', item.id)}
                                            prefetch
                                            className="inline-flex flex-1 items-center justify-center rounded-xl border border-[#E2E8F0] bg-white px-3.5 py-2 text-xs font-semibold text-[#0F172A] transition-colors hover:bg-slate-50 sm:flex-none sm:text-sm"
                                        >
                                            Ubah Jadwal
                                        </Link>
                                    )}

                                    {item.can_cancel && (
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setCancelTarget(item)
                                            }
                                            className="inline-flex flex-1 items-center justify-center rounded-xl border border-red-200 bg-white px-3.5 py-2 text-xs font-semibold text-[#B91C1C] transition hover:bg-red-50 sm:flex-none sm:text-sm"
                                        >
                                            Batalkan
                                        </button>
                                    )}
                                </div>
                            </article>
                        );
                    })}

                    {links.length > 3 && (
                        <nav
                            aria-label="Navigasi halaman riwayat"
                            className="mt-6 flex flex-wrap items-center justify-center gap-1.5"
                        >
                            {links.map((link, index) => (
                                <Link
                                    key={index}
                                    href={link.url ?? '#'}
                                    only={['reservations', 'filters', 'summary', 'noShowStatus']}
                                    preserveState
                                    preserveScroll
                                    className={`rounded-xl px-3.5 py-2 text-xs font-semibold transition ${
                                        link.active
                                            ? 'bg-[#1D4ED8] text-white shadow-sm'
                                            : link.url
                                              ? 'border border-[#E2E8F0] bg-white text-[#475569] hover:bg-slate-50'
                                              : 'cursor-not-allowed text-slate-300'
                                    }`}
                                >
                                    {link.label
                                        .replace(/&laquo;/g, '«')
                                        .replace(/&raquo;/g, '»')}
                                </Link>
                            ))}
                        </nav>
                    )}
                </div>
            )}

            {cancelTarget && (
                <Suspense fallback={null}>
                    <CancelReservationModal
                        reservation={cancelTarget}
                        show={Boolean(cancelTarget)}
                        onClose={() => setCancelTarget(null)}
                    />
                </Suspense>
            )}
        </>
    );
}

BookingsIndex.layout = renderAppLayout;
