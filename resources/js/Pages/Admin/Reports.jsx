import BadgeStatus from '@/Components/UI/BadgeStatus';
import DataTable from '@/Components/UI/DataTable';
import TrendChart from '@/Components/TrendChart';
import { useFocusFirstError } from '@/Hooks/useFocus';
import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';

export default function AdminReports({
    filters = {},
    periodLabel = 'Seluruh periode',
    summary = {},
    dailyTrend = [],
    facilityUtilization = [],
    canteenUtilization = [],
    reservations = { data: [], links: [], total: 0 },
    facilities = [],
    canteens = [],
    statusOptions = [],
    exportRouteName = 'admin.reports.export',
    indexRouteName = 'admin.reports.index',
}) {
    const { errors = {} } = usePage().props;
    useFocusFirstError(errors);

    const [form, setForm] = useState({
        from: filters.from ?? '',
        to: filters.to ?? '',
        facility_id: filters.facility_id ? String(filters.facility_id) : '',
        canteen_id: filters.canteen_id ? String(filters.canteen_id) : '',
        status: filters.status ?? '',
        resource_type: filters.resource_type ?? '',
    });

    function buildQueryParams(values) {
        const params = {};
        if (values.from) params.from = values.from;
        if (values.to) params.to = values.to;
        if (values.facility_id) params.facility_id = values.facility_id;
        if (values.canteen_id) params.canteen_id = values.canteen_id;
        if (values.status) params.status = values.status;
        if (values.resource_type) params.resource_type = values.resource_type;

        return params;
    }

    function handleSubmit(e) {
        e.preventDefault();
        router.get(route(indexRouteName), buildQueryParams(form), {
            preserveState: true,
            preserveScroll: true,
        });
    }

    function handleReset() {
        const empty = {
            from: '',
            to: '',
            facility_id: '',
            canteen_id: '',
            status: '',
            resource_type: '',
        };
        setForm(empty);
        router.get(route(indexRouteName), {}, { preserveState: true });
    }

    const exportUrl = route(exportRouteName, buildQueryParams(filters));
    const hasFilterErrors = Object.keys(errors).length > 0;
    const rows = reservations.data ?? [];

    const [utilizationTab, setUtilizationTab] = useState('facility');
    const isAdminReports = indexRouteName === 'admin.reports.index';
    const showUtilizationSwitcher = isAdminReports && !filters.resource_type;
    const activeUtilization =
        isAdminReports && filters.resource_type === 'canteen'
            ? 'canteen'
            : showUtilizationSwitcher
              ? utilizationTab
              : 'facility';

    return (
        <>
            <Head title="Laporan Reservasi" />

            <div className="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p className="text-xs font-semibold uppercase tracking-wide text-[#0F766E]">
                        Laporan Admin · {periodLabel}
                    </p>
                    <h1 className="mt-1 text-2xl font-bold text-[#0F172A]">
                        Laporan Reservasi
                    </h1>
                    <p className="mt-1 text-sm text-[#475569]">
                        Filter data reservasi berdasarkan tanggal, fasilitas,
                        tipe sumber daya, atau status lalu unduh sebagai CSV.
                    </p>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <Link
                        href={route(indexRouteName === 'manager.reports.index' ? 'manager.index' : 'admin.index')}
                        className="rounded-lg border border-[#E2E8F0] bg-white px-4 py-2 text-sm font-semibold text-[#0F172A] transition hover:bg-slate-50"
                    >
                        ← Dashboard Admin
                    </Link>
                    <a
                        href={exportUrl}
                        className="rounded-lg bg-[#1D4ED8] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E40AF]"
                    >
                        Export CSV ({summary.total ?? 0})
                    </a>
                </div>
            </div>

            <form
                onSubmit={handleSubmit}
                aria-label="Filter laporan reservasi"
                className="mt-6 rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm"
            >
                <div
                    className={`grid gap-4 sm:grid-cols-2 ${
                        canteens.length > 0 ? 'lg:grid-cols-6' : 'lg:grid-cols-5'
                    }`}
                >
                    <div>
                        <label
                            htmlFor="filter-from"
                            className="block text-xs font-semibold text-[#475569]"
                        >
                            Tanggal mulai
                        </label>
                        <input
                            id="filter-from"
                            type="date"
                            value={form.from}
                            onChange={(e) =>
                                setForm((prev) => ({
                                    ...prev,
                                    from: e.target.value,
                                }))
                            }
                            aria-invalid={Boolean(errors.from)}
                            className="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#0F172A] focus:border-[#1D4ED8] focus:outline-none focus:ring-2 focus:ring-[#1D4ED8]/20"
                        />
                        {errors.from && (
                            <p className="mt-1 text-xs text-[#B91C1C]">
                                {errors.from}
                            </p>
                        )}
                    </div>

                    <div>
                        <label
                            htmlFor="filter-to"
                            className="block text-xs font-semibold text-[#475569]"
                        >
                            Tanggal akhir
                        </label>
                        <input
                            id="filter-to"
                            type="date"
                            value={form.to}
                            onChange={(e) =>
                                setForm((prev) => ({
                                    ...prev,
                                    to: e.target.value,
                                }))
                            }
                            aria-invalid={Boolean(errors.to)}
                            className="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#0F172A] focus:border-[#1D4ED8] focus:outline-none focus:ring-2 focus:ring-[#1D4ED8]/20"
                        />
                        {errors.to && (
                            <p className="mt-1 text-xs text-[#B91C1C]">
                                {errors.to}
                            </p>
                        )}
                    </div>

                    <div>
                        <label
                            htmlFor="filter-facility"
                            className="block text-xs font-semibold text-[#475569]"
                        >
                            Fasilitas
                        </label>
                        <select
                            id="filter-facility"
                            value={form.facility_id}
                            disabled={form.resource_type === 'canteen'}
                            onChange={(e) =>
                                setForm((prev) => ({
                                    ...prev,
                                    facility_id: e.target.value,
                                }))
                            }
                            className="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm text-[#0F172A] focus:border-[#1D4ED8] focus:outline-none focus:ring-2 focus:ring-[#1D4ED8]/20 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <option value="">Semua fasilitas</option>
                            {facilities.map((facility) => (
                                <option key={facility.id} value={facility.id}>
                                    {facility.label}
                                </option>
                            ))}
                        </select>
                    </div>

                    {canteens.length > 0 && (
                        <div>
                            <label
                                htmlFor="filter-canteen"
                                className="block text-xs font-semibold text-[#475569]"
                            >
                                Kantin
                            </label>
                            <select
                                id="filter-canteen"
                                value={form.canteen_id}
                                disabled={form.resource_type === 'facility'}
                                onChange={(e) =>
                                    setForm((prev) => ({
                                        ...prev,
                                        canteen_id: e.target.value,
                                    }))
                                }
                                className="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm text-[#0F172A] focus:border-[#1D4ED8] focus:outline-none focus:ring-2 focus:ring-[#1D4ED8]/20 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <option value="">Semua kantin</option>
                                {canteens.map((canteen) => (
                                    <option key={canteen.id} value={canteen.id}>
                                        {canteen.label}
                                    </option>
                                ))}
                            </select>
                            {errors.canteen_id && (
                                <p className="mt-1 text-xs text-[#B91C1C]">
                                    {errors.canteen_id}
                                </p>
                            )}
                        </div>
                    )}

                    <div>
                        <label
                            htmlFor="filter-resource-type"
                            className="block text-xs font-semibold text-[#475569]"
                        >
                            Tipe sumber daya
                        </label>
                        <select
                            id="filter-resource-type"
                            value={form.resource_type}
                            onChange={(e) =>
                                setForm((prev) => ({
                                    ...prev,
                                    resource_type: e.target.value,
                                    facility_id:
                                        e.target.value === 'canteen'
                                            ? ''
                                            : prev.facility_id,
                                    canteen_id:
                                        e.target.value === 'facility'
                                            ? ''
                                            : prev.canteen_id,
                                }))
                            }
                            className="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm text-[#0F172A] focus:border-[#1D4ED8] focus:outline-none focus:ring-2 focus:ring-[#1D4ED8]/20"
                        >
                            <option value="">Ruangan &amp; Kantin</option>
                            <option value="facility">Ruangan saja</option>
                            <option value="canteen">Kantin saja</option>
                        </select>
                    </div>

                    <div>
                        <label
                            htmlFor="filter-status"
                            className="block text-xs font-semibold text-[#475569]"
                        >
                            Status
                        </label>
                        <select
                            id="filter-status"
                            value={form.status}
                            onChange={(e) =>
                                setForm((prev) => ({
                                    ...prev,
                                    status: e.target.value,
                                }))
                            }
                            className="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm text-[#0F172A] focus:border-[#1D4ED8] focus:outline-none focus:ring-2 focus:ring-[#1D4ED8]/20"
                        >
                            <option value="">Semua status aktif/selesai</option>
                            {statusOptions.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                    </div>
                </div>

                {hasFilterErrors && (
                    <div
                        role="alert"
                        className="mt-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-[#B91C1C]"
                    >
                        Periksa kembali input filter yang ditandai sebelum
                        menerapkan laporan.
                    </div>
                )}

                <div className="mt-4 flex flex-wrap items-center gap-2">
                    <button
                        type="submit"
                        className="rounded-lg bg-[#1D4ED8] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#1E40AF]"
                    >
                        Terapkan Filter
                    </button>
                    <button
                        type="button"
                        onClick={handleReset}
                        className="rounded-lg border border-[#E2E8F0] bg-white px-4 py-2 text-sm font-semibold text-[#475569] transition hover:bg-slate-50 hover:text-[#0F172A]"
                    >
                        Reset
                    </button>
                </div>
            </form>

            <section
                aria-label="Ringkasan hasil filter"
                className="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4"
            >
                <article className="rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm">
                    <p className="text-xs font-semibold uppercase tracking-wide text-[#475569]">
                        Total cocok filter
                    </p>
                    <p className="mt-1 text-2xl font-bold text-[#0F172A]">
                        {summary.total ?? 0}
                    </p>
                    <p className="mt-1 text-xs text-[#475569]">
                        Pending: {summary.pending ?? 0} · Disetujui:{' '}
                        {summary.approved ?? 0}
                    </p>
                </article>
                <article className="rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm">
                    <p className="text-xs font-semibold uppercase tracking-wide text-[#475569]">
                        Approval rate
                    </p>
                    <p className="mt-1 text-2xl font-bold text-[#0F766E]">
                        {summary.approval_rate ?? 0}%
                    </p>
                    <p className="mt-1 text-xs text-[#475569]">
                        Ditolak: {summary.rejected ?? 0}
                    </p>
                </article>
                <article className="rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm">
                    <p className="text-xs font-semibold uppercase tracking-wide text-[#475569]">
                        Cancellation rate
                    </p>
                    <p className="mt-1 text-2xl font-bold text-[#475569]">
                        {summary.cancellation_rate ?? 0}%
                    </p>
                    <p className="mt-1 text-xs text-[#475569]">
                        Dibatalkan: {summary.cancelled ?? 0}
                    </p>
                </article>
                <article className="rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm">
                    <p className="text-xs font-semibold uppercase tracking-wide text-[#475569]">
                        No-show rate
                    </p>
                    <p className="mt-1 text-2xl font-bold text-[#B91C1C]">
                        {summary.no_show_rate ?? 0}%
                    </p>
                    <p className="mt-1 text-xs text-[#475569]">
                        No-show: {summary.no_show ?? 0} · Selesai:{' '}
                        {summary.completed ?? 0}
                    </p>
                </article>
            </section>

            <div className="mt-6 grid gap-6 lg:grid-cols-[1.5fr_1fr]">
                <TrendChart
                    data={dailyTrend}
                    title="Tren Reservasi Sesuai Filter"
                    periodLabel={periodLabel}
                />

                <section className="min-w-0 rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <h2 className="text-base font-bold text-[#0F172A]">
                            {activeUtilization === 'canteen'
                                ? 'Utilisasi Kantin'
                                : 'Utilisasi Fasilitas'}
                        </h2>

                        {showUtilizationSwitcher && (
                            <div
                                role="tablist"
                                aria-label="Jenis utilisasi"
                                className="flex gap-1 rounded-lg bg-slate-100 p-1"
                            >
                                <button
                                    type="button"
                                    role="tab"
                                    aria-selected={
                                        utilizationTab === 'facility'
                                    }
                                    onClick={() =>
                                        setUtilizationTab('facility')
                                    }
                                    className={`rounded-md px-3 py-1 text-xs font-semibold transition ${
                                        utilizationTab === 'facility'
                                            ? 'bg-white text-[#0F172A] shadow-sm'
                                            : 'text-[#475569] hover:text-[#0F172A]'
                                    }`}
                                >
                                    Ruangan
                                </button>
                                <button
                                    type="button"
                                    role="tab"
                                    aria-selected={
                                        utilizationTab === 'canteen'
                                    }
                                    onClick={() =>
                                        setUtilizationTab('canteen')
                                    }
                                    className={`rounded-md px-3 py-1 text-xs font-semibold transition ${
                                        utilizationTab === 'canteen'
                                            ? 'bg-white text-[#0F172A] shadow-sm'
                                            : 'text-[#475569] hover:text-[#0F172A]'
                                    }`}
                                >
                                    Kantin
                                </button>
                            </div>
                        )}
                    </div>

                    {activeUtilization === 'canteen' ? (
                        canteenUtilization.length === 0 ? (
                            <p className="mt-4 text-sm text-[#475569]">
                                Tidak ada reservasi kantin untuk filter ini.
                            </p>
                        ) : (
                            <div className="mt-4 overflow-x-auto">
                                <table className="min-w-full divide-y divide-[#E2E8F0] text-left text-xs">
                                    <thead className="bg-slate-50 text-[#475569]">
                                        <tr>
                                            <th className="px-2.5 py-2 font-semibold">
                                                Kantin
                                            </th>
                                            <th className="px-2.5 py-2 font-semibold">
                                                Total
                                            </th>
                                            <th className="px-2.5 py-2 font-semibold">
                                                Terkonfirmasi
                                            </th>
                                            <th className="px-2.5 py-2 font-semibold">
                                                No-Show
                                            </th>
                                            <th className="px-2.5 py-2 font-semibold">
                                                Peserta
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-[#E2E8F0]">
                                        {canteenUtilization.map((item) => (
                                            <tr key={item.canteen_id}>
                                                <td className="px-2.5 py-2">
                                                    <p className="font-semibold text-[#0F172A]">
                                                        {item.canteen_name}
                                                    </p>
                                                    <p className="text-[11px] text-[#475569]">
                                                        {item.location}
                                                    </p>
                                                </td>
                                                <td className="px-2.5 py-2 font-semibold text-[#0F172A]">
                                                    {item.total_reservations}
                                                </td>
                                                <td className="px-2.5 py-2 font-semibold text-[#0F766E]">
                                                    {item.confirmed_reservations}
                                                </td>
                                                <td className="px-2.5 py-2 font-semibold text-[#B91C1C]">
                                                    {item.no_show_reservations}
                                                </td>
                                                <td className="px-2.5 py-2 text-[#475569]">
                                                    {item.total_participants}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )
                    ) : facilityUtilization.length === 0 ? (
                        <p className="mt-4 text-sm text-[#475569]">
                            Tidak ada reservasi fasilitas ruangan untuk filter
                            ini.
                        </p>
                    ) : (
                        <div className="mt-4 overflow-x-auto">
                            <table className="min-w-full divide-y divide-[#E2E8F0] text-left text-xs">
                                <thead className="bg-slate-50 text-[#475569]">
                                    <tr>
                                        <th className="px-2.5 py-2 font-semibold">
                                            Fasilitas
                                        </th>
                                        <th className="px-2.5 py-2 font-semibold">
                                            Total
                                        </th>
                                        <th className="px-2.5 py-2 font-semibold">
                                            Terkonfirmasi
                                        </th>
                                        <th className="px-2.5 py-2 font-semibold">
                                            Peserta
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#E2E8F0]">
                                    {facilityUtilization.map((item) => (
                                        <tr key={item.facility_id}>
                                            <td className="px-2.5 py-2">
                                                <p className="font-semibold text-[#0F172A]">
                                                    {item.facility_name}
                                                </p>
                                                <p className="text-[11px] text-[#475569]">
                                                    {item.building_name}
                                                </p>
                                            </td>
                                            <td className="px-2.5 py-2 font-semibold text-[#0F172A]">
                                                {item.total_reservations}
                                            </td>
                                            <td className="px-2.5 py-2 font-semibold text-[#0F766E]">
                                                {item.confirmed_reservations}
                                            </td>
                                            <td className="px-2.5 py-2 text-[#475569]">
                                                {item.total_participants}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>
            </div>

            <section className="mt-6 rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <h2 className="text-base font-bold text-[#0F172A]">
                        Rincian Reservasi ({reservations.total ?? 0})
                    </h2>
                    <a
                        href={exportUrl}
                        className="text-xs font-semibold text-[#1D4ED8] hover:text-[#1E40AF]"
                    >
                        Unduh seluruh hasil sebagai CSV →
                    </a>
                </div>

                <div className="mt-4">
                    <DataTable
                        caption="Rincian reservasi sesuai filter laporan"
                        rows={rows}
                        paginationLinks={reservations.links ?? []}
                        emptyTitle="Tidak ada reservasi yang cocok dengan filter"
                        emptyDescription="Ubah rentang tanggal atau reset filter untuk melihat data lainnya."
                        columns={[
                            {
                                key: 'code',
                                label: 'Kode',
                                cellClassName:
                                    'whitespace-nowrap font-mono text-xs font-semibold text-[#475569]',
                            },
                            {
                                key: 'resource_name',
                                label: 'Sumber Daya',
                                render: (row) => (
                                    <div>
                                        <p className="font-semibold text-[#0F172A]">
                                            {row.resource_name}
                                        </p>
                                        <p className="text-xs text-[#475569]">
                                            {row.resource_type_label} ·{' '}
                                            {row.location}
                                        </p>
                                    </div>
                                ),
                            },
                            {
                                key: 'user_name',
                                label: 'Pemesan',
                                render: (row) => (
                                    <div>
                                        <p className="font-medium text-[#0F172A]">
                                            {row.user_name}
                                        </p>
                                        <p className="text-xs text-[#475569]">
                                            {row.user_email}
                                        </p>
                                    </div>
                                ),
                            },
                            {
                                key: 'service_date_label',
                                label: 'Jadwal (WIB)',
                                cellClassName: 'whitespace-nowrap text-xs',
                                render: (row) => (
                                    <div>
                                        <p className="font-medium text-[#0F172A]">
                                            {row.service_date_label}
                                        </p>
                                        <p className="text-[#475569]">
                                            {row.time_range_label}
                                        </p>
                                    </div>
                                ),
                            },
                            {
                                key: 'participant_count',
                                label: 'Peserta',
                                cellClassName:
                                    'whitespace-nowrap text-xs font-semibold text-[#0F172A]',
                            },
                            {
                                key: 'status',
                                label: 'Status',
                                cellClassName: 'whitespace-nowrap',
                                render: (row) => (
                                    <BadgeStatus
                                        status={row.status}
                                        label={row.status_label}
                                    />
                                ),
                            },
                        ]}
                    />
                </div>
            </section>
        </>
    );
}

AdminReports.layout = renderAppLayout;
