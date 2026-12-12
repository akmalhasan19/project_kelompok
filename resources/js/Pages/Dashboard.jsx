import NoShowCooldownBanner from '@/Components/Booking/NoShowCooldownBanner';
import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head, Link, router, usePage } from '@inertiajs/react';

const statusTone = {
    pending: 'bg-amber-50 text-amber-700 border-amber-200',
    approved: 'bg-blue-50 text-[#1D4ED8] border-blue-200',
    checked_in: 'bg-emerald-50 text-[#0F766E] border-emerald-200',
};

export default function Dashboard({
    bookingSummary = null,
    canteenSummary = null,
    managerSummary = null,
    adminSummary = null,
    todayLabel = null,
    noShowStatus = null,
}) {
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
            (quota.weekly_active_count / Math.max(1, quota.weekly_quota_limit)) * 100,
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
                >
                    <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2" />
                    <path d="M7 2v20" />
                    <path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7" />
                </svg>
            ),
        },
    ];

    const toneClasses = {
        blue: 'bg-blue-50 text-[#1D4ED8]',
        indigo: 'bg-indigo-50 text-indigo-700',
        teal: 'bg-emerald-50 text-[#0F766E]',
    };

    return (
        <>
            <Head title="Dashboard" />

            <section className="rounded-2xl border border-[#E2E8F0] bg-white p-6 shadow-sm">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p className="text-sm font-medium text-[#64748B]">
                            Selamat datang kembali,
                        </p>
                        <h1 className="mt-1 text-2xl font-bold tracking-tight text-[#0F172A]">
                            {user.name}
                        </h1>
                        <div className="mt-3 flex flex-wrap items-center gap-2">
                            {roles.map((role) => (
                                <span
                                    key={role}
                                    className="inline-flex items-center rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-[#1D4ED8]"
                                >
                                    {role}
                                </span>
                            ))}
                            <span className="text-xs text-[#64748B]">
                                {user.email}
                            </span>
                        </div>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Link
                            href={route('bookings.create', {
                                resource_type: 'interval',
                            })}
                            prefetch
                            className="rounded-xl bg-[#1D4ED8] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#1E40AF]"
                        >
                            + Booking Ruangan
                        </Link>
                        <Link
                            href={route('bookings.create', {
                                resource_type: 'table_slot',
                            })}
                            prefetch
                            className="rounded-xl bg-[#0F766E] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-teal-800"
                        >
                            + Booking Kantin
                        </Link>
                    </div>
                </div>
            </section>

            <NoShowCooldownBanner
                noShowStatus={noShowStatus}
                className="mt-6"
            />

            <section className="mt-6 grid gap-4 lg:grid-cols-2">
                <article className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                    <div className="flex items-center justify-between gap-3">
                        <h2 className="text-base font-bold text-[#0F172A]">
                            Kuota Mingguan
                        </h2>
                        <span className="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-[#475569]">
                            {quota.weekly_active_count} / {quota.weekly_quota_limit}
                        </span>
                    </div>
                    <div className="mt-4 h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                        <div
                            className={`h-full w-full origin-left rounded-full transition-transform duration-300 ease-out ${
                                quota.weekly_active_count >= quota.weekly_quota_limit
                                    ? 'bg-amber-500'
                                    : 'bg-[#1D4ED8]'
                            }`}
                            style={{ transform: `scaleX(${quotaPercent / 100})` }}
                        />
                    </div>
                    <p className="mt-3 text-sm text-[#475569]">
                        Sisa kuota booking ruangan minggu ini:{' '}
                        <span className="font-semibold text-[#0F172A]">
                            {Math.max(
                                0,
                                quota.weekly_quota_limit - quota.weekly_active_count,
                            )}
                        </span>
                    </p>
                    <dl className="mt-4 grid grid-cols-3 gap-2 text-center">
                        <div className="rounded-xl bg-amber-50 px-2 py-3">
                            <dt className="text-xs font-medium text-amber-700">
                                Menunggu
                            </dt>
                            <dd className="mt-1 text-lg font-bold text-amber-800">
                                {quota.pending_count}
                            </dd>
                        </div>
                        <div className="rounded-xl bg-blue-50 px-2 py-3">
                            <dt className="text-xs font-medium text-[#1D4ED8]">
                                Disetujui
                            </dt>
                            <dd className="mt-1 text-lg font-bold text-[#1E40AF]">
                                {quota.approved_count}
                            </dd>
                        </div>
                        <div className="rounded-xl bg-emerald-50 px-2 py-3">
                            <dt className="text-xs font-medium text-[#0F766E]">
                                Check-in
                            </dt>
                            <dd className="mt-1 text-lg font-bold text-teal-800">
                                {quota.checked_in_count}
                            </dd>
                        </div>
                    </dl>
                </article>

                <article className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                    <div className="flex items-center justify-between gap-3">
                        <h2 className="text-base font-bold text-[#0F172A]">
                            Jadwal Terdekat
                        </h2>
                        {todayLabel && (
                            <span className="text-xs text-[#64748B]">{todayLabel}</span>
                        )}
                    </div>

                    {nearest ? (
                        <div className="mt-3">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="text-sm font-semibold text-[#0F172A]">
                                    {nearest.code}
                                </span>
                                {nearest.is_today && (
                                    <span className="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                        Hari Ini
                                    </span>
                                )}
                                <span
                                    className={`rounded-full border px-2.5 py-0.5 text-xs font-semibold ${
                                        statusTone[nearest.status] ??
                                        'border-slate-200 bg-slate-50 text-slate-600'
                                    }`}
                                >
                                    {nearest.status_label ?? nearest.status}
                                </span>
                            </div>
                            <p className="mt-2 text-base font-bold text-[#0F172A]">
                                {nearest.resource_name}
                            </p>
                            <p className="mt-1 text-sm text-[#475569]">
                                {nearest.service_date_label} · {nearest.time_range_label}
                            </p>

                            <div className="mt-4 flex flex-wrap gap-2">
                                {nearest.can_check_in && (
                                    <button
                                        type="button"
                                        onClick={() =>
                                            router.post(
                                                route('bookings.check-in', nearest.id),
                                            )
                                        }
                                        className="rounded-xl bg-[#0F766E] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800"
                                    >
                                        Check-in
                                    </button>
                                )}
                                {nearest.can_complete && (
                                    <button
                                        type="button"
                                        onClick={() =>
                                            router.post(
                                                route('bookings.complete', nearest.id),
                                            )
                                        }
                                        className="rounded-xl bg-[#1D4ED8] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E40AF]"
                                    >
                                        Selesai Sekarang
                                    </button>
                                )}
                                {nearest.has_qr_pass && (
                                    <Link
                                        href={route('bookings.show', nearest.id)}
                                        className="rounded-xl border border-[#E2E8F0] bg-white px-4 py-2 text-sm font-semibold text-[#0F172A] transition hover:bg-slate-50"
                                    >
                                        Lihat QR Pass
                                    </Link>
                                )}
                                <Link
                                    href={route('bookings.show', nearest.id)}
                                    className="rounded-xl border border-[#E2E8F0] bg-white px-4 py-2 text-sm font-semibold text-[#0F172A] transition hover:bg-slate-50"
                                >
                                    Lihat Detail
                                </Link>
                            </div>
                        </div>
                    ) : (
                        <div className="mt-3 rounded-xl border border-dashed border-[#CBD5E1] bg-slate-50 px-4 py-6 text-center">
                            <p className="text-sm font-semibold text-[#0F172A]">
                                Belum ada jadwal aktif
                            </p>
                            <p className="mt-1 text-sm text-[#64748B]">
                                Mulai booking ruangan atau meja kantin untuk melihat
                                jadwal Anda di sini.
                            </p>
                            <Link
                                href={route('bookings.create', {
                                    resource_type: 'interval',
                                })}
                                className="mt-3 inline-flex rounded-xl bg-[#1D4ED8] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E40AF]"
                            >
                                Buat Booking
                            </Link>
                        </div>
                    )}
                </article>
            </section>

            {(canteenSummary !== null ||
                managerSummary !== null ||
                adminSummary !== null) && (
                <section className="mt-6">
                    <h2 className="text-base font-bold text-[#0F172A]">
                        Ringkasan Operasional
                    </h2>
                    <div className="mt-3 grid gap-4 lg:grid-cols-3">
                        {canteenSummary !== null && (
                            <article className="flex flex-col justify-between rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                                <div>
                                    <h3 className="text-sm font-bold text-[#0F766E]">
                                        Petugas Kantin
                                    </h3>
                                    <dl className="mt-3 grid grid-cols-2 gap-2 text-center">
                                        <div className="rounded-xl bg-amber-50 px-2 py-3">
                                            <dt className="text-xs font-medium text-amber-700">
                                                Menunggu Check-in
                                            </dt>
                                            <dd className="mt-1 text-lg font-bold text-amber-800">
                                                {canteenSummary.approved_today}
                                            </dd>
                                        </div>
                                        <div className="rounded-xl bg-emerald-50 px-2 py-3">
                                            <dt className="text-xs font-medium text-[#0F766E]">
                                                Sedang Berlangsung
                                            </dt>
                                            <dd className="mt-1 text-lg font-bold text-teal-800">
                                                {canteenSummary.checked_in_today}
                                            </dd>
                                        </div>
                                    </dl>
                                    <p className="mt-3 text-xs text-[#64748B]">
                                        {canteenSummary.assigned_canteens_count} kantin
                                        dalam tanggung jawab Anda.
                                    </p>
                                </div>
                                <Link
                                    href={route('canteen.scanner.index')}
                                    className="mt-4 inline-flex items-center justify-center rounded-xl bg-[#0F766E] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800"
                                >
                                    Buka Scanner Kantin →
                                </Link>
                            </article>
                        )}

                        {managerSummary !== null && (
                            <article className="flex flex-col justify-between rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                                <div>
                                    <div className="flex items-center justify-between gap-2">
                                        <h3 className="text-sm font-bold text-indigo-700">
                                            Pengelola Fasilitas
                                        </h3>
                                        <span
                                            className={`rounded-full px-2.5 py-0.5 text-xs font-semibold ${
                                                managerSummary.pending_count > 0
                                                    ? 'bg-amber-100 text-amber-800'
                                                    : 'bg-slate-100 text-slate-600'
                                            }`}
                                        >
                                            {managerSummary.pending_count} menunggu
                                        </span>
                                    </div>
                                    <dl className="mt-3 grid grid-cols-2 gap-2 text-center">
                                        <div className="rounded-xl bg-indigo-50 px-2 py-3">
                                            <dt className="text-xs font-medium text-indigo-700">
                                                Disetujui Hari Ini
                                            </dt>
                                            <dd className="mt-1 text-lg font-bold text-indigo-800">
                                                {managerSummary.approved_today}
                                            </dd>
                                        </div>
                                        <div className="rounded-xl bg-slate-50 px-2 py-3">
                                            <dt className="text-xs font-medium text-[#475569]">
                                                Fasilitas
                                            </dt>
                                            <dd className="mt-1 text-lg font-bold text-[#0F172A]">
                                                {managerSummary.assigned_facilities_count}
                                            </dd>
                                        </div>
                                    </dl>
                                </div>
                                <div className="mt-4 flex flex-wrap gap-2">
                                    <Link
                                        href={route('manager.reservations.index')}
                                        className="rounded-xl bg-[#0F766E] px-3 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-teal-800"
                                    >
                                        Antrean Approval
                                    </Link>
                                    <Link
                                        href={route('manager.index')}
                                        className="rounded-xl border border-[#E2E8F0] bg-white px-3 py-2 text-xs font-semibold text-[#0F172A] transition hover:bg-slate-50"
                                    >
                                        Panel Manager
                                    </Link>
                                </div>
                            </article>
                        )}

                        {adminSummary !== null && (
                            <article className="flex flex-col justify-between rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                                <div>
                                    <h3 className="text-sm font-bold text-[#1D4ED8]">
                                        Admin
                                    </h3>
                                    <dl className="mt-3 grid grid-cols-2 gap-2 text-center">
                                        <div className="rounded-xl bg-blue-50 px-2 py-3">
                                            <dt className="text-xs font-medium text-[#1D4ED8]">
                                                Reservasi Aktif Hari Ini
                                            </dt>
                                            <dd className="mt-1 text-lg font-bold text-[#1E40AF]">
                                                {adminSummary.active_today}
                                            </dd>
                                        </div>
                                        <div className="rounded-xl bg-slate-50 px-2 py-3">
                                            <dt className="text-xs font-medium text-[#475569]">
                                                Audit Log Hari Ini
                                            </dt>
                                            <dd className="mt-1 text-lg font-bold text-[#0F172A]">
                                                {adminSummary.audit_logs_today}
                                            </dd>
                                        </div>
                                    </dl>
                                </div>
                                <div className="mt-4 flex flex-wrap gap-2">
                                    <Link
                                        href={route('admin.index')}
                                        className="rounded-xl bg-[#1D4ED8] px-3 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-[#1E40AF]"
                                    >
                                        Overview
                                    </Link>
                                    <Link
                                        href={route('admin.audit-logs.index')}
                                        className="rounded-xl border border-[#E2E8F0] bg-white px-3 py-2 text-xs font-semibold text-[#0F172A] transition hover:bg-slate-50"
                                    >
                                        Audit Log
                                    </Link>
                                    <Link
                                        href={route('admin.users.index')}
                                        className="rounded-xl border border-[#E2E8F0] bg-white px-3 py-2 text-xs font-semibold text-[#0F172A] transition hover:bg-slate-50"
                                    >
                                        Pengguna
                                    </Link>
                                </div>
                            </article>
                        )}
                    </div>
                </section>
            )}

            <section className="mt-6 grid gap-4 md:grid-cols-3">
                {cards.map((card) => (
                    <article
                        key={card.title}
                        className="flex flex-col justify-between rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm transition hover:border-slate-300"
                    >
                        <div>
                            <div
                                className={`inline-flex h-10 w-10 items-center justify-center rounded-xl ${toneClasses[card.tone]}`}
                            >
                                {card.icon}
                            </div>
                            <h2 className="mt-3 text-base font-bold text-[#0F172A]">
                                {card.title}
                            </h2>
                            <p className="mt-1.5 text-sm text-[#475569]">
                                {card.description}
                            </p>
                        </div>
                        <Link
                            href={card.href}
                            prefetch
                            className="mt-4 inline-flex items-center text-sm font-semibold text-[#1D4ED8] hover:text-[#1E40AF]"
                        >
                            {card.cta}
                        </Link>
                    </article>
                ))}
            </section>

            <section className="mt-6 rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                <h2 className="text-base font-bold text-[#0F172A]">
                    Akses cepat
                </h2>
                <div className="mt-3 flex flex-wrap gap-2.5 text-sm">
                    {isAdmin && (
                        <Link
                            href={route('admin.index')}
                            className="rounded-xl bg-[#1D4ED8] px-4 py-2 font-semibold text-white shadow-sm transition hover:bg-[#1E40AF]"
                        >
                            Panel Admin
                        </Link>
                    )}
                    {(isManager || isAdmin) && (
                        <Link
                            href={route('manager.index')}
                            className="rounded-xl bg-[#0F766E] px-4 py-2 font-semibold text-white shadow-sm transition hover:bg-teal-800"
                        >
                            Panel Manager
                        </Link>
                    )}
                    <Link
                        href={route('profile.edit')}
                        className="rounded-xl border border-[#E2E8F0] bg-white px-4 py-2 font-semibold text-[#0F172A] transition hover:bg-slate-50"
                    >
                        Pengaturan Profil
                    </Link>
                </div>
            </section>
        </>
    );
}

Dashboard.layout = renderAppLayout;
