import BadgeStatus from '@/Components/BadgeStatus';
import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head, Link } from '@inertiajs/react';

export default function ManagerDashboard({
    metrics = {},
    todayLabel = '',
    recentPending = [],
    assignedFacilities = [],
}) {
    const statCards = [
        {
            label: 'Menunggu persetujuan',
            value: metrics.pending ?? 0,
            accent: 'text-[#B45309] bg-amber-50 border-amber-200',
        },
        {
            label: 'Disetujui hari ini',
            value: metrics.approved_today ?? 0,
            accent: 'text-[#0F766E] bg-teal-50 border-teal-200',
        },
        {
            label: 'Check-in hari ini',
            value: metrics.checked_in_today ?? 0,
            accent: 'text-[#1D4ED8] bg-blue-50 border-blue-200',
        },
        {
            label: 'No-show hari ini',
            value: metrics.no_show_today ?? 0,
            accent: 'text-[#B91C1C] bg-red-50 border-red-200',
        },
    ];

    return (
        <>
            <Head title="Dashboard Manager" />

            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p className="text-xs font-semibold uppercase tracking-wide text-[#0F766E]">
                        Operasional Harian · {todayLabel}
                    </p>
                    <h1 className="mt-1 text-2xl font-bold text-[#0F172A]">
                        Dashboard Manager
                    </h1>
                    <p className="mt-1 text-sm text-[#475569]">
                        Pantau antrean persetujuan, jadwal fasilitas, dan
                        periode blackout.
                    </p>
                </div>

                <div className="flex flex-wrap gap-2">
                    <Link
                        href={route('manager.reservations.index')}
                        prefetch
                        className="rounded-lg bg-[#1D4ED8] px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#1E40AF]"
                    >
                        Antrean Approval
                    </Link>
                    <Link
                        href={route('manager.calendar.index')}
                        prefetch
                        className="rounded-lg bg-[#0F766E] px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-teal-800"
                    >
                        Kalender Mingguan
                    </Link>
                    <Link
                        href={route('manager.blackouts.index')}
                        prefetch
                        className="rounded-lg border border-[#E2E8F0] bg-white px-4 py-2 text-sm font-semibold text-[#0F172A] transition-colors hover:bg-slate-50"
                    >
                        Kelola Blackout
                    </Link>
                </div>
            </div>

            <section className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                {statCards.map((card) => (
                    <article
                        key={card.label}
                        className={`rounded-2xl border p-5 shadow-sm ${card.accent}`}
                    >
                        <p className="text-xs font-semibold uppercase tracking-wide opacity-80">
                            {card.label}
                        </p>
                        <p className="mt-2 text-3xl font-bold">{card.value}</p>
                    </article>
                ))}
            </section>

            <div className="mt-6 grid gap-6 lg:grid-cols-[1.5fr_1fr]">
                <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                    <div className="flex items-center justify-between gap-2">
                        <h2 className="text-base font-bold text-[#0F172A]">
                            Antrean pending terbaru
                        </h2>
                        <Link
                            href={route('manager.reservations.index')}
                            className="text-xs font-semibold text-[#1D4ED8] hover:text-[#1E40AF]"
                        >
                            Lihat semua →
                        </Link>
                    </div>

                    {recentPending.length === 0 ? (
                        <div className="mt-4 rounded-xl border border-dashed border-[#E2E8F0] bg-slate-50 p-6 text-center">
                            <p className="text-sm font-semibold text-[#0F172A]">
                                Tidak ada reservasi pending
                            </p>
                            <p className="mt-1 text-xs text-[#475569]">
                                Semua permintaan pada fasilitas yang Anda kelola
                                telah diproses.
                            </p>
                        </div>
                    ) : (
                        <ul className="mt-4 divide-y divide-[#E2E8F0]">
                            {recentPending.map((item) => (
                                <li
                                    key={item.id}
                                    className="flex flex-wrap items-center justify-between gap-3 py-3"
                                >
                                    <div>
                                        <p className="font-mono text-xs font-semibold text-[#475569]">
                                            {item.code}
                                        </p>
                                        <p className="text-sm font-bold text-[#0F172A]">
                                            {item.facility_name}
                                        </p>
                                        <p className="text-xs text-[#475569]">
                                            {item.user_name} ·{' '}
                                            {item.service_date_label} ·{' '}
                                            {item.time_range_label} (
                                            {item.participant_count} orang)
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <BadgeStatus
                                            status={item.status}
                                            label={item.status_label}
                                        />
                                        <Link
                                            href={route(
                                                'manager.reservations.index',
                                            )}
                                            className="rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs font-semibold text-[#1D4ED8] hover:bg-blue-50"
                                        >
                                            Tinjau
                                        </Link>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                    <h2 className="text-base font-bold text-[#0F172A]">
                        Fasilitas dalam cakupan ({assignedFacilities.length})
                    </h2>

                    {assignedFacilities.length === 0 ? (
                        <p className="mt-3 text-sm text-[#475569]">
                            Belum ada fasilitas yang ditugaskan ke akun Anda.
                            Hubungi Admin untuk assignment fasilitas.
                        </p>
                    ) : (
                        <ul className="mt-3 space-y-2.5">
                            {assignedFacilities.map((facility) => (
                                <li
                                    key={facility.id}
                                    className="flex items-center justify-between gap-2 rounded-xl border border-[#E2E8F0] px-3.5 py-2.5"
                                >
                                    <div>
                                        <p className="text-sm font-semibold text-[#0F172A]">
                                            {facility.name}
                                        </p>
                                        <p className="text-xs text-[#475569]">
                                            {facility.code}
                                            {facility.building
                                                ? ` · ${facility.building}`
                                                : ''}
                                        </p>
                                    </div>
                                    <Link
                                        href={route(
                                            'manager.calendar',
                                            facility.id,
                                        )}
                                        className="text-xs font-semibold text-[#0F766E] hover:text-teal-900"
                                    >
                                        Kalender →
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </>
    );
}

ManagerDashboard.layout = renderAppLayout;
