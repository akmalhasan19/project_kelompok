import NoShowCooldownBanner from '@/Components/Booking/NoShowCooldownBanner';
import EditorialShell from '@/Components/Landing/EditorialShell';
import { HeadlineSwoosh } from '@/Components/Landing/LandingIllustrations';
import useEditorialTheme from '@/Hooks/useEditorialTheme';
import { Link, router, usePage } from '@inertiajs/react';

const STATUS_TONE = {
    pending: {
        light: 'bg-[#FEF3C7] text-[#B45309] border-amber-200/80',
        dark: 'bg-amber-500/15 text-amber-300 border-amber-500/30',
    },
    approved: {
        light: 'bg-[#DBEAFE] text-[#1D4ED8] border-blue-200/80',
        dark: 'bg-blue-500/15 text-blue-300 border-blue-500/30',
    },
    checked_in: {
        light: 'bg-[#DCFCE7] text-[#0F766E] border-emerald-200/80',
        dark: 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
    },
};

export default function Dashboard({
    bookingSummary = null,
    canteenSummary = null,
    managerSummary = null,
    adminSummary = null,
    todayLabel = null,
    noShowStatus = null,
}) {
    const { isDark, toggleTheme } = useEditorialTheme();
    const user = usePage().props.auth.user;
    const roles = user.roles ?? [];
    const isAdmin = roles.includes('Admin');
    const isManager = roles.includes('Manager');

    const quota = bookingSummary ?? {
        weekly_active_count: 0,
        weekly_quota_limit: 3,
        pending_count: 0,
        approved_count: 0,
        checked_in_count: 0,
        nearest_reservation: null,
    };
    const nearest = quota.nearest_reservation;
    const quotaPercent = Math.min(
        100,
        Math.round(
            (quota.weekly_active_count / Math.max(1, quota.weekly_quota_limit)) *
                100,
        ),
    );

    const cards = [
        {
            title: 'Booking Saya',
            description:
                'Pantau kuota mingguan, check-in jadwal terdekat, dan kelola riwayat reservasi Anda.',
            href: route('bookings.index'),
            cta: 'Buka Booking Saya →',
            tone: 'blue',
            icon: (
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
                    <rect x="3" y="4" width="18" height="18" rx="2" />
                    <path d="M16 2v4M8 2v4M3 10h18" />
                    <path d="M9 16l2 2 4-4" />
                </svg>
            ),
        },
        {
            title: 'Katalog Ruangan',
            description:
                'Telusuri ruang kelas, ruang seminar, laboratorium, dan auditorium kampus.',
            href: route('facilities.index'),
            cta: 'Jelajahi Ruangan →',
            tone: 'indigo',
            icon: (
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
                    <path d="M3 21h18" />
                    <path d="M5 21V7l8-4v18" />
                    <path d="M19 21V11l-6-4" />
                </svg>
            ),
        },
        {
            title: 'Kantin Kampus',
            description:
                'Pilih zona & denah meja kantin yang tersedia untuk makan atau diskusi santai.',
            href: route('canteens.index'),
            cta: 'Jelajahi Kantin →',
            tone: 'teal',
            icon: (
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
                    <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2" />
                    <path d="M7 2v20" />
                    <path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7" />
                </svg>
            ),
        },
    ];

    const toneClasses = {
        blue: isDark
            ? 'bg-blue-500/15 text-blue-400 ring-1 ring-blue-500/25'
            : 'bg-[#EFF6FF] text-[#2563EB] ring-1 ring-blue-100',
        indigo: isDark
            ? 'bg-indigo-500/15 text-indigo-400 ring-1 ring-indigo-500/25'
            : 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-100',
        teal: isDark
            ? 'bg-teal-500/15 text-teal-400 ring-1 ring-teal-500/25'
            : 'bg-[#ECFDF5] text-[#0F766E] ring-1 ring-emerald-100',
    };

    const cardSurfaceClass = isDark
        ? 'border-slate-800 bg-slate-900 shadow-[0_10px_28px_rgba(0,0,0,0.35)]'
        : 'border-slate-100/90 bg-white shadow-[0_8px_28px_rgba(15,23,42,0.06)]';

    const nearestStatusBadge =
        STATUS_TONE[nearest?.status]?.[isDark ? 'dark' : 'light'] ??
        (isDark
            ? 'border-slate-700 bg-slate-800 text-slate-300'
            : 'border-slate-200 bg-slate-50 text-slate-600');

    return (
        <EditorialShell
            title="Dashboard"
            activeNav="dashboard"
            accent="blue"
            showHeroBackdrop={false}
            isDark={isDark}
            onToggleTheme={toggleTheme}
        >
            <div className="mx-auto max-w-[1360px] px-4 pb-16 pt-8 sm:px-8 sm:pt-10 lg:px-12">
                {/* Editorial Welcome Header (Clean, No Hero Backdrop Photo) */}
                <section
                    className={`rounded-[24px] border p-6 transition-colors sm:p-7 ${
                        isDark
                            ? 'border-slate-800 bg-gradient-to-br from-slate-900 via-slate-900 to-[#111C33] shadow-[0_12px_32px_rgba(0,0,0,0.38)]'
                            : 'border-slate-100/90 bg-gradient-to-br from-white via-[#FAFBFD] to-[#EFF6FF]/60 shadow-[0_8px_28px_rgba(15,23,42,0.06)]'
                    }`}
                >
                    <div className="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p
                                className={`text-xs font-bold uppercase tracking-wider ${
                                    isDark ? 'text-blue-400' : 'text-[#2563EB]'
                                }`}
                            >
                                Selamat datang kembali
                            </p>
                            <h1
                                className={`mt-1.5 font-display text-[26px] font-extrabold leading-[1.12] tracking-[-0.028em] sm:text-[34px] ${
                                    isDark ? 'text-white' : 'text-[#0B1739]'
                                }`}
                            >
                                <span className="relative inline-block">
                                    {user.name}
                                    <HeadlineSwoosh
                                        accent="blue"
                                        className="pointer-events-none absolute -bottom-1.5 left-0 h-2.5 w-32 max-w-full"
                                    />
                                </span>
                            </h1>
                            <div className="mt-4 flex flex-wrap items-center gap-2.5">
                                {roles.map((role) => (
                                    <span
                                        key={role}
                                        className={`inline-flex items-center rounded-full px-3 py-1 text-xs font-bold ring-1 ring-inset ${
                                            isDark
                                                ? 'bg-blue-500/15 text-blue-300 ring-blue-500/30'
                                                : 'bg-[#EFF6FF] text-[#2563EB] ring-blue-200/70'
                                        }`}
                                    >
                                        {role}
                                    </span>
                                ))}
                                <span
                                    className={`text-xs font-medium sm:text-sm ${
                                        isDark
                                            ? 'text-slate-400'
                                            : 'text-[#64748B]'
                                    }`}
                                >
                                    {user.email}
                                </span>
                            </div>
                        </div>

                        <div className="flex flex-wrap items-center gap-2.5">
                            <Link
                                href={route('bookings.create', {
                                    resource_type: 'interval',
                                })}
                                prefetch
                                className="inline-flex items-center justify-center rounded-full bg-[#2563EB] px-5 py-2.5 text-xs font-bold text-white shadow-[0_8px_22px_rgba(37,99,235,0.32)] transition hover:bg-[#1D4ED8] sm:text-sm"
                            >
                                + Booking Ruangan
                            </Link>
                            <Link
                                href={route('bookings.create', {
                                    resource_type: 'table_slot',
                                })}
                                prefetch
                                className="inline-flex items-center justify-center rounded-full bg-[#0F766E] px-5 py-2.5 text-xs font-bold text-white shadow-[0_8px_22px_rgba(15,118,110,0.3)] transition hover:bg-[#115E59] sm:text-sm"
                            >
                                + Booking Kantin
                            </Link>
                        </div>
                    </div>
                </section>

                <NoShowCooldownBanner
                    noShowStatus={noShowStatus}
                    isDark={isDark}
                    className="mt-6"
                />

                {/* Primary Overview Grid: Kuota Mingguan & Jadwal Terdekat */}
                <section className="mt-6 grid gap-5 lg:grid-cols-2">
                    {/* Kuota Mingguan */}
                    <article
                        className={`rounded-[20px] border p-5 sm:p-6 ${cardSurfaceClass}`}
                    >
                        <div className="flex items-center justify-between gap-3">
                            <div className="flex items-center gap-3">
                                <span
                                    className={`inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ${toneClasses.blue}`}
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
                                        <path d="M16 2v4M8 2v4M3 10h18" />
                                    </svg>
                                </span>
                                <h2
                                    className={`font-display text-base font-extrabold tracking-tight sm:text-lg ${
                                        isDark ? 'text-white' : 'text-[#0B1739]'
                                    }`}
                                >
                                    Kuota Mingguan
                                </h2>
                            </div>
                            <span
                                className={`rounded-full px-3 py-1 text-xs font-bold ${
                                    isDark
                                        ? 'bg-slate-800 text-slate-200 ring-1 ring-slate-700'
                                        : 'bg-slate-100 text-[#334155]'
                                }`}
                            >
                                {quota.weekly_active_count} /{' '}
                                {quota.weekly_quota_limit}
                            </span>
                        </div>

                        <div
                            className={`mt-5 h-2.5 w-full overflow-hidden rounded-full ${
                                isDark ? 'bg-slate-800' : 'bg-slate-100'
                            }`}
                        >
                            <div
                                className={`h-full w-full origin-left rounded-full transition-transform duration-300 ease-out ${
                                    quota.weekly_active_count >=
                                    quota.weekly_quota_limit
                                        ? 'bg-gradient-to-r from-amber-500 to-orange-400'
                                        : 'bg-gradient-to-r from-[#2563EB] to-[#60A5FA]'
                                }`}
                                style={{
                                    transform: `scaleX(${quotaPercent / 100})`,
                                }}
                            />
                        </div>

                        <p
                            className={`mt-3.5 text-sm ${
                                isDark ? 'text-slate-400' : 'text-[#475569]'
                            }`}
                        >
                            Sisa kuota booking ruangan minggu ini:{' '}
                            <span
                                className={`font-bold ${
                                    isDark ? 'text-white' : 'text-[#0B1739]'
                                }`}
                            >
                                {Math.max(
                                    0,
                                    quota.weekly_quota_limit -
                                        quota.weekly_active_count,
                                )}
                            </span>
                        </p>

                        <dl className="mt-4 grid grid-cols-3 gap-3 text-center">
                            <div
                                className={`rounded-2xl border px-2 py-3.5 ${
                                    isDark
                                        ? 'border-amber-500/20 bg-amber-500/10'
                                        : 'border-amber-200/60 bg-[#FFFBEB]'
                                }`}
                            >
                                <dt
                                    className={`text-xs font-semibold ${
                                        isDark
                                            ? 'text-amber-300'
                                            : 'text-amber-700'
                                    }`}
                                >
                                    Menunggu
                                </dt>
                                <dd
                                    className={`mt-1 font-display text-xl font-extrabold ${
                                        isDark
                                            ? 'text-amber-200'
                                            : 'text-amber-900'
                                    }`}
                                >
                                    {quota.pending_count}
                                </dd>
                            </div>
                            <div
                                className={`rounded-2xl border px-2 py-3.5 ${
                                    isDark
                                        ? 'border-blue-500/20 bg-blue-500/10'
                                        : 'border-blue-200/60 bg-[#EFF6FF]'
                                }`}
                            >
                                <dt
                                    className={`text-xs font-semibold ${
                                        isDark
                                            ? 'text-blue-300'
                                            : 'text-[#1D4ED8]'
                                    }`}
                                >
                                    Disetujui
                                </dt>
                                <dd
                                    className={`mt-1 font-display text-xl font-extrabold ${
                                        isDark
                                            ? 'text-blue-200'
                                            : 'text-[#1E3A8A]'
                                    }`}
                                >
                                    {quota.approved_count}
                                </dd>
                            </div>
                            <div
                                className={`rounded-2xl border px-2 py-3.5 ${
                                    isDark
                                        ? 'border-emerald-500/20 bg-emerald-500/10'
                                        : 'border-emerald-200/60 bg-[#ECFDF5]'
                                }`}
                            >
                                <dt
                                    className={`text-xs font-semibold ${
                                        isDark
                                            ? 'text-emerald-300'
                                            : 'text-[#0F766E]'
                                    }`}
                                >
                                    Check-in
                                </dt>
                                <dd
                                    className={`mt-1 font-display text-xl font-extrabold ${
                                        isDark
                                            ? 'text-emerald-200'
                                            : 'text-teal-900'
                                    }`}
                                >
                                    {quota.checked_in_count}
                                </dd>
                            </div>
                        </dl>
                    </article>

                    {/* Jadwal Terdekat */}
                    <article
                        className={`flex flex-col justify-between rounded-[20px] border p-5 sm:p-6 ${cardSurfaceClass}`}
                    >
                        <div className="flex items-center justify-between gap-3">
                            <div className="flex items-center gap-3">
                                <span
                                    className={`inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ${toneClasses.teal}`}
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
                                <h2
                                    className={`font-display text-base font-extrabold tracking-tight sm:text-lg ${
                                        isDark ? 'text-white' : 'text-[#0B1739]'
                                    }`}
                                >
                                    Jadwal Terdekat
                                </h2>
                            </div>
                            {todayLabel && (
                                <span
                                    className={`rounded-full px-3 py-1 text-xs font-semibold ${
                                        isDark
                                            ? 'bg-slate-800 text-slate-300'
                                            : 'bg-slate-100 text-[#64748B]'
                                    }`}
                                >
                                    {todayLabel}
                                </span>
                            )}
                        </div>

                        {nearest ? (
                            <div className="mt-4 flex flex-1 flex-col justify-between">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span
                                            className={`font-mono text-xs font-bold ${
                                                isDark
                                                    ? 'text-slate-300'
                                                    : 'text-[#0F172A]'
                                            }`}
                                        >
                                            {nearest.code}
                                        </span>
                                        {nearest.is_today && (
                                            <span
                                                className={`rounded-full px-2.5 py-0.5 text-xs font-bold ${
                                                    isDark
                                                        ? 'bg-amber-500/20 text-amber-300'
                                                        : 'bg-amber-100 text-amber-800'
                                                }`}
                                            >
                                                Hari Ini
                                            </span>
                                        )}
                                        <span
                                            className={`rounded-full border px-2.5 py-0.5 text-xs font-bold ${nearestStatusBadge}`}
                                        >
                                            {nearest.status_label ??
                                                nearest.status}
                                        </span>
                                    </div>
                                    <p
                                        className={`mt-2.5 font-display text-lg font-extrabold tracking-tight ${
                                            isDark
                                                ? 'text-white'
                                                : 'text-[#0B1739]'
                                        }`}
                                    >
                                        {nearest.resource_name}
                                    </p>
                                    <p
                                        className={`mt-1 text-sm font-medium ${
                                            isDark
                                                ? 'text-slate-400'
                                                : 'text-[#475569]'
                                        }`}
                                    >
                                        {nearest.service_date_label} ·{' '}
                                        {nearest.time_range_label}
                                    </p>
                                </div>

                                <div className="mt-5 flex flex-wrap gap-2">
                                    {nearest.can_check_in && (
                                        <button
                                            type="button"
                                            onClick={() =>
                                                router.post(
                                                    route(
                                                        'bookings.check-in',
                                                        nearest.id,
                                                    ),
                                                )
                                            }
                                            className="rounded-full bg-[#0F766E] px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-[#115E59] sm:text-sm"
                                        >
                                            Check-in
                                        </button>
                                    )}
                                    {nearest.can_complete && (
                                        <button
                                            type="button"
                                            onClick={() =>
                                                router.post(
                                                    route(
                                                        'bookings.complete',
                                                        nearest.id,
                                                    ),
                                                )
                                            }
                                            className="rounded-full bg-[#2563EB] px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-[#1D4ED8] sm:text-sm"
                                        >
                                            Selesai Sekarang
                                        </button>
                                    )}
                                    {nearest.has_qr_pass && (
                                        <Link
                                            href={route(
                                                'bookings.show',
                                                nearest.id,
                                            )}
                                            className={`rounded-full border px-4 py-2 text-xs font-bold transition sm:text-sm ${
                                                isDark
                                                    ? 'border-slate-700 bg-slate-800 text-slate-200 hover:bg-slate-700'
                                                    : 'border-slate-200 bg-white text-[#0F172A] hover:bg-slate-50'
                                            }`}
                                        >
                                            Lihat QR Pass
                                        </Link>
                                    )}
                                    <Link
                                        href={route(
                                            'bookings.show',
                                            nearest.id,
                                        )}
                                        className={`rounded-full border px-4 py-2 text-xs font-bold transition sm:text-sm ${
                                            isDark
                                                ? 'border-slate-700 bg-slate-800 text-blue-300 hover:border-blue-500/50 hover:bg-slate-700'
                                                : 'border-slate-200 bg-white text-[#2563EB] hover:border-[#93C5FD] hover:bg-[#EFF6FF]/60'
                                        }`}
                                    >
                                        Lihat Detail
                                    </Link>
                                </div>
                            </div>
                        ) : (
                            <div
                                className={`mt-4 flex flex-1 flex-col items-center justify-center rounded-2xl border border-dashed px-5 py-7 text-center ${
                                    isDark
                                        ? 'border-slate-700/80 bg-slate-950/50'
                                        : 'border-slate-200 bg-[#FAFBFD]'
                                }`}
                            >
                                <p
                                    className={`font-display text-sm font-extrabold ${
                                        isDark ? 'text-white' : 'text-[#0B1739]'
                                    }`}
                                >
                                    Belum ada jadwal aktif
                                </p>
                                <p
                                    className={`mt-1 max-w-sm text-xs leading-relaxed sm:text-sm ${
                                        isDark
                                            ? 'text-slate-400'
                                            : 'text-[#64748B]'
                                    }`}
                                >
                                    Mulai booking ruangan atau meja kantin untuk
                                    melihat jadwal Anda di sini.
                                </p>
                                <Link
                                    href={route('bookings.create', {
                                        resource_type: 'interval',
                                    })}
                                    className="mt-4 inline-flex rounded-full bg-[#2563EB] px-5 py-2.5 text-xs font-bold text-white shadow-[0_6px_18px_rgba(37,99,235,0.28)] transition hover:bg-[#1D4ED8]"
                                >
                                    Buat Booking
                                </Link>
                            </div>
                        )}
                    </article>
                </section>

                {/* Operational Summary (Staff / Manager / Admin) */}
                {(canteenSummary !== null ||
                    managerSummary !== null ||
                    adminSummary !== null) && (
                    <section className="mt-8">
                        <div className="mb-4">
                            <p
                                className={`text-xs font-bold uppercase tracking-wider ${
                                    isDark ? 'text-blue-400' : 'text-[#2563EB]'
                                }`}
                            >
                                Panel Peran
                            </p>
                            <h2
                                className={`mt-0.5 font-display text-xl font-extrabold tracking-tight ${
                                    isDark ? 'text-white' : 'text-[#0B1739]'
                                }`}
                            >
                                Ringkasan Operasional
                            </h2>
                        </div>

                        <div className="grid gap-5 lg:grid-cols-3">
                            {canteenSummary !== null && (
                                <article
                                    className={`flex flex-col justify-between rounded-[20px] border p-5 sm:p-6 ${cardSurfaceClass}`}
                                >
                                    <div>
                                        <h3
                                            className={`font-display text-sm font-extrabold ${
                                                isDark
                                                    ? 'text-teal-400'
                                                    : 'text-[#0F766E]'
                                            }`}
                                        >
                                            Petugas Kantin
                                        </h3>
                                        <dl className="mt-3.5 grid grid-cols-2 gap-2.5 text-center">
                                            <div
                                                className={`rounded-2xl border px-2 py-3 ${
                                                    isDark
                                                        ? 'border-amber-500/20 bg-amber-500/10'
                                                        : 'border-amber-200/60 bg-[#FFFBEB]'
                                                }`}
                                            >
                                                <dt
                                                    className={`text-xs font-semibold ${
                                                        isDark
                                                            ? 'text-amber-300'
                                                            : 'text-amber-700'
                                                    }`}
                                                >
                                                    Menunggu Check-in
                                                </dt>
                                                <dd
                                                    className={`mt-1 font-display text-lg font-extrabold ${
                                                        isDark
                                                            ? 'text-amber-200'
                                                            : 'text-amber-900'
                                                    }`}
                                                >
                                                    {
                                                        canteenSummary.approved_today
                                                    }
                                                </dd>
                                            </div>
                                            <div
                                                className={`rounded-2xl border px-2 py-3 ${
                                                    isDark
                                                        ? 'border-emerald-500/20 bg-emerald-500/10'
                                                        : 'border-emerald-200/60 bg-[#ECFDF5]'
                                                }`}
                                            >
                                                <dt
                                                    className={`text-xs font-semibold ${
                                                        isDark
                                                            ? 'text-emerald-300'
                                                            : 'text-[#0F766E]'
                                                    }`}
                                                >
                                                    Sedang Berlangsung
                                                </dt>
                                                <dd
                                                    className={`mt-1 font-display text-lg font-extrabold ${
                                                        isDark
                                                            ? 'text-emerald-200'
                                                            : 'text-teal-900'
                                                    }`}
                                                >
                                                    {
                                                        canteenSummary.checked_in_today
                                                    }
                                                </dd>
                                            </div>
                                        </dl>
                                        <p
                                            className={`mt-3 text-xs ${
                                                isDark
                                                    ? 'text-slate-400'
                                                    : 'text-[#64748B]'
                                            }`}
                                        >
                                            {
                                                canteenSummary.assigned_canteens_count
                                            }{' '}
                                            kantin dalam tanggung jawab Anda.
                                        </p>
                                    </div>
                                    <Link
                                        href={route('canteen.scanner.index')}
                                        className="mt-4 inline-flex items-center justify-center rounded-full bg-[#0F766E] px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-[#115E59]"
                                    >
                                        Buka Scanner Kantin →
                                    </Link>
                                </article>
                            )}

                            {managerSummary !== null && (
                                <article
                                    className={`flex flex-col justify-between rounded-[20px] border p-5 sm:p-6 ${cardSurfaceClass}`}
                                >
                                    <div>
                                        <div className="flex items-center justify-between gap-2">
                                            <h3
                                                className={`font-display text-sm font-extrabold ${
                                                    isDark
                                                        ? 'text-indigo-400'
                                                        : 'text-indigo-700'
                                                }`}
                                            >
                                                Pengelola Fasilitas
                                            </h3>
                                            <span
                                                className={`rounded-full px-2.5 py-0.5 text-xs font-bold ${
                                                    managerSummary.pending_count >
                                                    0
                                                        ? isDark
                                                            ? 'bg-amber-500/20 text-amber-300'
                                                            : 'bg-amber-100 text-amber-800'
                                                        : isDark
                                                          ? 'bg-slate-800 text-slate-300'
                                                          : 'bg-slate-100 text-slate-600'
                                                }`}
                                            >
                                                {managerSummary.pending_count}{' '}
                                                menunggu
                                            </span>
                                        </div>
                                        <dl className="mt-3.5 grid grid-cols-2 gap-2.5 text-center">
                                            <div
                                                className={`rounded-2xl border px-2 py-3 ${
                                                    isDark
                                                        ? 'border-indigo-500/20 bg-indigo-500/10'
                                                        : 'border-indigo-200/60 bg-indigo-50'
                                                }`}
                                            >
                                                <dt
                                                    className={`text-xs font-semibold ${
                                                        isDark
                                                            ? 'text-indigo-300'
                                                            : 'text-indigo-700'
                                                    }`}
                                                >
                                                    Disetujui Hari Ini
                                                </dt>
                                                <dd
                                                    className={`mt-1 font-display text-lg font-extrabold ${
                                                        isDark
                                                            ? 'text-indigo-200'
                                                            : 'text-indigo-900'
                                                    }`}
                                                >
                                                    {
                                                        managerSummary.approved_today
                                                    }
                                                </dd>
                                            </div>
                                            <div
                                                className={`rounded-2xl border px-2 py-3 ${
                                                    isDark
                                                        ? 'border-slate-700/80 bg-slate-800/70'
                                                        : 'border-slate-200/70 bg-slate-50'
                                                }`}
                                            >
                                                <dt
                                                    className={`text-xs font-semibold ${
                                                        isDark
                                                            ? 'text-slate-300'
                                                            : 'text-[#475569]'
                                                    }`}
                                                >
                                                    Fasilitas
                                                </dt>
                                                <dd
                                                    className={`mt-1 font-display text-lg font-extrabold ${
                                                        isDark
                                                            ? 'text-white'
                                                            : 'text-[#0B1739]'
                                                    }`}
                                                >
                                                    {
                                                        managerSummary.assigned_facilities_count
                                                    }
                                                </dd>
                                            </div>
                                        </dl>
                                    </div>
                                    <div className="mt-4 flex flex-wrap gap-2">
                                        <Link
                                            href={route(
                                                'manager.reservations.index',
                                            )}
                                            className="rounded-full bg-[#0F766E] px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-[#115E59]"
                                        >
                                            Antrean Approval
                                        </Link>
                                        <Link
                                            href={route('manager.index')}
                                            className={`rounded-full border px-4 py-2 text-xs font-bold transition ${
                                                isDark
                                                    ? 'border-slate-700 bg-slate-800 text-slate-200 hover:bg-slate-700'
                                                    : 'border-slate-200 bg-white text-[#0F172A] hover:bg-slate-50'
                                            }`}
                                        >
                                            Panel Manager
                                        </Link>
                                    </div>
                                </article>
                            )}

                            {adminSummary !== null && (
                                <article
                                    className={`flex flex-col justify-between rounded-[20px] border p-5 sm:p-6 ${cardSurfaceClass}`}
                                >
                                    <div>
                                        <h3
                                            className={`font-display text-sm font-extrabold ${
                                                isDark
                                                    ? 'text-blue-400'
                                                    : 'text-[#2563EB]'
                                            }`}
                                        >
                                            Admin
                                        </h3>
                                        <dl className="mt-3.5 grid grid-cols-2 gap-2.5 text-center">
                                            <div
                                                className={`rounded-2xl border px-2 py-3 ${
                                                    isDark
                                                        ? 'border-blue-500/20 bg-blue-500/10'
                                                        : 'border-blue-200/60 bg-[#EFF6FF]'
                                                }`}
                                            >
                                                <dt
                                                    className={`text-xs font-semibold ${
                                                        isDark
                                                            ? 'text-blue-300'
                                                            : 'text-[#1D4ED8]'
                                                    }`}
                                                >
                                                    Reservasi Aktif Hari Ini
                                                </dt>
                                                <dd
                                                    className={`mt-1 font-display text-lg font-extrabold ${
                                                        isDark
                                                            ? 'text-blue-200'
                                                            : 'text-[#1E3A8A]'
                                                    }`}
                                                >
                                                    {adminSummary.active_today}
                                                </dd>
                                            </div>
                                            <div
                                                className={`rounded-2xl border px-2 py-3 ${
                                                    isDark
                                                        ? 'border-slate-700/80 bg-slate-800/70'
                                                        : 'border-slate-200/70 bg-slate-50'
                                                }`}
                                            >
                                                <dt
                                                    className={`text-xs font-semibold ${
                                                        isDark
                                                            ? 'text-slate-300'
                                                            : 'text-[#475569]'
                                                    }`}
                                                >
                                                    Audit Log Hari Ini
                                                </dt>
                                                <dd
                                                    className={`mt-1 font-display text-lg font-extrabold ${
                                                        isDark
                                                            ? 'text-white'
                                                            : 'text-[#0B1739]'
                                                    }`}
                                                >
                                                    {
                                                        adminSummary.audit_logs_today
                                                    }
                                                </dd>
                                            </div>
                                        </dl>
                                    </div>
                                    <div className="mt-4 flex flex-wrap gap-2">
                                        <Link
                                            href={route('admin.index')}
                                            className="rounded-full bg-[#2563EB] px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-[#1D4ED8]"
                                        >
                                            Overview
                                        </Link>
                                        <Link
                                            href={route(
                                                'admin.audit-logs.index',
                                            )}
                                            className={`rounded-full border px-4 py-2 text-xs font-bold transition ${
                                                isDark
                                                    ? 'border-slate-700 bg-slate-800 text-slate-200 hover:bg-slate-700'
                                                    : 'border-slate-200 bg-white text-[#0F172A] hover:bg-slate-50'
                                            }`}
                                        >
                                            Audit Log
                                        </Link>
                                        <Link
                                            href={route('admin.users.index')}
                                            className={`rounded-full border px-4 py-2 text-xs font-bold transition ${
                                                isDark
                                                    ? 'border-slate-700 bg-slate-800 text-slate-200 hover:bg-slate-700'
                                                    : 'border-slate-200 bg-white text-[#0F172A] hover:bg-slate-50'
                                            }`}
                                        >
                                            Pengguna
                                        </Link>
                                    </div>
                                </article>
                            )}
                        </div>
                    </section>
                )}

                {/* Feature Navigation Cards */}
                <section className="mt-6 grid gap-5 md:grid-cols-3">
                    {cards.map((card) => (
                        <article
                            key={card.title}
                            className={`group flex flex-col justify-between rounded-[20px] border p-5 transition-all duration-300 hover:-translate-y-0.5 sm:p-6 ${
                                isDark
                                    ? 'border-slate-800 bg-slate-900 shadow-[0_10px_28px_rgba(0,0,0,0.35)] hover:border-blue-500/45'
                                    : 'border-slate-100/90 bg-white shadow-[0_8px_28px_rgba(15,23,42,0.06)] hover:shadow-[0_14px_34px_rgba(37,99,235,0.10)]'
                            }`}
                        >
                            <div>
                                <div
                                    className={`inline-flex h-11 w-11 items-center justify-center rounded-xl ${toneClasses[card.tone]}`}
                                >
                                    {card.icon}
                                </div>
                                <h2
                                    className={`mt-4 font-display text-lg font-extrabold tracking-tight transition-colors group-hover:text-[#2563EB] ${
                                        isDark ? 'text-white' : 'text-[#0B1739]'
                                    }`}
                                >
                                    {card.title}
                                </h2>
                                <p
                                    className={`mt-1.5 text-sm leading-relaxed ${
                                        isDark
                                            ? 'text-slate-400'
                                            : 'text-[#475569]'
                                    }`}
                                >
                                    {card.description}
                                </p>
                            </div>
                            <Link
                                href={card.href}
                                prefetch
                                className={`mt-5 inline-flex items-center text-sm font-bold transition ${
                                    card.tone === 'teal'
                                        ? isDark
                                            ? 'text-teal-400 hover:text-teal-300'
                                            : 'text-[#0F766E] hover:text-[#115E59]'
                                        : isDark
                                          ? 'text-blue-400 hover:text-blue-300'
                                          : 'text-[#2563EB] hover:text-[#1D4ED8]'
                                }`}
                            >
                                {card.cta}
                            </Link>
                        </article>
                    ))}
                </section>

                {/* Quick Access Card */}
                <section
                    className={`mt-6 rounded-[20px] border p-5 sm:p-6 ${cardSurfaceClass}`}
                >
                    <h2
                        className={`font-display text-base font-extrabold tracking-tight ${
                            isDark ? 'text-white' : 'text-[#0B1739]'
                        }`}
                    >
                        Akses Cepat
                    </h2>
                    <div className="mt-3.5 flex flex-wrap gap-2.5 text-xs sm:text-sm">
                        {isAdmin && (
                            <Link
                                href={route('admin.index')}
                                className="rounded-full bg-[#2563EB] px-5 py-2 font-bold text-white shadow-sm transition hover:bg-[#1D4ED8]"
                            >
                                Panel Admin
                            </Link>
                        )}
                        {(isManager || isAdmin) && (
                            <Link
                                href={route('manager.index')}
                                className="rounded-full bg-[#0F766E] px-5 py-2 font-bold text-white shadow-sm transition hover:bg-[#115E59]"
                            >
                                Panel Manager
                            </Link>
                        )}
                        <Link
                            href={route('profile.edit')}
                            className={`rounded-full border px-5 py-2 font-bold transition ${
                                isDark
                                    ? 'border-slate-700 bg-slate-800 text-slate-200 hover:border-blue-500/50 hover:text-white'
                                    : 'border-slate-200 bg-white text-[#0F172A] shadow-sm hover:border-[#93C5FD] hover:text-[#2563EB]'
                            }`}
                        >
                            Pengaturan Profil
                        </Link>
                    </div>
                </section>
            </div>
        </EditorialShell>
    );
}
