import TrendChart from '@/Components/TrendChart';
import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head, Link, router } from '@inertiajs/react';

function getInitial(name = '') {
    const trimmed = name.trim();
    return trimmed ? trimmed[0].toUpperCase() : 'S';
}

function ActionBadge({ action = '' }) {
    const lower = action.toLowerCase();
    let iconColor = 'text-[#1D4ED8]';
    let iconPath =
        'M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z';

    if (lower.includes('approve') || lower.includes('check_in')) {
        iconColor = 'text-[#059669]';
        iconPath =
            'M22 11.08V12a10 10 0 1 1-5.93-9.14M22 4L12 14.01l-3-3';
    } else if (
        lower.includes('reject') ||
        lower.includes('cancel') ||
        lower.includes('delete')
    ) {
        iconColor = 'text-[#DC2626]';
        iconPath =
            'M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10zM15 9l-6 6M9 9l6 6';
    } else if (lower.includes('create') || lower.includes('blackout')) {
        iconColor = 'text-[#1D4ED8]';
        iconPath =
            'M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10zM12 8v8M8 12h8';
    }

    return (
        <span className="inline-flex items-center gap-2 font-medium text-[#0F172A]">
            <svg
                aria-hidden="true"
                className={`h-4 w-4 shrink-0 ${iconColor}`}
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="2"
                strokeLinecap="round"
                strokeLinejoin="round"
            >
                <path d={iconPath} />
            </svg>
            <span>{action}</span>
        </span>
    );
}

export default function AdminDashboard({
    days = 14,
    periodLabel = '',
    exportParams = {},
    metrics = {},
    dailyTrend = [],
    facilityUtilization = [],
    recentAuditLogs = [],
}) {
    function handlePeriodChange(nextDays) {
        router.get(
            route('admin.index'),
            { days: Number(nextDays) },
            { preserveState: true, preserveScroll: true },
        );
    }

    const exportUrl = route('admin.reports.export', exportParams);

    const totalReservations = Math.max(1, metrics.total ?? 0);
    const barColors = [
        'bg-[#1D4ED8]',
        'bg-[#0F766E]',
        'bg-[#10B981]',
        'bg-[#6366F1]',
        'bg-[#64748B]',
    ];

    return (
        <>
            <Head title="Ringkasan Sistem & Laporan" />

            {/* Header */}
            <div className="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight text-[#0F172A]">
                        Ringkasan Sistem &amp; Laporan
                    </h1>
                    {periodLabel && (
                        <p className="mt-0.5 text-xs font-medium text-[#64748B]">
                            Periode aktif: {periodLabel}
                        </p>
                    )}
                </div>

                <div className="flex flex-wrap items-center gap-2.5">
                    <div className="relative flex items-center">
                        <svg
                            aria-hidden="true"
                            className="pointer-events-none absolute left-3 h-4 w-4 text-[#64748B]"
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
                        <label htmlFor="admin-period" className="sr-only">
                            Pilih periode ringkasan
                        </label>
                        <select
                            id="admin-period"
                            value={days}
                            onChange={(e) => handlePeriodChange(e.target.value)}
                            className="rounded-xl border-[#E2E8F0] bg-white py-2 pl-9 pr-8 text-sm font-medium text-[#0F172A] shadow-sm focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                        >
                            <option value={7}>7 Hari Terakhir</option>
                            <option value={14}>14 Hari Terakhir</option>
                            <option value={30}>30 Hari Terakhir</option>
                        </select>
                    </div>

                    <a
                        href={exportUrl}
                        className="inline-flex items-center gap-2 rounded-xl bg-[#1D4ED8] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E40AF]"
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
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                            <polyline points="7 10 12 15 17 10" />
                            <line x1="12" y1="15" x2="12" y2="3" />
                        </svg>
                        <span>Export CSV</span>
                    </a>
                </div>
            </div>

            {/* 4 KPI Cards */}
            <section
                aria-label="Ringkasan metrik reservasi"
                className="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4"
            >
                {/* Total Reservasi */}
                <article className="flex items-center gap-4 rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                    <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-[#1D4ED8]">
                        <svg
                            aria-hidden="true"
                            className="h-6 w-6"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                        >
                            <rect x="3" y="4" width="18" height="18" rx="2" />
                            <path d="M16 2v4M8 2v4M3 10h18" />
                        </svg>
                    </div>
                    <div className="min-w-0">
                        <p className="text-xs font-medium text-[#64748B]">
                            Total Reservasi
                        </p>
                        <div className="mt-1 flex flex-wrap items-baseline gap-2">
                            <span className="text-2xl font-bold text-[#0F172A]">
                                {metrics.total ?? 0}
                            </span>
                            <span className="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-[#059669]">
                                {metrics.approval_rate ?? 0}% disetujui
                            </span>
                        </div>
                    </div>
                </article>

                {/* Tingkat Utilisasi Ruangan */}
                <article className="flex items-center gap-4 rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                    <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-[#0F766E]">
                        <svg
                            aria-hidden="true"
                            className="h-6 w-6"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                        >
                            <path d="M3 21h18" />
                            <path d="M5 21V7l8-4v18" />
                            <path d="M19 21V11l-6-4" />
                        </svg>
                    </div>
                    <div className="min-w-0">
                        <p className="text-xs font-medium text-[#64748B]">
                            Tingkat Utilisasi Ruangan
                        </p>
                        <p className="mt-1 text-2xl font-bold text-[#0F172A]">
                            {metrics.room_utilization_rate ?? 0}%
                        </p>
                    </div>
                </article>

                {/* Okupansi Meja Kantin */}
                <article className="flex items-center gap-4 rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                    <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#059669]">
                        <svg
                            aria-hidden="true"
                            className="h-6 w-6"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                        >
                            <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2" />
                            <path d="M7 2v20" />
                            <path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7" />
                        </svg>
                    </div>
                    <div className="min-w-0">
                        <p className="text-xs font-medium text-[#64748B]">
                            Okupansi Meja Kantin
                        </p>
                        <p className="mt-1 text-2xl font-bold text-[#0F172A]">
                            {metrics.canteen_occupancy_rate ?? 0}%
                        </p>
                    </div>
                </article>

                {/* Tingkat No-Show */}
                <article className="flex items-center gap-4 rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                    <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-red-50 text-[#DC2626]">
                        <svg
                            aria-hidden="true"
                            className="h-6 w-6"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                        >
                            <circle cx="12" cy="12" r="10" />
                            <line x1="12" y1="8" x2="12" y2="12" />
                            <line x1="12" y1="16" x2="12.01" y2="16" />
                        </svg>
                    </div>
                    <div className="min-w-0">
                        <p className="text-xs font-medium text-[#64748B]">
                            Tingkat No-Show
                        </p>
                        <div className="mt-1 flex flex-wrap items-baseline gap-2">
                            <span className="text-2xl font-bold text-[#0F172A]">
                                {metrics.no_show_rate ?? 0}%
                            </span>
                            <span className="inline-flex items-center rounded-full bg-red-50 px-2 py-0.5 text-[11px] font-semibold text-[#DC2626]">
                                {metrics.no_show ?? 0} kasus
                            </span>
                        </div>
                    </div>
                </article>
            </section>

            {/* Middle Grid: Dual-line Chart & Fasilitas Paling Populer */}
            <div className="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-[1.65fr_1fr]">
                <TrendChart
                    data={dailyTrend}
                    title="Tren Reservasi Harian: Ruangan vs Kantin"
                    periodLabel={periodLabel}
                    mode="dual-line"
                />

                <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                    <div className="flex items-center gap-2">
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
                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
                        </svg>
                        <h2 className="text-base font-bold text-[#0F172A]">
                            Fasilitas Paling Populer
                        </h2>
                    </div>

                    {facilityUtilization.length === 0 ? (
                        <div className="mt-5 rounded-xl border border-dashed border-[#E2E8F0] bg-slate-50 p-6 text-center text-sm text-[#64748B]">
                            Belum ada data reservasi fasilitas pada periode ini.
                        </div>
                    ) : (
                        <ol className="mt-5 space-y-4">
                            {facilityUtilization.slice(0, 4).map((item, idx) => {
                                const sharePct = Math.min(
                                    100,
                                    Math.round(
                                        ((item.total_reservations ?? 0) /
                                            totalReservations) *
                                            1000,
                                    ) / 10,
                                );

                                return (
                                    <li
                                        key={item.facility_id}
                                        className="flex items-center gap-3"
                                    >
                                        <span className="w-4 shrink-0 text-sm font-bold text-[#475569]">
                                            {idx + 1}.
                                        </span>

                                        <div className="h-11 w-14 shrink-0 overflow-hidden rounded-lg bg-slate-100">
                                            {item.cover_url ? (
                                                <img
                                                    src={item.cover_url}
                                                    alt={item.facility_name}
                                                    loading="lazy"
                                                    decoding="async"
                                                    className="h-full w-full object-cover"
                                                />
                                            ) : (
                                                <div className="flex h-full w-full items-center justify-center bg-blue-50 text-[#1D4ED8]/60">
                                                    <svg
                                                        aria-hidden="true"
                                                        className="h-5 w-5"
                                                        viewBox="0 0 24 24"
                                                        fill="none"
                                                        stroke="currentColor"
                                                        strokeWidth="1.8"
                                                    >
                                                        <path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4" />
                                                    </svg>
                                                </div>
                                            )}
                                        </div>

                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-sm font-bold text-[#0F172A]">
                                                {item.facility_name}
                                            </p>
                                            <p className="text-xs text-[#64748B]">
                                                {sharePct}% dari total (
                                                {item.total_reservations})
                                            </p>
                                            <div className="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                                <div
                                                    className={`h-full rounded-full ${barColors[idx % barColors.length]}`}
                                                    style={{
                                                        width: `${Math.max(8, sharePct)}%`,
                                                    }}
                                                />
                                            </div>
                                        </div>
                                    </li>
                                );
                            })}
                        </ol>
                    )}
                </section>
            </div>

            {/* Bottom Section: Aktivitas & Audit Log Terbaru */}
            <section className="mt-6 rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                <div className="flex items-center justify-between gap-3">
                    <div className="flex items-center gap-2">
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
                            <circle cx="12" cy="12" r="10" />
                            <polyline points="12 6 12 12 16 14" />
                        </svg>
                        <h2 className="text-base font-bold text-[#0F172A]">
                            Aktivitas &amp; Audit Log Terbaru
                        </h2>
                    </div>

                    <Link
                        href={route('admin.audit-logs.index')}
                        prefetch
                        className="text-xs font-semibold text-[#1D4ED8] transition-colors hover:text-[#1E40AF] sm:text-sm"
                    >
                        Lihat Semua →
                    </Link>
                </div>

                {recentAuditLogs.length === 0 ? (
                    <p className="mt-4 text-sm text-[#64748B]">
                        Belum ada aktivitas audit yang tercatat.
                    </p>
                ) : (
                    <div className="mt-4 overflow-x-auto">
                        <table className="min-w-full divide-y divide-[#E2E8F0] text-sm">
                            <thead>
                                <tr className="text-left text-xs font-semibold text-[#64748B]">
                                    <th className="py-3 pr-4">Waktu</th>
                                    <th className="px-4 py-3">Aktor</th>
                                    <th className="px-4 py-3">Aksi</th>
                                    <th className="px-4 py-3">
                                        Target Resource
                                    </th>
                                    <th className="py-3 pl-4 text-right">
                                        IP Address
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#F1F5F9]">
                                {recentAuditLogs.map((log) => (
                                    <tr
                                        key={log.id}
                                        className="transition hover:bg-slate-50/70"
                                    >
                                        <td className="whitespace-nowrap py-3.5 pr-4 text-xs font-medium text-[#475569] sm:text-sm">
                                            {log.created_at_label}
                                        </td>
                                        <td className="whitespace-nowrap px-4 py-3.5">
                                            <div className="flex items-center gap-2.5">
                                                <span className="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-[#475569]">
                                                    {getInitial(log.actor_name)}
                                                </span>
                                                <span className="font-medium text-[#0F172A]">
                                                    {log.actor_name}
                                                </span>
                                            </div>
                                        </td>
                                        <td className="whitespace-nowrap px-4 py-3.5">
                                            <ActionBadge action={log.action} />
                                        </td>
                                        <td className="whitespace-nowrap px-4 py-3.5 text-[#475569]">
                                            {log.auditable_type} #
                                            {log.auditable_id}
                                        </td>
                                        <td className="whitespace-nowrap py-3.5 pl-4 text-right">
                                            <span className="inline-block rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs text-[#475569]">
                                                {log.ip_address || '—'}
                                            </span>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </section>
        </>
    );
}

AdminDashboard.layout = renderAppLayout;
