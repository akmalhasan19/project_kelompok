import BadgeStatus from '@/Components/BadgeStatus';
import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useMemo, useState } from 'react';

function eventColors(item) {
    if (item.kind === 'blackout') {
        return 'border-red-300 bg-red-50 text-[#B91C1C]';
    }

    if (item.kind === 'canteen') {
        return 'border-emerald-300 bg-emerald-50 text-emerald-800';
    }

    if (item.status === 'pending') {
        return 'border-amber-300 bg-amber-50 text-[#B45309]';
    }

    return 'border-blue-300 bg-blue-50 text-[#1D4ED8]';
}

export default function ManagerCalendar({
    selectedFacility = null,
    assignedFacilities = [],
    week = {},
    days = [],
    reservations = [],
    blackouts = [],
    canteenSlots = [],
}) {
    const [selectedItem, setSelectedItem] = useState(null);

    const navigate = (nextFacilityId, nextWeek) => {
        if (nextFacilityId) {
            router.get(
                route('manager.calendar', nextFacilityId),
                { week: nextWeek },
                { preserveState: true },
            );
        } else {
            router.get(
                route('manager.calendar.index'),
                { week: nextWeek },
                { preserveState: true },
            );
        }
    };

    const eventsByDate = useMemo(() => {
        const map = new Map();
        const combined = [...blackouts, ...reservations, ...canteenSlots];

        for (const event of combined) {
            const list = map.get(event.date);
            if (list) {
                list.push(event);
            } else {
                map.set(event.date, [event]);
            }
        }

        return map;
    }, [blackouts, reservations, canteenSlots]);

    return (
        <>
            <Head title="Kalender Fasilitas Manager" />

            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <nav className="text-xs font-medium text-[#475569]">
                        <Link
                            href={route('manager.index')}
                            className="text-[#0F766E] hover:text-teal-900"
                        >
                            Dashboard Manager
                        </Link>{' '}
                        / Kalender Mingguan
                    </nav>
                    <h1 className="mt-1 text-2xl font-bold text-[#0F172A]">
                        Kalender Operasional
                    </h1>
                    <p className="mt-1 text-sm text-[#475569]">
                        Minggu {week.label} (Asia/Jakarta · WIB)
                    </p>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    {assignedFacilities.length > 0 && (
                        <select
                            aria-label="Pilih fasilitas kalender"
                            value={selectedFacility?.id ?? ''}
                            onChange={(e) =>
                                navigate(Number(e.target.value), week.start)
                            }
                            className="rounded-lg border-[#E2E8F0] text-sm"
                        >
                            {assignedFacilities.map((facility) => (
                                <option key={facility.id} value={facility.id}>
                                    {facility.name}
                                </option>
                            ))}
                        </select>
                    )}

                    <button
                        type="button"
                        onClick={() =>
                            navigate(selectedFacility?.id, week.prev)
                        }
                        className="rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-xs font-semibold text-[#0F172A] hover:bg-slate-50"
                    >
                        ← Minggu lalu
                    </button>
                    <button
                        type="button"
                        onClick={() =>
                            navigate(selectedFacility?.id, week.next)
                        }
                        className="rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-xs font-semibold text-[#0F172A] hover:bg-slate-50"
                    >
                        Minggu depan →
                    </button>
                </div>
            </div>

            <div className="mt-4 flex flex-wrap items-center gap-4 text-xs font-medium text-[#475569]">
                <span className="inline-flex items-center gap-1.5">
                    <span className="h-3 w-3 rounded border border-amber-400 bg-amber-100" />
                    Pending
                </span>
                <span className="inline-flex items-center gap-1.5">
                    <span className="h-3 w-3 rounded border border-blue-400 bg-blue-100" />
                    Approved / Check-in
                </span>
                <span className="inline-flex items-center gap-1.5">
                    <span className="h-3 w-3 rounded border border-red-400 bg-red-100" />
                    Blackout
                </span>
                <span className="inline-flex items-center gap-1.5">
                    <span className="h-3 w-3 rounded border border-emerald-400 bg-emerald-100" />
                    Slot Kantin
                </span>
            </div>

            <div className="mt-5 grid gap-6 lg:grid-cols-[1.8fr_1fr]">
                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-7">
                    {days.map((day) => {
                        const dayItems = eventsByDate.get(day.date) ?? [];

                        return (
                            <section
                                key={day.date}
                                className="flex flex-col rounded-2xl border border-[#E2E8F0] bg-white p-3 shadow-sm"
                            >
                                <header className="border-b border-[#E2E8F0] pb-2">
                                    <p className="text-[11px] font-semibold uppercase text-[#475569]">
                                        {day.day_name}
                                    </p>
                                    <p className="text-base font-bold text-[#0F172A]">
                                        {day.day_number}{' '}
                                        <span className="text-xs font-normal text-[#475569]">
                                            {day.month_label}
                                        </span>
                                    </p>
                                </header>

                                <div className="mt-2.5 flex-1 space-y-2">
                                    {dayItems.length === 0 ? (
                                        <p className="text-[11px] text-slate-400">
                                            Kosong
                                        </p>
                                    ) : (
                                        dayItems.map((item) => (
                                            <button
                                                key={`${item.kind}-${item.id}`}
                                                type="button"
                                                onClick={() =>
                                                    setSelectedItem(item)
                                                }
                                                className={`w-full rounded-lg border px-2 py-1.5 text-left text-[11px] transition hover:opacity-90 ${eventColors(item)}`}
                                            >
                                                <p className="font-bold">
                                                    {item.time_range}
                                                </p>
                                                <p className="line-clamp-1 font-medium">
                                                    {item.title}
                                                </p>
                                            </button>
                                        ))
                                    )}
                                </div>
                            </section>
                        );
                    })}
                </div>

                <aside className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                    <h2 className="text-base font-bold text-[#0F172A]">
                        Detail jadwal terpilih
                    </h2>

                    {!selectedItem ? (
                        <p className="mt-3 text-sm text-[#475569]">
                            Klik salah satu item pada kalender mingguan untuk
                            melihat detail reservasi atau blackout.
                        </p>
                    ) : selectedItem.kind === 'blackout' ? (
                        <div className="mt-4 space-y-2 text-sm">
                            <span className="inline-block rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-semibold text-[#B91C1C]">
                                Blackout Fasilitas
                            </span>
                            <h3 className="text-base font-bold text-[#0F172A]">
                                {selectedItem.title}
                            </h3>
                            <p className="text-xs text-[#475569]">
                                {selectedItem.date} · {selectedItem.time_range}
                            </p>
                            {selectedItem.reason && (
                                <p className="text-sm text-[#0F172A]">
                                    {selectedItem.reason}
                                </p>
                            )}
                        </div>
                    ) : (
                        <div className="mt-4 space-y-2 text-sm">
                            <div className="flex items-center gap-2">
                                <span className="font-mono text-xs font-semibold text-[#475569]">
                                    {selectedItem.code}
                                </span>
                                <BadgeStatus
                                    status={selectedItem.status}
                                    label={selectedItem.status_label}
                                />
                            </div>
                            <h3 className="text-base font-bold text-[#0F172A]">
                                {selectedItem.title}
                            </h3>
                            <p className="text-xs text-[#475569]">
                                {selectedItem.date} · {selectedItem.time_range}
                            </p>
                            <p className="text-xs text-[#475569]">
                                Pemohon:{' '}
                                <strong className="text-[#0F172A]">
                                    {selectedItem.user_name}
                                </strong>{' '}
                                ({selectedItem.participant_count} orang)
                            </p>
                            <div className="pt-2">
                                <Link
                                    href={route(
                                        'bookings.show',
                                        selectedItem.id,
                                    )}
                                    className="inline-block rounded-lg bg-[#1D4ED8] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#1E40AF]"
                                >
                                    Buka Detail Reservasi →
                                </Link>
                            </div>
                        </div>
                    )}
                </aside>
            </div>
        </>
    );
}

ManagerCalendar.layout = renderAppLayout;
