import BadgeStatus from '@/Components/BadgeStatus';
import AppLayout from '@/Layouts/AppLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

export default function BookingsIndex({
    reservations,
    filters = { status: '', from: '', to: '' },
    statusOptions = [],
}) {
    const [status, setStatus] = useState(filters.status ?? '');
    const [from, setFrom] = useState(filters.from ?? '');
    const [to, setTo] = useState(filters.to ?? '');
    const [loading, setLoading] = useState(false);

    const applyFilters = (event) => {
        event.preventDefault();
        setLoading(true);
        router.get(
            route('bookings.index'),
            {
                status: status || undefined,
                from: from || undefined,
                to: to || undefined,
            },
            {
                preserveState: true,
                replace: true,
                onFinish: () => setLoading(false),
            },
        );
    };

    const resetFilters = () => {
        setStatus('');
        setFrom('');
        setTo('');
        setLoading(true);
        router.get(
            route('bookings.index'),
            {},
            {
                preserveState: true,
                replace: true,
                onFinish: () => setLoading(false),
            },
        );
    };

    const items = reservations?.data ?? [];
    const links = reservations?.links ?? [];
    const hasFilter = Boolean(filters.status || filters.from || filters.to);

    return (
        <AppLayout title="Reservasi Saya">
            <Head title="Reservasi Saya" />

            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-bold text-[#0F172A]">
                        Reservasi Saya
                    </h1>
                    <p className="mt-1 text-sm text-[#475569]">
                        Pantau status reservasi ruangan dan meja kantin Anda.
                    </p>
                </div>

                <div className="flex flex-wrap gap-2">
                    <Link
                        href={route('bookings.create', {
                            resource_type: 'interval',
                        })}
                        className="rounded-lg bg-[#1D4ED8] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E40AF]"
                    >
                        + Booking Ruangan
                    </Link>
                    <Link
                        href={route('bookings.create', {
                            resource_type: 'table_slot',
                        })}
                        className="rounded-lg bg-[#0F766E] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800"
                    >
                        + Booking Kantin
                    </Link>
                </div>
            </div>

            <form
                onSubmit={applyFilters}
                className="mt-5 grid gap-3 rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm sm:grid-cols-4"
            >
                <div>
                    <label
                        htmlFor="filter_status"
                        className="block text-xs font-medium text-[#475569]"
                    >
                        Status
                    </label>
                    <select
                        id="filter_status"
                        value={status}
                        onChange={(e) => setStatus(e.target.value)}
                        className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                    >
                        <option value="">Semua status</option>
                        {statusOptions.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </div>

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
                        className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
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
                        className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                    />
                </div>

                <div className="flex items-end gap-2">
                    <button
                        type="submit"
                        disabled={loading}
                        className="flex-1 rounded-lg bg-[#0F172A] px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:opacity-60"
                    >
                        {loading ? 'Memuat…' : 'Terapkan'}
                    </button>
                    {hasFilter && (
                        <button
                            type="button"
                            onClick={resetFilters}
                            className="rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm font-medium text-[#475569] hover:bg-slate-50"
                        >
                            Reset
                        </button>
                    )}
                </div>
            </form>

            {items.length === 0 ? (
                <div className="mt-6 rounded-2xl border border-dashed border-[#E2E8F0] bg-white p-10 text-center">
                    <p className="text-base font-bold text-[#0F172A]">
                        {hasFilter
                            ? 'Tidak ada reservasi yang cocok dengan filter'
                            : 'Anda belum memiliki reservasi'}
                    </p>
                    <p className="mt-1 text-sm text-[#475569]">
                        {hasFilter
                            ? 'Ubah rentang tanggal atau status untuk melihat riwayat lainnya.'
                            : 'Mulai dengan memesan ruangan kampus atau meja kantin.'}
                    </p>
                    <div className="mt-5 flex flex-wrap justify-center gap-3">
                        {hasFilter ? (
                            <button
                                type="button"
                                onClick={resetFilters}
                                className="rounded-lg border border-[#E2E8F0] bg-white px-4 py-2 text-sm font-semibold text-[#0F172A] hover:bg-slate-50"
                            >
                                Reset Filter
                            </button>
                        ) : (
                            <>
                                <Link
                                    href={route('facilities.index')}
                                    className="rounded-lg bg-[#1D4ED8] px-4 py-2 text-sm font-semibold text-white hover:bg-[#1E40AF]"
                                >
                                    Jelajahi Ruangan
                                </Link>
                                <Link
                                    href={route('canteens.index')}
                                    className="rounded-lg bg-[#0F766E] px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800"
                                >
                                    Jelajahi Kantin
                                </Link>
                            </>
                        )}
                    </div>
                </div>
            ) : (
                <>
                    <div className="mt-6 space-y-3 md:hidden">
                        {items.map((item) => (
                            <article
                                key={item.id}
                                className="rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm"
                            >
                                <div className="flex items-start justify-between gap-2">
                                    <div>
                                        <p className="text-xs font-semibold text-[#475569]">
                                            {item.code}
                                        </p>
                                        <h2 className="mt-0.5 text-base font-bold text-[#0F172A]">
                                            {item.resource_name}
                                        </h2>
                                    </div>
                                    <BadgeStatus
                                        status={item.status}
                                        label={item.status_label}
                                    />
                                </div>
                                <dl className="mt-3 grid grid-cols-2 gap-2 text-xs text-[#475569]">
                                    <div>
                                        <dt>Tanggal</dt>
                                        <dd className="font-semibold text-[#0F172A]">
                                            {item.service_date_label}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt>Waktu</dt>
                                        <dd className="font-semibold text-[#0F172A]">
                                            {item.time_range_label}
                                        </dd>
                                    </div>
                                </dl>
                                <div className="mt-3 flex justify-end">
                                    <Link
                                        href={route('bookings.show', item.id)}
                                        className="rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs font-semibold text-[#1D4ED8] hover:bg-blue-50"
                                    >
                                        Lihat detail →
                                    </Link>
                                </div>
                            </article>
                        ))}
                    </div>

                    <div className="mt-6 hidden overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-sm md:block">
                        <table className="min-w-full divide-y divide-[#E2E8F0] text-sm">
                            <thead className="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-[#475569]">
                                <tr>
                                    <th className="px-4 py-3">Kode</th>
                                    <th className="px-4 py-3">Resource</th>
                                    <th className="px-4 py-3">Jadwal (WIB)</th>
                                    <th className="px-4 py-3">Peserta</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#E2E8F0]">
                                {items.map((item) => (
                                    <tr
                                        key={item.id}
                                        className="hover:bg-slate-50/70"
                                    >
                                        <td className="whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold text-[#0F172A]">
                                            {item.code}
                                        </td>
                                        <td className="px-4 py-3">
                                            <p className="font-semibold text-[#0F172A]">
                                                {item.resource_name}
                                            </p>
                                            {item.location && (
                                                <p className="text-xs text-[#475569]">
                                                    {item.location}
                                                </p>
                                            )}
                                        </td>
                                        <td className="whitespace-nowrap px-4 py-3">
                                            <p className="font-medium text-[#0F172A]">
                                                {item.service_date_label}
                                            </p>
                                            <p className="text-xs text-[#475569]">
                                                {item.time_range_label}
                                            </p>
                                        </td>
                                        <td className="whitespace-nowrap px-4 py-3 text-[#475569]">
                                            {item.participant_count} orang
                                        </td>
                                        <td className="whitespace-nowrap px-4 py-3">
                                            <BadgeStatus
                                                status={item.status}
                                                label={item.status_label}
                                            />
                                        </td>
                                        <td className="whitespace-nowrap px-4 py-3 text-right">
                                            <Link
                                                href={route(
                                                    'bookings.show',
                                                    item.id,
                                                )}
                                                className="font-semibold text-[#1D4ED8] hover:text-[#1E40AF]"
                                            >
                                                Detail
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {links.length > 3 && (
                        <nav
                            aria-label="Navigasi halaman riwayat"
                            className="mt-5 flex flex-wrap items-center justify-center gap-1"
                        >
                            {links.map((link, index) => (
                                <Link
                                    key={index}
                                    href={link.url ?? '#'}
                                    preserveScroll
                                    className={`rounded-lg px-3 py-1.5 text-xs font-semibold ${
                                        link.active
                                            ? 'bg-[#1D4ED8] text-white'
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
                </>
            )}
        </AppLayout>
    );
}
