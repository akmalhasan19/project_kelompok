import BadgeStatus from '@/Components/BadgeStatus';
import TrendChart from '@/Components/TrendChart';
import AppLayout from '@/Layouts/AppLayout';
import { Head, Link, router } from '@inertiajs/react';

export default function AdminDashboard({
    days = 14,
    periodLabel = '',
    metrics = {},
    dailyTrend = [],
    facilityUtilization = [],
    recentPending = [],
    recentAuditLogs = [],
}) {
    const primaryCards = [
        {
            label: 'Total reservasi',
            value: metrics.total ?? 0,
            unit: 'reservasi',
            note: `Aktif: ${metrics.active ?? 0}`,
            accent: 'border-blue-200 bg-blue-50/70 text-[#1D4ED8]',
        },
        {
            label: 'Menunggu persetujuan',
            value: metrics.pending ?? 0,
            unit: 'antrean',
            note: `Disetujui: ${metrics.approved ?? 0}`,
            accent: 'border-amber-200 bg-amber-50/70 text-[#B45309]',
        },
        {
            label: 'Approval rate',
            value: `${metrics.approval_rate ?? 0}%`,
            unit: 'dari keputusan',
            note: `Ditolak: ${metrics.rejected ?? 0}`,
            accent: 'border-teal-200 bg-teal-50/70 text-[#0F766E]',
        },
        {
            label: 'Cancellation rate',
            value: `${metrics.cancellation_rate ?? 0}%`,
            unit: 'dari total',
            note: `Dibatalkan: ${metrics.cancelled ?? 0}`,
            accent: 'border-slate-200 bg-slate-50 text-[#475569]',
        },
        {
            label: 'No-show rate',
            value: `${metrics.no_show_rate ?? 0}%`,
            unit: 'dari slot lewat',
            note: `No-show: ${metrics.no_show ?? 0}`,
            accent: 'border-red-200 bg-red-50/70 text-[#B91C1C]',
        },
        {
            label: 'Check-in & selesai',
            value: (metrics.checked_in ?? 0) + (metrics.completed ?? 0),
            unit: 'terlaksana',
            note: `Check-in: ${metrics.checked_in ?? 0} · Selesai: ${metrics.completed ?? 0}`,
            accent: 'border-green-200 bg-green-50/70 text-[#15803D]',
        },
    ];

    function handlePeriodChange(nextDays) {
        router.get(
            route('admin.index'),
            { days: nextDays },
            { preserveState: true, preserveScroll: true },
        );
    }

    return (
        <AppLayout title="Dashboard Admin">
            <Head title="Dashboard Admin" />

            <div className="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p className="text-xs font-semibold uppercase tracking-wide text-[#1D4ED8]">
                        Panel Admin · {periodLabel}
                    </p>
                    <h1 className="mt-1 text-2xl font-bold text-[#0F172A]">
                        Dashboard Admin
                    </h1>
                    <p className="mt-1 text-sm text-[#475569]">
                        Ringkasan utilisasi fasilitas, status reservasi, antrean
                        persetujuan, dan aktivitas audit terbaru.
                    </p>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <div
                        role="group"
                        aria-label="Pilih periode ringkasan"
                        className="inline-flex rounded-lg border border-[#E2E8F0] bg-white p-0.5"
                    >
                        {[7, 14, 30].map((option) => (
                            <button
                                key={option}
                                type="button"
                                onClick={() => handlePeriodChange(option)}
                                aria-pressed={days === option}
                                className={`rounded-md px-3 py-1.5 text-xs font-semibold transition ${
                                    days === option
                                        ? 'bg-[#1D4ED8] text-white'
                                        : 'text-[#475569] hover:bg-slate-100 hover:text-[#0F172A]'
                                }`}
                            >
                                {option} Hari
                            </button>
                        ))}
                    </div>

                    <Link
                        href={route('admin.reports.index')}
                        className="rounded-lg bg-[#0F766E] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800"
                    >
                        Laporan &amp; Export CSV
                    </Link>
                </div>
            </div>

            <section
                aria-label="Ringkasan metrik reservasi"
                className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
            >
                {primaryCards.map((card) => (
                    <article
                        key={card.label}
                        className={`rounded-2xl border p-5 shadow-sm ${card.accent}`}
                    >
                        <div className="flex items-center justify-between gap-2">
                            <p className="text-xs font-semibold uppercase tracking-wide opacity-85">
                                {card.label}
                            </p>
                            <span className="text-[11px] font-medium opacity-75">
                                {days} hari
                            </span>
                        </div>
                        <div className="mt-2 flex items-baseline gap-2">
                            <p className="text-3xl font-bold">{card.value}</p>
                            <span className="text-xs font-medium opacity-80">
                                {card.unit}
                            </span>
                        </div>
                        <p className="mt-2 text-xs opacity-80">{card.note}</p>
                    </article>
                ))}
            </section>

            <div className="mt-6 grid gap-6 lg:grid-cols-[1.6fr_1fr]">
                <TrendChart
                    data={dailyTrend}
                    title="Tren Reservasi Harian"
                    periodLabel={periodLabel}
                />

                <section className="min-w-0 rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                    <div className="flex items-center justify-between gap-2">
                        <h2 className="text-base font-bold text-[#0F172A]">
                            Utilisasi Fasilitas Teratas
                        </h2>
                        <Link
                            href={route('admin.reports.index')}
                            className="text-xs font-semibold text-[#1D4ED8] hover:text-[#1E40AF]"
                        >
                            Rincian →
                        </Link>
                    </div>

                    {facilityUtilization.length === 0 ? (
                        <div className="mt-4 rounded-xl border border-dashed border-[#E2E8F0] bg-slate-50 p-6 text-center">
                            <p className="text-sm font-semibold text-[#0F172A]">
                                Belum ada utilisasi ruangan
                            </p>
                            <p className="mt-1 text-xs text-[#475569]">
                                Reservasi ruangan pada periode ini akan tampil
                                di sini.
                            </p>
                        </div>
                    ) : (
                        <ul className="mt-4 space-y-3">
                            {facilityUtilization.map((item) => (
                                <li
                                    key={item.facility_id}
                                    className="rounded-xl border border-[#E2E8F0] p-3"
                                >
                                    <div className="flex items-start justify-between gap-2">
                                        <div>
                                            <p className="text-sm font-semibold text-[#0F172A]">
                                                {item.facility_name}
                                            </p>
                                            <p className="text-xs text-[#475569]">
                                                {item.facility_code} ·{' '}
                                                {item.building_name} · Kapasitas{' '}
                                                {item.capacity}
                                            </p>
                                        </div>
                                        <span className="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-bold text-[#1D4ED8]">
                                            {item.total_reservations} booking
                                        </span>
                                    </div>
                                    <p className="mt-1.5 text-xs text-[#475569]">
                                        Terkonfirmasi:{' '}
                                        <strong className="text-[#0F766E]">
                                            {item.confirmed_reservations}
                                        </strong>{' '}
                                        · Total peserta:{' '}
                                        <strong className="text-[#0F172A]">
                                            {item.total_participants}
                                        </strong>
                                    </p>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>

            <div className="mt-6 grid gap-6 lg:grid-cols-2">
                <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                    <div className="flex items-center justify-between gap-2">
                        <h2 className="text-base font-bold text-[#0F172A]">
                            Antrean Pending Terbaru
                        </h2>
                        <Link
                            href={route('manager.reservations.index')}
                            className="text-xs font-semibold text-[#1D4ED8] hover:text-[#1E40AF]"
                        >
                            Kelola antrean →
                        </Link>
                    </div>

                    {recentPending.length === 0 ? (
                        <div className="mt-4 rounded-xl border border-dashed border-[#E2E8F0] bg-slate-50 p-6 text-center">
                            <p className="text-sm font-semibold text-[#0F172A]">
                                Tidak ada antrean pending
                            </p>
                            <p className="mt-1 text-xs text-[#475569]">
                                Semua permintaan reservasi telah diproses.
                            </p>
                        </div>
                    ) : (
                        <ul className="mt-4 divide-y divide-[#E2E8F0]">
                            {recentPending.map((item) => (
                                <li
                                    key={item.id}
                                    className="flex flex-wrap items-center justify-between gap-3 py-3"
                                >
                                    <div className="min-w-0">
                                        <p className="font-mono text-xs font-semibold text-[#475569]">
                                            {item.code}
                                        </p>
                                        <p className="truncate text-sm font-bold text-[#0F172A]">
                                            {item.resource_name}
                                        </p>
                                        <p className="text-xs text-[#475569]">
                                            {item.user_name} ·{' '}
                                            {item.service_date_label} ·{' '}
                                            {item.time_range_label}
                                        </p>
                                    </div>
                                    <BadgeStatus
                                        status={item.status}
                                        label={item.status_label}
                                    />
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                    <h2 className="text-base font-bold text-[#0F172A]">
                        Aktivitas Audit Terbaru
                    </h2>

                    {recentAuditLogs.length === 0 ? (
                        <div className="mt-4 rounded-xl border border-dashed border-[#E2E8F0] bg-slate-50 p-6 text-center">
                            <p className="text-sm font-semibold text-[#0F172A]">
                                Belum ada catatan audit
                            </p>
                            <p className="mt-1 text-xs text-[#475569]">
                                Perubahan status reservasi dan aksi admin akan
                                tercatat di sini.
                            </p>
                        </div>
                    ) : (
                        <ul className="mt-4 divide-y divide-[#E2E8F0]">
                            {recentAuditLogs.map((log) => (
                                <li
                                    key={log.id}
                                    className="flex flex-wrap items-center justify-between gap-2 py-2.5 text-xs"
                                >
                                    <div className="min-w-0">
                                        <p className="font-semibold text-[#0F172A]">
                                            {log.action}
                                        </p>
                                        <p className="text-[#475569]">
                                            {log.actor_name} ·{' '}
                                            {log.auditable_type} #
                                            {log.auditable_id}
                                        </p>
                                    </div>
                                    <span className="shrink-0 text-[#475569]">
                                        {log.created_at_label}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </AppLayout>
    );
}
