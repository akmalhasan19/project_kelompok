import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

function paginationLabel(label) {
    return label
        .replace('&laquo;', '«')
        .replace('&raquo;', '»')
        .replace('Previous', 'Sebelumnya')
        .replace('Next', 'Berikutnya');
}

export default function AdminFacilitiesIndex({
    facilities,
    filters,
    buildings,
    types,
}) {
    const [values, setValues] = useState({
        q: filters.q ?? '',
        type: filters.type ?? '',
        building: filters.building ?? '',
        status: filters.status ?? '',
    });

    const applyFilters = (event) => {
        event.preventDefault();

        router.get(route('admin.facilities.index'), values, {
            only: ['facilities', 'filters'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const resetFilters = () => {
        setValues({ q: '', type: '', building: '', status: '' });
        router.get(
            route('admin.facilities.index'),
            {},
            {
                only: ['facilities', 'filters'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const archive = (facility) => {
        if (
            !window.confirm(
                `Arsipkan ${facility.name}? Fasilitas akan disembunyikan dari katalog publik.`,
            )
        ) {
            return;
        }

        router.post(
            route('admin.facilities.archive', facility.id),
            {},
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title="Master Fasilitas" />

            <div className="mb-5 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-bold text-[#0F172A]">
                        Master Fasilitas
                    </h1>
                    <p className="mt-1 text-sm text-[#475569]">
                        Kelola ruangan, gambar, jam operasional, dan blackout.
                    </p>
                </div>
                <Link
                    href={route('admin.facilities.create')}
                    className="rounded-lg bg-[#1D4ED8] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1E40AF]"
                >
                    + Fasilitas baru
                </Link>
            </div>

            <form
                onSubmit={applyFilters}
                className="mb-4 grid gap-3 rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm sm:grid-cols-5"
            >
                <div className="sm:col-span-2">
                    <label
                        htmlFor="filter-q"
                        className="block text-xs font-semibold text-[#475569]"
                    >
                        Cari nama atau kode
                    </label>
                    <input
                        id="filter-q"
                        type="search"
                        value={values.q}
                        onChange={(event) =>
                            setValues({ ...values, q: event.target.value })
                        }
                        className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                    />
                </div>

                <div>
                    <label
                        htmlFor="filter-type"
                        className="block text-xs font-semibold text-[#475569]"
                    >
                        Tipe
                    </label>
                    <select
                        id="filter-type"
                        value={values.type}
                        onChange={(event) =>
                            setValues({ ...values, type: event.target.value })
                        }
                        className="mt-1 block w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                    >
                        <option value="">Semua tipe</option>
                        {types.map((type) => (
                            <option key={type.id} value={type.slug}>
                                {type.name}
                            </option>
                        ))}
                    </select>
                </div>

                <div>
                    <label
                        htmlFor="filter-building"
                        className="block text-xs font-semibold text-[#475569]"
                    >
                        Gedung
                    </label>
                    <select
                        id="filter-building"
                        value={values.building}
                        onChange={(event) =>
                            setValues({
                                ...values,
                                building: event.target.value,
                            })
                        }
                        className="mt-1 block w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                    >
                        <option value="">Semua gedung</option>
                        {buildings.map((building) => (
                            <option key={building.id} value={building.code}>
                                {building.code}
                            </option>
                        ))}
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
                        value={values.status}
                        onChange={(event) =>
                            setValues({ ...values, status: event.target.value })
                        }
                        className="mt-1 block w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                    >
                        <option value="">Semua</option>
                        <option value="active">Aktif</option>
                        <option value="archived">Diarsipkan</option>
                    </select>
                </div>

                <div className="flex items-center gap-2 sm:col-span-5">
                    <button
                        type="submit"
                        className="rounded-lg bg-[#0F172A] px-4 py-2 text-sm font-medium text-white hover:bg-slate-800"
                    >
                        Terapkan filter
                    </button>
                    <button
                        type="button"
                        onClick={resetFilters}
                        className="rounded-lg border border-[#E2E8F0] px-4 py-2 text-sm font-medium text-[#475569] hover:bg-slate-50"
                    >
                        Reset
                    </button>
                </div>
            </form>

            {facilities.data.length === 0 ? (
                <div className="rounded-2xl border border-dashed border-[#E2E8F0] bg-white p-8 text-center">
                    <p className="text-base font-semibold text-[#0F172A]">
                        Tidak ada fasilitas yang cocok
                    </p>
                    <p className="mt-1 text-sm text-[#475569]">
                        Ubah filter atau tambahkan fasilitas baru.
                    </p>
                    <Link
                        href={route('admin.facilities.create')}
                        className="mt-4 inline-block rounded-lg bg-[#1D4ED8] px-4 py-2 text-sm font-medium text-white hover:bg-[#1E40AF]"
                    >
                        Tambah fasilitas
                    </Link>
                </div>
            ) : (
                <>
                    <div className="hidden overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-sm md:block">
                        <table className="min-w-full divide-y divide-[#E2E8F0] text-sm">
                            <thead className="bg-[#F8FAFC] text-left text-xs font-semibold uppercase tracking-wide text-[#475569]">
                                <tr>
                                    <th scope="col" className="px-4 py-3">
                                        Fasilitas
                                    </th>
                                    <th scope="col" className="px-4 py-3">
                                        Gedung
                                    </th>
                                    <th scope="col" className="px-4 py-3">
                                        Tipe
                                    </th>
                                    <th scope="col" className="px-4 py-3">
                                        Kapasitas
                                    </th>
                                    <th scope="col" className="px-4 py-3">
                                        Status
                                    </th>
                                    <th scope="col" className="px-4 py-3 text-right">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#E2E8F0]">
                                {facilities.data.map((facility) => (
                                    <tr key={facility.id}>
                                        <td className="px-4 py-3">
                                            <p className="font-semibold text-[#0F172A]">
                                                {facility.name}
                                            </p>
                                            <p className="text-xs text-[#475569]">
                                                {facility.code}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3 text-[#475569]">
                                            {facility.building?.code ?? '—'}
                                        </td>
                                        <td className="px-4 py-3 text-[#475569]">
                                            {facility.type?.name ?? '—'}
                                        </td>
                                        <td className="px-4 py-3 text-[#475569]">
                                            {facility.capacity} orang
                                        </td>
                                        <td className="px-4 py-3">
                                            <span
                                                className={`rounded-full px-2.5 py-0.5 text-xs font-semibold ${
                                                    facility.is_active
                                                        ? 'bg-green-100 text-[#15803D]'
                                                        : 'bg-slate-200 text-[#475569]'
                                                }`}
                                            >
                                                {facility.is_active
                                                    ? 'Aktif'
                                                    : 'Diarsipkan'}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex items-center justify-end gap-2">
                                                <Link
                                                    href={route(
                                                        'admin.facilities.edit',
                                                        facility.id,
                                                    )}
                                                    className="rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-xs font-medium text-[#0F172A] hover:bg-slate-50"
                                                >
                                                    Edit
                                                </Link>
                                                {facility.is_active && (
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            archive(facility)
                                                        }
                                                        className="rounded-lg border border-red-200 px-2.5 py-1.5 text-xs font-medium text-[#B91C1C] hover:bg-red-50"
                                                    >
                                                        Arsipkan
                                                    </button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    <ul className="space-y-3 md:hidden">
                        {facilities.data.map((facility) => (
                            <li
                                key={facility.id}
                                className="rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm"
                            >
                                <div className="flex items-start justify-between gap-2">
                                    <div>
                                        <p className="font-semibold text-[#0F172A]">
                                            {facility.name}
                                        </p>
                                        <p className="text-xs text-[#475569]">
                                            {facility.code} ·{' '}
                                            {facility.building?.code ?? '—'} ·{' '}
                                            {facility.type?.name ?? '—'}
                                        </p>
                                        <p className="mt-1 text-xs text-[#475569]">
                                            Kapasitas {facility.capacity} orang
                                        </p>
                                    </div>
                                    <span
                                        className={`rounded-full px-2 py-0.5 text-xs font-semibold ${
                                            facility.is_active
                                                ? 'bg-green-100 text-[#15803D]'
                                                : 'bg-slate-200 text-[#475569]'
                                        }`}
                                    >
                                        {facility.is_active
                                            ? 'Aktif'
                                            : 'Diarsipkan'}
                                    </span>
                                </div>
                                <div className="mt-3 flex gap-2">
                                    <Link
                                        href={route(
                                            'admin.facilities.edit',
                                            facility.id,
                                        )}
                                        className="rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs font-medium text-[#0F172A]"
                                    >
                                        Edit
                                    </Link>
                                    {facility.is_active && (
                                        <button
                                            type="button"
                                            onClick={() => archive(facility)}
                                            className="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-medium text-[#B91C1C]"
                                        >
                                            Arsipkan
                                        </button>
                                    )}
                                </div>
                            </li>
                        ))}
                    </ul>

                    {facilities.links.length > 3 && (
                        <nav
                            aria-label="Pagination fasilitas"
                            className="mt-5 flex flex-wrap items-center gap-1"
                        >
                            {facilities.links.map((link, index) =>
                                link.url ? (
                                    <Link
                                        key={index}
                                        href={link.url}
                                        only={['facilities', 'filters']}
                                        preserveState
                                        preserveScroll
                                        className={`rounded-lg border px-3 py-1.5 text-sm ${
                                            link.active
                                                ? 'border-[#1D4ED8] bg-[#1D4ED8] font-semibold text-white'
                                                : 'border-[#E2E8F0] bg-white text-[#0F172A] hover:bg-slate-50'
                                        }`}
                                    >
                                        {paginationLabel(link.label)}
                                    </Link>
                                ) : (
                                    <span
                                        key={index}
                                        className="rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-sm text-slate-400"
                                    >
                                        {paginationLabel(link.label)}
                                    </span>
                                ),
                            )}
                        </nav>
                    )}
                </>
            )}
        </>
    );
}

AdminFacilitiesIndex.layout = renderAppLayout;
