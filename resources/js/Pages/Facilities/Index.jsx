import AppLayout from '@/Layouts/AppLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

function paginationLabel(label) {
    return label
        .replace('&laquo;', '«')
        .replace('&raquo;', '»')
        .replace('Previous', 'Sebelumnya')
        .replace('Next', 'Berikutnya');
}

export default function FacilityCatalog({ facilities, filters, buildings, types }) {
    const [values, setValues] = useState({
        q: filters.q ?? '',
        type: filters.type ?? '',
        building: filters.building ?? '',
        capacity: filters.capacity ?? '',
    });

    const applyFilters = (event) => {
        event.preventDefault();

        router.get(route('facilities.index'), values, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const resetFilters = () => {
        setValues({ q: '', type: '', building: '', capacity: '' });
        router.get(route('facilities.index'), {}, { replace: true });
    };

    return (
        <AppLayout title="Katalog Fasilitas">
            <Head title="Katalog Fasilitas" />

            <section className="rounded-2xl bg-[#1D4ED8] px-5 py-8 text-white sm:px-8">
                <p className="text-xs font-semibold uppercase tracking-widest text-blue-200">
                    Katalog
                </p>
                <h1 className="mt-1 text-2xl font-bold sm:text-3xl">
                    Cari ruangan dan fasilitas kampus
                </h1>
                <p className="mt-2 max-w-2xl text-sm text-blue-100">
                    Lihat kapasitas, jam operasional, dan aturan pemakaian
                    sebelum mengajukan reservasi.
                </p>
            </section>

            <form
                onSubmit={applyFilters}
                className="mt-5 grid gap-3 rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm sm:grid-cols-5"
            >
                <div className="sm:col-span-2">
                    <label
                        htmlFor="catalog-q"
                        className="block text-xs font-semibold text-[#475569]"
                    >
                        Cari fasilitas
                    </label>
                    <input
                        id="catalog-q"
                        type="search"
                        value={values.q}
                        onChange={(event) =>
                            setValues({ ...values, q: event.target.value })
                        }
                        placeholder="Nama, kode, atau deskripsi"
                        className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                    />
                </div>

                <div>
                    <label
                        htmlFor="catalog-type"
                        className="block text-xs font-semibold text-[#475569]"
                    >
                        Tipe
                    </label>
                    <select
                        id="catalog-type"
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
                        htmlFor="catalog-building"
                        className="block text-xs font-semibold text-[#475569]"
                    >
                        Gedung
                    </label>
                    <select
                        id="catalog-building"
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
                                {building.code} — {building.name}
                            </option>
                        ))}
                    </select>
                </div>

                <div>
                    <label
                        htmlFor="catalog-capacity"
                        className="block text-xs font-semibold text-[#475569]"
                    >
                        Kapasitas minimal
                    </label>
                    <input
                        id="catalog-capacity"
                        type="number"
                        min={1}
                        value={values.capacity}
                        onChange={(event) =>
                            setValues({
                                ...values,
                                capacity: event.target.value,
                            })
                        }
                        placeholder="mis. 30"
                        className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                    />
                </div>

                <div className="flex items-center gap-2 sm:col-span-5">
                    <button
                        type="submit"
                        className="rounded-lg bg-[#0F172A] px-4 py-2 text-sm font-medium text-white hover:bg-slate-800"
                    >
                        Cari fasilitas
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
                <div className="mt-6 rounded-2xl border border-dashed border-[#E2E8F0] bg-white p-8 text-center">
                    <p className="text-base font-semibold text-[#0F172A]">
                        Fasilitas tidak ditemukan
                    </p>
                    <p className="mt-1 text-sm text-[#475569]">
                        Coba kata kunci lain atau reset filter untuk melihat
                        semua fasilitas aktif.
                    </p>
                    <button
                        type="button"
                        onClick={resetFilters}
                        className="mt-4 rounded-lg bg-[#1D4ED8] px-4 py-2 text-sm font-medium text-white hover:bg-[#1E40AF]"
                    >
                        Lihat semua fasilitas
                    </button>
                </div>
            ) : (
                <>
                    <ul className="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {facilities.data.map((facility) => (
                            <li
                                key={facility.id}
                                className="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-sm transition hover:shadow-md"
                            >
                                <Link
                                    href={route('facilities.show', facility.id)}
                                    className="block"
                                >
                                    {facility.cover_url ? (
                                        <img
                                            src={facility.cover_url}
                                            alt={`Foto ${facility.name}`}
                                            className="h-40 w-full object-cover"
                                        />
                                    ) : (
                                        <div className="flex h-40 w-full items-center justify-center bg-gradient-to-br from-[#1D4ED8] to-[#0EA5E9] text-lg font-bold text-white">
                                            {facility.code}
                                        </div>
                                    )}
                                </Link>
                                <div className="p-4">
                                    <p className="text-xs font-semibold uppercase tracking-wide text-[#1D4ED8]">
                                        {facility.type?.name ?? 'Fasilitas'}
                                    </p>
                                    <h2 className="mt-1 text-base font-bold text-[#0F172A]">
                                        <Link
                                            href={route(
                                                'facilities.show',
                                                facility.id,
                                            )}
                                            className="hover:text-[#1D4ED8]"
                                        >
                                            {facility.name}
                                        </Link>
                                    </h2>
                                    <p className="mt-1 text-xs text-[#475569]">
                                        {facility.building?.name ?? '—'}
                                    </p>
                                    {facility.description && (
                                        <p className="mt-2 line-clamp-2 text-sm text-[#475569]">
                                            {facility.description}
                                        </p>
                                    )}
                                    <div className="mt-3 flex items-center justify-between">
                                        <span className="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-[#475569]">
                                            {facility.capacity} orang
                                        </span>
                                        <Link
                                            href={route(
                                                'facilities.show',
                                                facility.id,
                                            )}
                                            className="text-sm font-semibold text-[#1D4ED8] hover:text-[#1E40AF]"
                                        >
                                            Lihat detail →
                                        </Link>
                                    </div>
                                </div>
                            </li>
                        ))}
                    </ul>

                    {facilities.links.length > 3 && (
                        <nav
                            aria-label="Pagination katalog"
                            className="mt-6 flex flex-wrap items-center gap-1"
                        >
                            {facilities.links.map((link, index) =>
                                link.url ? (
                                    <Link
                                        key={index}
                                        href={link.url}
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
        </AppLayout>
    );
}
