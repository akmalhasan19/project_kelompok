import NoShowCooldownBanner from '@/Components/Booking/NoShowCooldownBanner';
import EditorialShell from '@/Components/Landing/EditorialShell';
import { HeadlineSwoosh } from '@/Components/Landing/LandingIllustrations';
import useEditorialTheme from '@/Hooks/useEditorialTheme';
import { Link, router } from '@inertiajs/react';
import { Suspense, lazy, useState } from 'react';

const CancelReservationModal = lazy(
    () => import('@/Components/Booking/CancelReservationModal'),
);

const STATUS_BADGE_MAP = {
    pending: {
        label: 'Menunggu',
        light: 'bg-[#FEF3C7] text-[#B45309] ring-amber-200/70',
        dark: 'bg-amber-500/15 text-amber-300 ring-amber-500/30',
        dot: 'bg-[#F59E0B]',
    },
    approved: {
        label: 'Disetujui',
        light: 'bg-[#DCFCE7] text-[#15803D] ring-emerald-200/70',
        dark: 'bg-emerald-500/15 text-emerald-300 ring-emerald-500/30',
        dot: 'bg-[#10B981]',
    },
    checked_in: {
        label: 'Sedang Berlangsung',
        light: 'bg-[#DBEAFE] text-[#1D4ED8] ring-blue-200/70',
        dark: 'bg-blue-500/15 text-blue-300 ring-blue-500/30',
        dot: 'bg-[#2563EB]',
    },
    completed: {
        label: 'Selesai',
        light: 'bg-[#D1FAE5] text-[#047857] ring-emerald-200/70',
        dark: 'bg-teal-500/15 text-teal-300 ring-teal-500/30',
        dot: 'bg-[#10B981]',
    },
    cancelled: {
        label: 'Dibatalkan',
        light: 'bg-slate-100 text-[#475569] ring-slate-200/70',
        dark: 'bg-slate-800 text-slate-300 ring-slate-700',
        dot: 'bg-slate-400',
    },
    rejected: {
        label: 'Ditolak',
        light: 'bg-red-50 text-[#B91C1C] ring-red-200/70',
        dark: 'bg-red-500/15 text-red-300 ring-red-500/30',
        dot: 'bg-[#EF4444]',
    },
    expired: {
        label: 'Kedaluwarsa',
        light: 'bg-orange-50 text-[#C2410C] ring-orange-200/70',
        dark: 'bg-orange-500/15 text-orange-300 ring-orange-500/30',
        dot: 'bg-[#F97316]',
    },
    no_show: {
        label: 'Tidak Hadir',
        light: 'bg-red-50 text-[#991B1B] ring-red-200/70',
        dark: 'bg-red-500/15 text-red-300 ring-red-500/30',
        dot: 'bg-[#DC2626]',
    },
};

function StatusPill({ status, fallbackLabel, isDark }) {
    const cfg = STATUS_BADGE_MAP[status] ?? {
        label: fallbackLabel ?? status,
        light: 'bg-slate-100 text-[#475569] ring-slate-200/70',
        dark: 'bg-slate-800 text-slate-300 ring-slate-700',
        dot: 'bg-slate-400',
    };

    return (
        <span
            className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-bold ring-1 ring-inset ${
                isDark ? cfg.dark : cfg.light
            }`}
        >
            <span className={`h-1.5 w-1.5 rounded-full ${cfg.dot}`} />
            <span>{cfg.label}</span>
        </span>
    );
}

function ResourceThumbnail({ item, isDark }) {
    const isRoom = item.resource_type === 'interval';

    return (
        <div
            className={`relative h-36 w-full shrink-0 overflow-hidden rounded-2xl sm:h-28 sm:w-44 ${
                isDark ? 'bg-slate-800' : 'bg-slate-100'
            }`}
        >
            {item.cover_url ? (
                <img
                    src={item.cover_url}
                    alt={item.resource_name}
                    className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.04]"
                    loading="lazy"
                    decoding="async"
                />
            ) : (
                <div
                    className={`flex h-full w-full items-center justify-center ${
                        isRoom
                            ? isDark
                                ? 'bg-gradient-to-br from-slate-800 via-blue-950/60 to-slate-900 text-blue-400/50'
                                : 'bg-gradient-to-br from-slate-200 via-blue-50 to-slate-100 text-[#2563EB]/45'
                            : isDark
                              ? 'bg-gradient-to-br from-slate-800 via-teal-950/60 to-slate-900 text-teal-400/50'
                              : 'bg-gradient-to-br from-emerald-50 via-teal-50 to-slate-100 text-[#0F766E]/45'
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
                className={`absolute bottom-2 left-2 rounded-full px-2.5 py-0.5 text-[11px] font-bold shadow-sm backdrop-blur-sm ${
                    isRoom
                        ? isDark
                            ? 'bg-slate-950/85 text-blue-300 ring-1 ring-blue-500/30'
                            : 'bg-white/95 text-[#2563EB]'
                        : isDark
                          ? 'bg-slate-950/85 text-teal-300 ring-1 ring-teal-500/30'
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
    const { isDark, toggleTheme } = useEditorialTheme();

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
        {
            value: 'pending',
            label: 'Menunggu',
            count: statusCounts.pending ?? 0,
        },
        {
            value: 'approved',
            label: 'Disetujui',
            count: statusCounts.approved ?? 0,
        },
        {
            value: 'checked_in',
            label: 'Sedang Berlangsung',
            count: statusCounts.checked_in ?? 0,
        },
        {
            value: 'completed',
            label: 'Selesai',
            count: statusCounts.completed ?? 0,
        },
        {
            value: 'cancelled',
            label: 'Dibatalkan',
            count: statusCounts.cancelled ?? 0,
        },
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
        <EditorialShell
            title="Booking Saya"
            activeNav="bookings"
            accent="blue"
            showHeroBackdrop={false}
            isDark={isDark}
            onToggleTheme={toggleTheme}
        >
            <div className="mx-auto max-w-[1360px] px-4 pb-16 pt-8 sm:px-8 sm:pt-10 lg:px-12">
                {/* Editorial Page Header (Clean, No Hero Backdrop Photo) */}
                <div className="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p
                            className={`text-xs font-bold uppercase tracking-wider ${
                                isDark ? 'text-blue-400' : 'text-[#2563EB]'
                            }`}
                        >
                            Manajemen Reservasi
                        </p>
                        <h1
                            className={`mt-1.5 font-display text-[30px] font-extrabold leading-[1.1] tracking-[-0.03em] sm:text-[38px] ${
                                isDark ? 'text-white' : 'text-[#0B1739]'
                            }`}
                        >
                            Booking{' '}
                            <span className="relative inline-block text-[#2563EB]">
                                Saya
                                <HeadlineSwoosh
                                    accent="blue"
                                    className="pointer-events-none absolute -bottom-1.5 left-0 h-2.5 w-full"
                                />
                            </span>
                        </h1>
                        <p
                            className={`mt-2.5 max-w-xl text-sm leading-relaxed sm:text-[15px] ${
                                isDark ? 'text-slate-400' : 'text-[#475569]'
                            }`}
                        >
                            Kelola seluruh reservasi ruangan dan meja kantin
                            Anda di CampusSpace secara real-time.
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2.5">
                        <button
                            type="button"
                            onClick={() => setShowDateFilter((prev) => !prev)}
                            className={`inline-flex items-center gap-2 rounded-full border px-4 py-2.5 text-xs font-bold transition ${
                                showDateFilter || from || to
                                    ? isDark
                                        ? 'border-blue-500/40 bg-blue-500/15 text-blue-300'
                                        : 'border-[#93C5FD] bg-[#EFF6FF] text-[#2563EB]'
                                    : isDark
                                      ? 'border-slate-700 bg-slate-900 text-slate-200 hover:border-blue-500/50 hover:text-white'
                                      : 'border-slate-200 bg-white text-[#334155] shadow-sm hover:border-[#93C5FD] hover:text-[#2563EB]'
                            }`}
                        >
                            <svg
                                aria-hidden="true"
                                className="h-4 w-4"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                            >
                                <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3" />
                            </svg>
                            <span>Filter Tanggal</span>
                        </button>

                        <Link
                            href={route('bookings.create', {
                                resource_type: 'interval',
                            })}
                            className="inline-flex items-center gap-1.5 rounded-full bg-[#2563EB] px-5 py-2.5 text-xs font-bold text-white shadow-[0_8px_22px_rgba(37,99,235,0.32)] transition hover:bg-[#1D4ED8]"
                        >
                            <span>+ Booking Ruangan</span>
                        </Link>
                    </div>
                </div>

                <NoShowCooldownBanner
                    noShowStatus={noShowStatus}
                    isDark={isDark}
                    className="mt-6"
                />

                {/* 3 Editorial KPI Summary Cards */}
                <section
                    aria-label="Ringkasan reservasi"
                    className="mt-7 grid grid-cols-1 gap-5 md:grid-cols-3"
                >
                    {/* Card 1: Reservasi Aktif */}
                    <div
                        className={`flex flex-col justify-between rounded-[20px] border p-5 transition-all duration-200 sm:p-6 ${
                            isDark
                                ? 'border-slate-800 bg-slate-900 shadow-[0_10px_28px_rgba(0,0,0,0.35)]'
                                : 'border-slate-100/90 bg-white shadow-[0_8px_28px_rgba(15,23,42,0.06)]'
                        }`}
                    >
                        <div className="flex items-center gap-3">
                            <span
                                className={`inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ${
                                    isDark
                                        ? 'bg-blue-500/15 text-blue-400 ring-1 ring-blue-500/25'
                                        : 'bg-[#EFF6FF] text-[#2563EB] ring-1 ring-blue-100'
                                }`}
                            >
                                <svg
                                    aria-hidden="true"
                                    className="h-5 w-5"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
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
                                </svg>
                            </span>
                            <span
                                className={`text-sm font-semibold ${
                                    isDark ? 'text-slate-300' : 'text-[#475569]'
                                }`}
                            >
                                Reservasi Aktif
                            </span>
                        </div>

                        <div className="mt-4 flex items-baseline gap-1.5">
                            <span
                                className={`font-display text-3xl font-extrabold tracking-tight ${
                                    isDark ? 'text-white' : 'text-[#0B1739]'
                                }`}
                            >
                                {activeCount}
                            </span>
                            <span className="font-display text-2xl font-extrabold text-[#2563EB]">
                                / {weeklyQuotaLimit}
                            </span>
                            <span
                                className={`ml-1 text-xs font-medium sm:text-sm ${
                                    isDark ? 'text-slate-400' : 'text-[#64748B]'
                                }`}
                            >
                                kuota mingguan
                            </span>
                        </div>

                        <div
                            className={`mt-5 h-2 w-full overflow-hidden rounded-full ${
                                isDark ? 'bg-slate-800' : 'bg-slate-100'
                            }`}
                        >
                            <div
                                className="h-full w-full origin-left rounded-full bg-gradient-to-r from-[#2563EB] to-[#60A5FA] transition-transform duration-300 ease-out"
                                style={{
                                    transform: `scaleX(${quotaPercent / 100})`,
                                }}
                            />
                        </div>
                    </div>

                    {/* Card 2: Menunggu Persetujuan */}
                    <div
                        className={`flex flex-col justify-between rounded-[20px] border p-5 transition-all duration-200 sm:p-6 ${
                            isDark
                                ? 'border-amber-500/25 bg-gradient-to-br from-amber-950/35 via-slate-900 to-slate-900 shadow-[0_10px_28px_rgba(0,0,0,0.35)]'
                                : 'border-amber-200/75 bg-gradient-to-br from-[#FFFBEB] via-[#FEF9EC] to-white shadow-[0_8px_28px_rgba(217,119,6,0.08)]'
                        }`}
                    >
                        <div className="flex items-center gap-3">
                            <span
                                className={`inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ${
                                    isDark
                                        ? 'bg-amber-500/15 text-amber-400 ring-1 ring-amber-500/25'
                                        : 'bg-amber-100/80 text-[#D97706] ring-1 ring-amber-200/70'
                                }`}
                            >
                                <svg
                                    aria-hidden="true"
                                    className="h-5 w-5"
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
                            </span>
                            <span
                                className={`text-sm font-semibold ${
                                    isDark ? 'text-slate-300' : 'text-[#475569]'
                                }`}
                            >
                                Menunggu Persetujuan
                            </span>
                        </div>

                        <div className="mt-4">
                            <p
                                className={`font-display text-3xl font-extrabold tracking-tight ${
                                    isDark ? 'text-white' : 'text-[#0B1739]'
                                }`}
                            >
                                {pendingCount}{' '}
                                <span
                                    className={`text-xl font-bold ${
                                        isDark
                                            ? 'text-amber-300'
                                            : 'text-[#B45309]'
                                    }`}
                                >
                                    Pending
                                </span>
                            </p>
                        </div>

                        <div className="mt-4">
                            {pendingCount > 0 ? (
                                <button
                                    type="button"
                                    onClick={() => handleTabClick('pending')}
                                    className={`text-xs font-bold transition hover:underline ${
                                        isDark
                                            ? 'text-amber-300'
                                            : 'text-[#B45309]'
                                    }`}
                                >
                                    Lihat pengajuan menunggu →
                                </button>
                            ) : (
                                <span
                                    className={`text-xs font-medium ${
                                        isDark
                                            ? 'text-amber-200/70'
                                            : 'text-[#92400E]/80'
                                    }`}
                                >
                                    Tidak ada pengajuan yang tertunda
                                </span>
                            )}
                        </div>
                    </div>

                    {/* Card 3: Jadwal Terdekat */}
                    <div
                        className={`flex flex-col justify-between rounded-[20px] border p-5 transition-all duration-200 sm:p-6 ${
                            isDark
                                ? 'border-emerald-500/25 bg-gradient-to-br from-emerald-950/35 via-slate-900 to-slate-900 shadow-[0_10px_28px_rgba(0,0,0,0.35)]'
                                : 'border-emerald-200/75 bg-gradient-to-br from-[#ECFDF5] via-[#F4FDF9] to-white shadow-[0_8px_28px_rgba(5,150,105,0.08)]'
                        }`}
                    >
                        <div className="flex items-center gap-3">
                            <span
                                className={`inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ${
                                    isDark
                                        ? 'bg-emerald-500/15 text-emerald-400 ring-1 ring-emerald-500/25'
                                        : 'bg-emerald-100/80 text-[#059669] ring-1 ring-emerald-200/70'
                                }`}
                            >
                                <svg
                                    aria-hidden="true"
                                    className="h-5 w-5"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                >
                                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
                                </svg>
                            </span>
                            <span
                                className={`text-sm font-semibold ${
                                    isDark ? 'text-slate-300' : 'text-[#475569]'
                                }`}
                            >
                                Jadwal Terdekat
                            </span>
                        </div>

                        {nearest ? (
                            <>
                                <div className="mt-3">
                                    <p
                                        className={`truncate font-display text-base font-extrabold ${
                                            isDark
                                                ? 'text-white'
                                                : 'text-[#0B1739]'
                                        }`}
                                    >
                                        {nearest.resource_name}
                                    </p>
                                    <p
                                        className={`mt-1 flex items-center gap-1.5 text-xs font-medium ${
                                            isDark
                                                ? 'text-slate-300'
                                                : 'text-[#475569]'
                                        }`}
                                    >
                                        <svg
                                            aria-hidden="true"
                                            className={`h-3.5 w-3.5 shrink-0 ${
                                                isDark
                                                    ? 'text-slate-400'
                                                    : 'text-[#64748B]'
                                            }`}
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

                                <div className="mt-4 flex flex-col gap-2">
                                    {nearest.can_check_in ? (
                                        <button
                                            type="button"
                                            disabled={
                                                checkingInId === nearest.id
                                            }
                                            onClick={() =>
                                                handleCheckIn(nearest.id)
                                            }
                                            className="inline-flex w-full items-center justify-center gap-1.5 rounded-full bg-[#2563EB] px-4 py-2 text-xs font-bold text-white shadow-[0_6px_18px_rgba(37,99,235,0.28)] transition hover:bg-[#1D4ED8] disabled:opacity-60"
                                        >
                                            <span>
                                                {checkingInId === nearest.id
                                                    ? 'Memproses...'
                                                    : 'Check-in Sekarang →'}
                                            </span>
                                        </button>
                                    ) : (
                                        <Link
                                            href={route(
                                                'bookings.show',
                                                nearest.id,
                                            )}
                                            className="inline-flex w-full items-center justify-center gap-1.5 rounded-full bg-[#2563EB] px-4 py-2 text-xs font-bold text-white shadow-[0_6px_18px_rgba(37,99,235,0.28)] transition hover:bg-[#1D4ED8]"
                                        >
                                            <span>Lihat Detail →</span>
                                        </Link>
                                    )}

                                    {nearest.has_qr_pass && (
                                        <Link
                                            href={route(
                                                'bookings.show',
                                                nearest.id,
                                            )}
                                            className="inline-flex w-full items-center justify-center gap-1.5 rounded-full bg-[#0F766E] px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-[#115E59]"
                                        >
                                            <span>Buka QR Pass</span>
                                        </Link>
                                    )}
                                </div>
                            </>
                        ) : (
                            <div className="mt-3.5 flex flex-1 flex-col justify-between gap-3.5">
                                <p
                                    className={`text-sm font-medium ${
                                        isDark
                                            ? 'text-slate-300'
                                            : 'text-[#475569]'
                                    }`}
                                >
                                    Belum ada jadwal aktif terdekat.
                                </p>
                                <Link
                                    href={route('facilities.index')}
                                    className="inline-flex w-full items-center justify-center rounded-full bg-[#2563EB] px-4 py-2.5 text-xs font-bold text-white shadow-[0_6px_18px_rgba(37,99,235,0.28)] transition hover:bg-[#1D4ED8]"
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
                        className={`mt-5 grid gap-4 rounded-[20px] border p-5 sm:grid-cols-3 ${
                            isDark
                                ? 'border-slate-800 bg-slate-900 shadow-[0_10px_28px_rgba(0,0,0,0.35)]'
                                : 'border-slate-200/90 bg-white shadow-[0_8px_24px_rgba(15,23,42,0.05)]'
                        }`}
                    >
                        <div>
                            <label
                                htmlFor="filter_from"
                                className={`block text-[11px] font-bold uppercase tracking-wider ${
                                    isDark ? 'text-slate-400' : 'text-[#64748B]'
                                }`}
                            >
                                Dari tanggal
                            </label>
                            <input
                                id="filter_from"
                                type="date"
                                value={from}
                                onChange={(e) => setFrom(e.target.value)}
                                className={`mt-1.5 block w-full rounded-xl text-sm transition focus:border-[#2563EB] focus:ring-[#2563EB] ${
                                    isDark
                                        ? 'border-slate-700 bg-slate-950/70 text-white [color-scheme:dark]'
                                        : 'border-slate-200 bg-[#FAFBFD] text-[#0F172A]'
                                }`}
                            />
                        </div>
                        <div>
                            <label
                                htmlFor="filter_to"
                                className={`block text-[11px] font-bold uppercase tracking-wider ${
                                    isDark ? 'text-slate-400' : 'text-[#64748B]'
                                }`}
                            >
                                Sampai tanggal
                            </label>
                            <input
                                id="filter_to"
                                type="date"
                                value={to}
                                onChange={(e) => setTo(e.target.value)}
                                className={`mt-1.5 block w-full rounded-xl text-sm transition focus:border-[#2563EB] focus:ring-[#2563EB] ${
                                    isDark
                                        ? 'border-slate-700 bg-slate-950/70 text-white [color-scheme:dark]'
                                        : 'border-slate-200 bg-[#FAFBFD] text-[#0F172A]'
                                }`}
                            />
                        </div>
                        <div className="flex items-end gap-2">
                            <button
                                type="submit"
                                disabled={loading}
                                className="flex-1 rounded-full bg-[#2563EB] px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-[#1D4ED8] disabled:opacity-60"
                            >
                                {loading ? 'Memuat…' : 'Terapkan'}
                            </button>
                            {hasFilter && (
                                <button
                                    type="button"
                                    onClick={resetFilters}
                                    className={`rounded-full border px-4 py-2.5 text-xs font-bold transition ${
                                        isDark
                                            ? 'border-slate-700 bg-slate-800 text-slate-200 hover:bg-slate-700'
                                            : 'border-slate-200 bg-white text-[#475569] hover:bg-slate-50'
                                    }`}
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
                    className="scrollbar-none mt-7 flex items-center gap-2 overflow-x-auto pb-1"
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
                                className={`inline-flex shrink-0 items-center gap-2 rounded-full border px-4 py-2 text-xs font-bold transition sm:text-[13px] ${
                                    isActive
                                        ? 'border-[#2563EB] bg-[#2563EB] text-white shadow-[0_6px_18px_rgba(37,99,235,0.28)]'
                                        : isDark
                                          ? 'border-slate-700/90 bg-slate-900 text-slate-300 hover:border-blue-500/60 hover:text-white'
                                          : 'border-slate-200 bg-white text-[#334155] hover:border-[#93C5FD] hover:text-[#2563EB]'
                                }`}
                            >
                                <span>{tab.label}</span>
                                <span
                                    className={`inline-flex min-w-[20px] items-center justify-center rounded-full px-1.5 py-0.5 text-[11px] font-bold ${
                                        isActive
                                            ? 'bg-white/20 text-white'
                                            : isDark
                                              ? 'bg-slate-800 text-slate-300'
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
                    <div
                        className={`mt-6 rounded-[20px] border border-dashed px-6 py-12 text-center sm:p-14 ${
                            isDark
                                ? 'border-slate-700/90 bg-slate-900/60'
                                : 'border-slate-300/90 bg-white shadow-[0_8px_24px_rgba(15,23,42,0.04)]'
                        }`}
                    >
                        <div
                            className={`mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-2xl ${
                                isDark
                                    ? 'bg-blue-500/15 text-blue-400 ring-1 ring-blue-500/25'
                                    : 'bg-[#EFF6FF] text-[#2563EB] ring-1 ring-blue-100'
                            }`}
                        >
                            <svg
                                aria-hidden="true"
                                className="h-6 w-6"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="1.9"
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
                        </div>

                        <p
                            className={`font-display text-lg font-extrabold tracking-tight ${
                                isDark ? 'text-white' : 'text-[#0B1739]'
                            }`}
                        >
                            {hasFilter
                                ? 'Tidak ada reservasi yang cocok dengan filter'
                                : 'Anda belum memiliki reservasi'}
                        </p>
                        <p
                            className={`mx-auto mt-1.5 max-w-md text-sm ${
                                isDark ? 'text-slate-400' : 'text-[#64748B]'
                            }`}
                        >
                            {hasFilter
                                ? 'Ubah tab status atau rentang tanggal untuk melihat riwayat lainnya.'
                                : 'Mulai dengan memesan ruangan kampus atau meja kantin.'}
                        </p>
                        <div className="mt-6 flex flex-wrap justify-center gap-3">
                            {hasFilter ? (
                                <button
                                    type="button"
                                    onClick={resetFilters}
                                    className={`rounded-full border px-5 py-2.5 text-xs font-bold transition ${
                                        isDark
                                            ? 'border-slate-700 bg-slate-800 text-white hover:bg-slate-700'
                                            : 'border-slate-200 bg-white text-[#0F172A] shadow-sm hover:bg-slate-50'
                                    }`}
                                >
                                    Reset Filter
                                </button>
                            ) : (
                                <>
                                    <Link
                                        href={route('facilities.index')}
                                        className="rounded-full bg-[#2563EB] px-6 py-2.5 text-xs font-bold text-white shadow-[0_8px_22px_rgba(37,99,235,0.3)] transition hover:bg-[#1D4ED8]"
                                    >
                                        Jelajahi Ruangan
                                    </Link>
                                    <Link
                                        href={route('canteens.index')}
                                        className="rounded-full bg-[#0F766E] px-6 py-2.5 text-xs font-bold text-white shadow-[0_8px_22px_rgba(15,118,110,0.3)] transition hover:bg-[#115E59]"
                                    >
                                        Jelajahi Kantin
                                    </Link>
                                </>
                            )}
                        </div>
                    </div>
                ) : (
                    <div className="mt-6 space-y-4">
                        {items.map((item) => {
                            const formattedCode = item.code?.startsWith('#')
                                ? item.code
                                : `#${item.code}`;

                            return (
                                <article
                                    key={item.id}
                                    className={`cv-auto group flex flex-col gap-4 rounded-[20px] border p-4 transition-all duration-300 hover:-translate-y-0.5 sm:flex-row sm:items-center sm:justify-between sm:p-5 ${
                                        isDark
                                            ? 'border-slate-800 bg-slate-900 shadow-[0_10px_28px_rgba(0,0,0,0.35)] hover:border-blue-500/45'
                                            : 'border-slate-100/90 bg-white shadow-[0_8px_28px_rgba(15,23,42,0.06)] hover:shadow-[0_14px_34px_rgba(37,99,235,0.10)]'
                                    }`}
                                >
                                    <div className="flex min-w-0 flex-1 flex-col gap-4 sm:flex-row sm:items-center">
                                        <ResourceThumbnail
                                            item={item}
                                            isDark={isDark}
                                        />

                                        <div className="min-w-0 flex-1">
                                            <div className="flex flex-wrap items-center gap-2.5">
                                                <span
                                                    className={`font-mono text-xs font-semibold ${
                                                        isDark
                                                            ? 'text-slate-400'
                                                            : 'text-[#64748B]'
                                                    }`}
                                                >
                                                    {formattedCode}
                                                </span>
                                                <StatusPill
                                                    status={item.status}
                                                    fallbackLabel={
                                                        item.status_label
                                                    }
                                                    isDark={isDark}
                                                />
                                            </div>

                                            <h2
                                                className={`mt-1.5 truncate font-display text-lg font-extrabold tracking-tight transition-colors group-hover:text-[#2563EB] ${
                                                    isDark
                                                        ? 'text-white'
                                                        : 'text-[#0B1739]'
                                                }`}
                                            >
                                                {item.resource_name}
                                            </h2>

                                            <div
                                                className={`mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs font-medium sm:text-sm ${
                                                    isDark
                                                        ? 'text-slate-300'
                                                        : 'text-[#475569]'
                                                }`}
                                            >
                                                <span className="inline-flex items-center gap-1.5">
                                                    <svg
                                                        aria-hidden="true"
                                                        className={`h-4 w-4 ${
                                                            isDark
                                                                ? 'text-slate-400'
                                                                : 'text-[#64748B]'
                                                        }`}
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
                                                        className={`h-4 w-4 ${
                                                            isDark
                                                                ? 'text-slate-400'
                                                                : 'text-[#64748B]'
                                                        }`}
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
                                                        {Number(
                                                            item.slot_count,
                                                        ) > 1 &&
                                                        item.duration_label
                                                            ? ` · ${item.duration_label}`
                                                            : ''}
                                                    </span>
                                                </span>
                                            </div>

                                            <div
                                                className={`mt-1.5 flex items-center gap-1.5 text-xs font-medium sm:text-sm ${
                                                    isDark
                                                        ? 'text-slate-300'
                                                        : 'text-[#475569]'
                                                }`}
                                            >
                                                <svg
                                                    aria-hidden="true"
                                                    className={`h-4 w-4 ${
                                                        isDark
                                                            ? 'text-slate-400'
                                                            : 'text-[#64748B]'
                                                    }`}
                                                    viewBox="0 0 24 24"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    strokeWidth="2"
                                                >
                                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                                    <circle
                                                        cx="9"
                                                        cy="7"
                                                        r="4"
                                                    />
                                                    <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                                    <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                                </svg>
                                                <span>
                                                    {item.participant_count}{' '}
                                                    Orang
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    {/* Action buttons */}
                                    <div className="flex shrink-0 flex-row flex-wrap gap-2 sm:w-40 sm:flex-col">
                                        {item.can_check_in && (
                                            <button
                                                type="button"
                                                disabled={
                                                    checkingInId === item.id
                                                }
                                                onClick={() =>
                                                    handleCheckIn(item.id)
                                                }
                                                className={`inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-bold transition disabled:opacity-60 sm:flex-none sm:text-sm ${
                                                    isDark
                                                        ? 'border-blue-500/40 bg-blue-500/15 text-blue-300 hover:bg-blue-500/25'
                                                        : 'border-[#2563EB]/30 bg-blue-50/80 text-[#2563EB] hover:bg-blue-100/80'
                                                }`}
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
                                                disabled={
                                                    completingId === item.id
                                                }
                                                onClick={() =>
                                                    handleComplete(item.id)
                                                }
                                                className={`inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-bold transition disabled:opacity-60 sm:flex-none sm:text-sm ${
                                                    isDark
                                                        ? 'border-teal-500/40 bg-teal-500/15 text-teal-300 hover:bg-teal-500/25'
                                                        : 'border-[#0F766E]/30 bg-teal-50/80 text-[#0F766E] hover:bg-teal-100/80'
                                                }`}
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
                                                href={route(
                                                    'bookings.show',
                                                    item.id,
                                                )}
                                                prefetch
                                                className="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-[#0F766E] px-3.5 py-2 text-xs font-bold text-white shadow-sm transition-colors hover:bg-[#115E59] sm:flex-none sm:text-sm"
                                            >
                                                <span>Buka QR Pass</span>
                                            </Link>
                                        )}

                                        <Link
                                            href={route(
                                                'bookings.show',
                                                item.id,
                                            )}
                                            prefetch
                                            className={`inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-bold transition-colors sm:flex-none sm:text-sm ${
                                                isDark
                                                    ? 'border-slate-700 bg-slate-800/80 text-blue-300 hover:border-blue-500/50 hover:bg-slate-800'
                                                    : 'border-slate-200 bg-white text-[#2563EB] hover:border-[#93C5FD] hover:bg-[#EFF6FF]/60'
                                            }`}
                                        >
                                            <span>Detail →</span>
                                        </Link>

                                        {item.can_reschedule && (
                                            <Link
                                                href={route(
                                                    'bookings.reschedule',
                                                    item.id,
                                                )}
                                                prefetch
                                                className={`inline-flex flex-1 items-center justify-center rounded-xl border px-3.5 py-2 text-xs font-bold transition-colors sm:flex-none sm:text-sm ${
                                                    isDark
                                                        ? 'border-slate-700 bg-slate-800/80 text-slate-200 hover:bg-slate-800'
                                                        : 'border-slate-200 bg-white text-[#0F172A] hover:bg-slate-50'
                                                }`}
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
                                                className={`inline-flex flex-1 items-center justify-center rounded-xl border px-3.5 py-2 text-xs font-bold transition sm:flex-none sm:text-sm ${
                                                    isDark
                                                        ? 'border-red-500/35 bg-red-950/30 text-red-300 hover:bg-red-950/60'
                                                        : 'border-red-200 bg-white text-[#B91C1C] hover:bg-red-50'
                                                }`}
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
                                className="mt-7 flex flex-wrap items-center justify-center gap-1.5"
                            >
                                {links.map((link, index) => (
                                    <Link
                                        key={index}
                                        href={link.url ?? '#'}
                                        only={[
                                            'reservations',
                                            'filters',
                                            'summary',
                                            'noShowStatus',
                                        ]}
                                        preserveState
                                        preserveScroll
                                        className={`rounded-full px-4 py-2 text-xs font-bold transition ${
                                            link.active
                                                ? 'bg-[#2563EB] text-white shadow-sm'
                                                : link.url
                                                  ? isDark
                                                      ? 'border border-slate-700 bg-slate-900 text-slate-300 hover:border-blue-500/60 hover:text-white'
                                                      : 'border border-slate-200 bg-white text-[#475569] hover:border-[#93C5FD] hover:text-[#2563EB]'
                                                  : isDark
                                                    ? 'cursor-not-allowed text-slate-600'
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
                            isDark={isDark}
                            onClose={() => setCancelTarget(null)}
                        />
                    </Suspense>
                )}
            </div>
        </EditorialShell>
    );
}
