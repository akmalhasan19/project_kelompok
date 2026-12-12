import { renderAppLayout } from '@/Layouts/AppLayout';
import { CATALOG_SWR } from '@/lib/navigationCache';
import { Head, Link, router } from '@inertiajs/react';
import { useMemo, useState } from 'react';

const LONG_DATE_FORMATTER = new Intl.DateTimeFormat('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

function paginationLabel(label) {
    return label
        .replace('&laquo;', '«')
        .replace('&raquo;', '»')
        .replace('Previous', 'Sebelumnya')
        .replace('Next', 'Berikutnya');
}

function TypeIcon({ slug = '', className = 'h-3.5 w-3.5' }) {
    const key = slug.toLowerCase();
    if (key.includes('lab')) {
        return (
            <svg
                aria-hidden="true"
                className={className}
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="2"
                strokeLinecap="round"
                strokeLinejoin="round"
            >
                <rect x="2" y="4" width="20" height="14" rx="2" />
                <path d="M8 20h8" />
                <path d="M12 18v2" />
            </svg>
        );
    }
    if (key.includes('rapat') || key.includes('meeting') || key.includes('seminar')) {
        return (
            <svg
                aria-hidden="true"
                className={className}
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="2"
                strokeLinecap="round"
                strokeLinejoin="round"
            >
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                <circle cx="9" cy="7" r="4" />
                <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
            </svg>
        );
    }
    if (key.includes('aula') || key.includes('auditorium')) {
        return (
            <svg
                aria-hidden="true"
                className={className}
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="2"
                strokeLinecap="round"
                strokeLinejoin="round"
            >
                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
            </svg>
        );
    }
    return (
        <svg
            aria-hidden="true"
            className={className}
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
        >
            <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
            <path d="M6 12v5c3 3 9 3 12 0v-5" />
        </svg>
    );
}

function formatIndonesianDate(isoDate) {
    const parts = (isoDate ?? '').split('-').map(Number);
    if (parts.length !== 3 || parts.some(Number.isNaN)) {
        return isoDate ?? '';
    }
    const [year, month, day] = parts;
    return LONG_DATE_FORMATTER.format(new Date(year, month - 1, day));
}

export default function FacilityCatalog({
    facilities,
    filters,
    buildings = [],
    types = [],
    amenityOptions = [],
    canteens = [],
    availability = null,
}) {
    const [values, setValues] = useState({
        q: filters.q ?? '',
        type: filters.type ?? '',
        building: filters.building ?? '',
        capacity: filters.capacity ?? '',
        amenities: Array.isArray(filters.amenities) ? filters.amenities : [],
        date: filters.date ?? '',
        starts_at: filters.starts_at ?? '',
        ends_at: filters.ends_at ?? '',
        participants: filters.participants ?? '',
    });
    const isSearchMode = Boolean(availability && !availability.invalid);
    const isInvalidWindow = Boolean(availability?.invalid);
    const [sortBy, setSortBy] = useState('default');

    const submitFilters = (nextValues) => {
        router.get(route('facilities.index'), nextValues, {
            only: ['facilities', 'filters', 'availability'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const applyFilters = (event) => {
        event.preventDefault();
        submitFilters(values);
    };

    const handleTypePill = (slug) => {
        const nextValues = {
            ...values,
            type: values.type === slug ? '' : slug,
        };
        setValues(nextValues);
        submitFilters(nextValues);
    };

    const handleAmenityChip = (amenityValue) => {
        const current = values.amenities ?? [];
        const exists = current.includes(amenityValue);
        const nextValues = {
            ...values,
            amenities: exists
                ? current.filter((item) => item !== amenityValue)
                : [...current, amenityValue],
        };
        setValues(nextValues);
        submitFilters(nextValues);
    };

    const resetFilters = () => {
        const empty = {
            q: '',
            type: '',
            building: '',
            capacity: '',
            amenities: [],
            date: '',
            starts_at: '',
            ends_at: '',
            participants: '',
        };
        setValues(empty);
        setSortBy('default');
        router.get(
            route('facilities.index'),
            {},
            {
                only: ['facilities', 'filters', 'availability'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const hasActiveFilters = Boolean(
        values.q ||
            values.type ||
            values.building ||
            values.capacity ||
            (values.amenities?.length ?? 0) > 0 ||
            values.date ||
            values.starts_at ||
            values.ends_at ||
            values.participants,
    );

    const sortedItems = useMemo(() => {
        const items = facilities?.data ?? [];
        if (sortBy === 'capacity_desc') {
            return [...items].sort(
                (a, b) => Number(b.capacity) - Number(a.capacity),
            );
        }
        if (sortBy === 'capacity_asc') {
            return [...items].sort(
                (a, b) => Number(a.capacity) - Number(b.capacity),
            );
        }
        if (sortBy === 'name_asc') {
            return [...items].sort((a, b) =>
                (a.name ?? '').localeCompare(b.name ?? '', 'id'),
            );
        }
        return items;
    }, [facilities?.data, sortBy]);

    const featuredCanteens = canteens.slice(0, 2);

    return (
        <>
            <Head title="Katalog Fasilitas" />

            {/* Hero Banner + Floating Filter Bar */}
            <section className="relative overflow-hidden rounded-3xl border border-[#DBEAFE]/80 bg-gradient-to-br from-[#EFF6FF] via-[#F8FAFC] to-[#DBEAFE]/60 px-5 py-7 shadow-[0_2px_12px_rgba(29,78,216,0.05)] sm:px-8 sm:py-9">
                <div className="max-w-3xl">
                    <h1 className="text-2xl font-extrabold tracking-tight text-[#0F172A] sm:text-4xl">
                        Katalog Ruangan &amp;{' '}
                        <span className="text-[#1D4ED8]">
                            Fasilitas Kampus.
                        </span>
                    </h1>
                    <p className="mt-2 max-w-2xl text-sm leading-relaxed text-[#475569] sm:text-base">
                        Temukan ruang kelas, laboratorium, ruang rapat, dan
                        auditorium. Cek kapasitas, jam operasional, dan jadwal
                        tersedia secara real-time.
                    </p>
                </div>

                <form
                    onSubmit={applyFilters}
                    className="mt-5 flex flex-col gap-2 rounded-2xl border border-[#E2E8F0] bg-white p-2 shadow-[0_10px_28px_rgba(15,23,42,0.08)] lg:flex-row lg:flex-wrap lg:items-center"
                >
                    {/* Segmented Mode Switcher */}
                    <div className="grid shrink-0 grid-cols-2 rounded-xl bg-[#F1F5F9] p-1">
                        <span className="inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#1D4ED8] px-3.5 py-2 text-xs font-bold text-white shadow-sm">
                            <svg
                                aria-hidden="true"
                                className="h-3.5 w-3.5"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2"
                            >
                                <path d="M3 21h18" />
                                <path d="M5 21V7l8-4v18" />
                                <path d="M19 21V11l-6-4" />
                            </svg>
                            <span>Ruangan</span>
                        </span>
                        <Link
                            href={route('canteens.index')}
                            prefetch
                            cacheFor={CATALOG_SWR}
                            className="inline-flex items-center justify-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold text-[#475569] transition-colors hover:text-[#0F172A]"
                        >
                            <svg
                                aria-hidden="true"
                                className="h-3.5 w-3.5"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2"
                            >
                                <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2" />
                                <path d="M7 2v20" />
                                <path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7" />
                            </svg>
                            <span>Kantin</span>
                        </Link>
                    </div>

                    {/* Search Keyword */}
                    <div className="flex min-w-0 flex-1 items-center gap-2 rounded-xl px-3 py-1.5 lg:rounded-none lg:border-l lg:border-[#E2E8F0]">
                        <svg
                            aria-hidden="true"
                            className="h-4 w-4 shrink-0 text-[#64748B]"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                        >
                            <circle cx="11" cy="11" r="8" />
                            <path d="m21 21-4.35-4.35" />
                        </svg>
                        <label htmlFor="catalog-q" className="sr-only">
                            Cari fasilitas
                        </label>
                        <input
                            id="catalog-q"
                            type="search"
                            value={values.q}
                            onChange={(event) =>
                                setValues({ ...values, q: event.target.value })
                            }
                            placeholder="Cari nama ruangan, kode, atau gedung..."
                            className="w-full min-w-0 border-0 bg-transparent p-0 text-base text-[#0F172A] placeholder:text-[#94A3B8] focus:outline-none focus:ring-0 sm:text-sm"
                        />
                    </div>

                    {/* Building & Capacity */}
                    <div className="grid grid-cols-2 gap-2 lg:flex lg:items-center lg:gap-0">
                        <div className="relative flex min-w-0 items-center gap-1.5 rounded-xl border border-[#E2E8F0] px-2.5 py-2 sm:px-3 lg:rounded-none lg:border-0 lg:border-l lg:border-[#E2E8F0]">
                            <svg
                                aria-hidden="true"
                                className="h-4 w-4 shrink-0 text-[#64748B]"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2"
                            >
                                <path d="M3 21h18" />
                                <path d="M5 21V7l8-4v18" />
                                <path d="M19 21V11l-6-4" />
                            </svg>
                            <label
                                htmlFor="catalog-building"
                                className="sr-only"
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
                                className="w-full min-w-0 appearance-none border-0 bg-transparent py-0 pl-0 pr-6 text-base font-semibold text-[#334155] focus:outline-none focus:ring-0 sm:text-xs"
                            >
                                <option value="">Semua Gedung</option>
                                {buildings.map((building) => (
                                    <option
                                        key={building.id}
                                        value={building.code}
                                    >
                                        {building.name}
                                    </option>
                                ))}
                            </select>
                            <svg
                                aria-hidden="true"
                                className="pointer-events-none absolute right-2.5 h-3.5 w-3.5 text-[#64748B]"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2"
                            >
                                <path d="M6 9l6 6 6-6" />
                            </svg>
                        </div>

                        <div className="relative flex min-w-0 items-center gap-1.5 rounded-xl border border-[#E2E8F0] px-2.5 py-2 sm:px-3 lg:rounded-none lg:border-0 lg:border-l lg:border-[#E2E8F0]">
                            <svg
                                aria-hidden="true"
                                className="h-4 w-4 shrink-0 text-[#64748B]"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2"
                            >
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                            </svg>
                            <label
                                htmlFor="catalog-capacity"
                                className="sr-only"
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
                                placeholder="Min. org"
                                className="w-full min-w-0 max-w-[96px] border-0 bg-transparent p-0 text-base font-semibold text-[#334155] placeholder:text-[#64748B] focus:outline-none focus:ring-0 sm:text-xs"
                            />
                        </div>
                    </div>

                    <div className="flex shrink-0 items-center gap-1.5">
                        {hasActiveFilters && (
                            <button
                                type="button"
                                onClick={resetFilters}
                                className="rounded-xl border border-[#E2E8F0] px-3 py-2.5 text-xs font-semibold text-[#475569] transition hover:bg-slate-50"
                            >
                                Reset
                            </button>
                        )}
                        <button
                            type="submit"
                            className="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-[#1D4ED8] px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-[#1E40AF] lg:flex-none"
                        >
                            <svg
                                aria-hidden="true"
                                className="h-4 w-4"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2.4"
                            >
                                <circle cx="11" cy="11" r="8" />
                                <path d="m21 21-4.35-4.35" />
                            </svg>
                            <span>Cari</span>
                        </button>
                    </div>

                    {/* Availability Window */}
                    <div className="grid w-full basis-full grid-cols-2 gap-2 border-t border-[#E2E8F0] pt-2 sm:grid-cols-4">
                        {[
                            {
                                id: 'catalog-date',
                                key: 'date',
                                label: 'Tanggal',
                                type: 'date',
                            },
                            {
                                id: 'catalog-starts-at',
                                key: 'starts_at',
                                label: 'Mulai',
                                type: 'time',
                            },
                            {
                                id: 'catalog-ends-at',
                                key: 'ends_at',
                                label: 'Selesai',
                                type: 'time',
                            },
                            {
                                id: 'catalog-participants',
                                key: 'participants',
                                label: 'Peserta',
                                type: 'number',
                                placeholder: 'Jumlah peserta',
                            },
                        ].map((field) => (
                            <div
                                key={field.id}
                                className="flex min-w-0 flex-col gap-0.5 rounded-xl border border-[#E2E8F0] px-3 py-1.5"
                            >
                                <label
                                    htmlFor={field.id}
                                    className="text-[11px] font-bold text-[#64748B]"
                                >
                                    {field.label}
                                </label>
                                <input
                                    id={field.id}
                                    type={field.type}
                                    min={field.type === 'number' ? 1 : undefined}
                                    value={values[field.key]}
                                    onChange={(event) =>
                                        setValues({
                                            ...values,
                                            [field.key]: event.target.value,
                                        })
                                    }
                                    placeholder={field.placeholder}
                                    className="w-full min-w-0 border-0 bg-transparent p-0 text-base font-semibold text-[#334155] placeholder:text-[#64748B] focus:outline-none focus:ring-0 sm:text-xs"
                                />
                            </div>
                        ))}
                    </div>

                    {amenityOptions.length > 0 && (
                        <div className="flex w-full basis-full flex-wrap items-center gap-1.5 border-t border-[#E2E8F0] pt-2">
                            <span className="mr-1 text-[11px] font-bold text-[#64748B]">
                                Perlengkapan:
                            </span>
                            {amenityOptions.map((option) => {
                                const isSelected = (
                                    values.amenities ?? []
                                ).includes(option.value);
                                return (
                                    <button
                                        key={option.value}
                                        type="button"
                                        onClick={() =>
                                            handleAmenityChip(option.value)
                                        }
                                        aria-pressed={isSelected}
                                        className={`inline-flex items-center rounded-full border px-2.5 py-1 text-[11px] font-semibold transition ${
                                            isSelected
                                                ? 'border-[#1D4ED8] bg-[#1D4ED8] text-white shadow-sm'
                                                : 'border-[#E2E8F0] bg-[#F8FAFC] text-[#334155] hover:border-[#93C5FD] hover:text-[#1D4ED8]'
                                        }`}
                                    >
                                        {option.label}
                                    </button>
                                );
                            })}
                        </div>
                    )}
                </form>
            </section>

            {/* Category Filter Pills & Sort */}
            <section className="mt-6 flex flex-wrap items-center justify-between gap-3">
                <div className="flex min-w-0 flex-1 items-center gap-2 overflow-x-auto pb-1">
                    <button
                        type="button"
                        onClick={() => handleTypePill('')}
                        aria-pressed={values.type === ''}
                        className={`inline-flex shrink-0 items-center gap-1.5 rounded-full border px-4 py-2 text-xs font-bold transition ${
                            values.type === ''
                                ? 'border-[#1D4ED8] bg-[#1D4ED8] text-white shadow-sm'
                                : 'border-[#E2E8F0] bg-white text-[#334155] hover:border-[#93C5FD] hover:text-[#1D4ED8]'
                        }`}
                    >
                        <svg
                            aria-hidden="true"
                            className="h-3.5 w-3.5"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                        >
                            <rect x="3" y="3" width="7" height="7" rx="1.5" />
                            <rect x="14" y="3" width="7" height="7" rx="1.5" />
                            <rect x="3" y="14" width="7" height="7" rx="1.5" />
                            <rect x="14" y="14" width="7" height="7" rx="1.5" />
                        </svg>
                        <span>Semua</span>
                    </button>

                    {types.map((type) => {
                        const isSelected = values.type === type.slug;
                        return (
                            <button
                                key={type.id}
                                type="button"
                                onClick={() => handleTypePill(type.slug)}
                                aria-pressed={isSelected}
                                className={`inline-flex shrink-0 items-center gap-1.5 rounded-full border px-4 py-2 text-xs font-semibold transition ${
                                    isSelected
                                        ? 'border-[#1D4ED8] bg-[#1D4ED8] text-white shadow-sm'
                                        : 'border-[#E2E8F0] bg-white text-[#334155] hover:border-[#93C5FD] hover:text-[#1D4ED8]'
                                }`}
                            >
                                <TypeIcon slug={type.slug} />
                                <span>{type.name}</span>
                            </button>
                        );
                    })}
                </div>

                <div className="relative flex w-full min-w-0 items-center rounded-full border border-[#E2E8F0] bg-white px-3.5 py-1.5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] sm:w-auto sm:shrink-0">
                    <svg
                        aria-hidden="true"
                        className="mr-1.5 h-3.5 w-3.5 text-[#475569]"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2"
                    >
                        <path d="M3 6h18" />
                        <path d="M7 12h10" />
                        <path d="M10 18h4" />
                    </svg>
                    <label htmlFor="catalog-sort" className="sr-only">
                        Urutkan fasilitas
                    </label>
                    <select
                        id="catalog-sort"
                        value={sortBy}
                        onChange={(e) => setSortBy(e.target.value)}
                        className="w-full min-w-0 appearance-none border-0 bg-transparent py-0.5 pl-0 pr-5 text-base font-semibold text-[#0F172A] focus:outline-none focus:ring-0 sm:w-auto sm:text-xs"
                    >
                        <option value="default">Urutan Default</option>
                        <option value="capacity_desc">
                            Kapasitas Terbesar
                        </option>
                        <option value="capacity_asc">
                            Kapasitas Terkecil
                        </option>
                        <option value="name_asc">Nama A–Z</option>
                    </select>
                    <svg
                        aria-hidden="true"
                        className="pointer-events-none absolute right-3 h-3.5 w-3.5 text-[#64748B]"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2"
                    >
                        <path d="M6 9l6 6 6-6" />
                    </svg>
                </div>
            </section>

            {isInvalidWindow && (
                <p
                    role="status"
                    className="mt-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-semibold text-amber-800"
                >
                    Lengkapi tanggal, jam mulai/selesai yang valid, dan jumlah
                    peserta untuk mencari ketersediaan.
                </p>
            )}

            {isSearchMode && (
                <p
                    role="status"
                    className="mt-6 rounded-xl border border-[#BFDBFE] bg-[#EFF6FF] px-4 py-3 text-xs font-semibold text-[#1E3A8A]"
                >
                    {availability.available_count} dari{' '}
                    {availability.total_candidates} ruangan tersedia ·{' '}
                    {formatIndonesianDate(availability.date)}{' '}
                    {availability.starts_at}–{availability.ends_at} WIB · untuk{' '}
                    {availability.participants} peserta
                </p>
            )}

            {/* Facility Grid */}
            {sortedItems.length === 0 ? (
                <div className="mt-6 rounded-2xl border border-dashed border-[#CBD5E1] bg-white p-10 text-center">
                    <p className="text-base font-bold text-[#0F172A]">
                        Fasilitas tidak ditemukan
                    </p>
                    <p className="mt-1 text-sm text-[#64748B]">
                        {isSearchMode
                            ? 'Tidak ada ruangan yang tersedia pada tanggal dan jam tersebut. Coba jam lain atau reset filter.'
                            : 'Coba kata kunci lain atau reset filter untuk melihat semua fasilitas aktif.'}
                    </p>
                    <button
                        type="button"
                        onClick={resetFilters}
                        className="mt-4 rounded-xl bg-[#1D4ED8] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#1E40AF]"
                    >
                        Lihat semua fasilitas
                    </button>
                </div>
            ) : (
                <>
                    <ul className="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {sortedItems.map((facility) => (
                            <li
                                key={facility.id}
                                className="cv-card group flex flex-col overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-[0_1px_3px_rgba(15,23,42,0.04)] transition-[transform,box-shadow] duration-200 hover:-translate-y-0.5 hover:shadow-tokenMd"
                            >
                                <Link
                                    href={route('facilities.show', facility.id)}
                                    prefetch
                                    cacheFor={CATALOG_SWR}
                                    className="relative block h-48 w-full overflow-hidden bg-slate-100"
                                >
                                    {facility.cover_url ? (
                                        <img
                                            src={facility.cover_url}
                                            alt={`Foto ${facility.name}`}
                                            loading="lazy"
                                            decoding="async"
                                            className="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]"
                                        />
                                    ) : (
                                        <div className="flex h-full w-full flex-col items-center justify-center bg-gradient-to-br from-[#1E3A8A] via-[#1D4ED8] to-[#3B82F6] text-white">
                                            <span className="text-xl font-extrabold tracking-tight">
                                                {facility.code}
                                            </span>
                                            <span className="mt-0.5 text-xs text-blue-100">
                                                {facility.type?.name ??
                                                    'Ruangan Kampus'}
                                            </span>
                                        </div>
                                    )}

                                    {facility.building?.name && (
                                        <span className="absolute left-3 top-3 inline-flex max-w-[58%] items-center gap-1 rounded-full bg-white/95 px-2.5 py-1 text-[11px] font-bold text-[#0F172A] shadow-sm">
                                            <svg
                                                aria-hidden="true"
                                                className="h-3 w-3 shrink-0 text-[#475569]"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                strokeWidth="2"
                                            >
                                                <path d="M3 21h18" />
                                                <path d="M5 21V7l8-4v18" />
                                                <path d="M19 21V11l-6-4" />
                                            </svg>
                                            <span className="truncate">
                                                {facility.building.name}
                                            </span>
                                        </span>
                                    )}

                                    <span
                                        title={
                                            isSearchMode
                                                ? 'Tersedia pada jam ini'
                                                : undefined
                                        }
                                        className="absolute right-3 top-3 inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full bg-[#ECFDF5]/95 px-2.5 py-1 text-[11px] font-bold text-[#047857] shadow-sm"
                                    >
                                        <span className="h-1.5 w-1.5 rounded-full bg-[#10B981]" />
                                        Tersedia
                                    </span>
                                </Link>

                                <div className="flex flex-1 flex-col p-4 sm:p-5">
                                    <div>
                                        <span className="inline-flex rounded-md bg-[#EFF6FF] px-2.5 py-0.5 text-[11px] font-bold text-[#1D4ED8]">
                                            {facility.type?.name ?? 'Fasilitas'}
                                        </span>
                                    </div>

                                    <h2 className="mt-2 text-lg font-extrabold tracking-tight text-[#0F172A]">
                                        <Link
                                            href={route(
                                                'facilities.show',
                                                facility.id,
                                            )}
                                            prefetch
                                            cacheFor={CATALOG_SWR}
                                            className="transition hover:text-[#1D4ED8]"
                                        >
                                            {facility.name}
                                        </Link>
                                    </h2>

                                    <div className="mt-2.5 flex flex-wrap items-center gap-x-3.5 gap-y-1.5 text-xs font-medium text-[#475569]">
                                        <span className="inline-flex items-center gap-1">
                                            <svg
                                                aria-hidden="true"
                                                className="h-3.5 w-3.5 text-[#64748B]"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                strokeWidth="2"
                                            >
                                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                                <circle cx="9" cy="7" r="4" />
                                            </svg>
                                            {facility.capacity} Orang
                                        </span>
                                        <span className="inline-flex items-center gap-1">
                                            <svg
                                                aria-hidden="true"
                                                className="h-3.5 w-3.5 text-[#64748B]"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                strokeWidth="2"
                                            >
                                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                                                <path d="m9 12 2 2 4-4" />
                                            </svg>
                                            {facility.requires_approval
                                                ? 'Perlu Approval'
                                                : 'Tersedia Langsung'}
                                        </span>
                                        <span className="inline-flex items-center gap-1">
                                            <svg
                                                aria-hidden="true"
                                                className="h-3.5 w-3.5 text-[#64748B]"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                strokeWidth="2"
                                            >
                                                <circle cx="12" cy="12" r="9" />
                                                <polyline points="12 7 12 12 15 15" />
                                            </svg>
                                            {facility.code}
                                        </span>
                                    </div>

                                    {facility.amenities?.length > 0 && (
                                        <div className="mt-2.5 flex flex-wrap items-center gap-1.5">
                                            {facility.amenities
                                                .slice(0, 3)
                                                .map((amenity) => (
                                                    <span
                                                        key={amenity.value}
                                                        className="inline-flex items-center rounded-md border border-[#E2E8F0] bg-[#F8FAFC] px-2 py-0.5 text-[11px] font-medium text-[#334155]"
                                                    >
                                                        {amenity.label}
                                                    </span>
                                                ))}
                                            {facility.amenities.length > 3 && (
                                                <span className="inline-flex items-center rounded-md bg-[#EFF6FF] px-2 py-0.5 text-[11px] font-semibold text-[#1D4ED8]">
                                                    +
                                                    {facility.amenities.length -
                                                        3}
                                                </span>
                                            )}
                                        </div>
                                    )}

                                    <div className="mt-auto pt-4">
                                        <Link
                                            href={
                                                isSearchMode
                                                    ? route('bookings.create', {
                                                          resource_type:
                                                              'interval',
                                                          facility_id:
                                                              facility.id,
                                                          date: availability.date,
                                                          starts_at:
                                                              availability.starts_at,
                                                          ends_at:
                                                              availability.ends_at,
                                                          participants:
                                                              availability.participants,
                                                      })
                                                    : route(
                                                          'facilities.show',
                                                          facility.id,
                                                      )
                                            }
                                            className="inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-[#93C5FD] bg-white px-4 py-2.5 text-xs font-bold text-[#1D4ED8] transition hover:border-[#1D4ED8] hover:bg-[#1D4ED8] hover:text-white"
                                        >
                                            <span>
                                                {isSearchMode
                                                    ? 'Booking Ruangan Ini'
                                                    : 'Cek Jadwal'}
                                            </span>
                                            <span aria-hidden="true">→</span>
                                        </Link>
                                    </div>
                                </div>
                            </li>
                        ))}
                    </ul>

                    {facilities.links.length > 3 && (
                        <nav
                            aria-label="Pagination katalog"
                            className="mt-6 flex flex-wrap items-center justify-center gap-1.5"
                        >
                            {facilities.links.map((link, index) =>
                                link.url ? (
                                    <Link
                                        key={index}
                                        href={link.url}
                                        only={[
                                            'facilities',
                                            'filters',
                                            'availability',
                                        ]}
                                        prefetch
                                        cacheFor={CATALOG_SWR}
                                        preserveState
                                        preserveScroll
                                        className={`rounded-xl border px-3.5 py-2 text-xs font-semibold transition ${
                                            link.active
                                                ? 'border-[#1D4ED8] bg-[#1D4ED8] text-white shadow-sm'
                                                : 'border-[#E2E8F0] bg-white text-[#0F172A] hover:border-[#93C5FD] hover:bg-blue-50/50'
                                        }`}
                                    >
                                        {paginationLabel(link.label)}
                                    </Link>
                                ) : (
                                    <span
                                        key={index}
                                        className="rounded-xl border border-[#E2E8F0] bg-slate-50 px-3.5 py-2 text-xs text-slate-400"
                                    >
                                        {paginationLabel(link.label)}
                                    </span>
                                ),
                            )}
                        </nav>
                    )}
                </>
            )}

            {/* Bottom Canteen Highlight Banner */}
            {featuredCanteens.length > 0 && (
                <section className="mt-8 rounded-2xl border border-[#CCFBF1] bg-[#F0FDFA] p-5 shadow-[0_1px_3px_rgba(15,118,110,0.06)]">
                    <div className="grid items-center gap-5 lg:grid-cols-[minmax(0,0.95fr)_minmax(0,1.45fr)]">
                        <div className="flex items-start gap-4">
                            <span
                                aria-hidden="true"
                                className="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-[#CCFBF1] text-[#0F766E]"
                            >
                                <svg
                                    className="h-6 w-6"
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
                            </span>
                            <div>
                                <h2 className="text-base font-extrabold text-[#0F172A]">
                                    Kantin Kampus (Auto-Approve)
                                </h2>
                                <p className="mt-0.5 text-xs leading-relaxed text-[#475569]">
                                    Pesan meja dengan cepat, langsung dapat
                                    konfirmasi!
                                </p>
                                <Link
                                    href={route('canteens.index')}
                                    prefetch
                                    cacheFor={CATALOG_SWR}
                                    className="mt-3 inline-flex items-center gap-1.5 rounded-full bg-[#0F766E] px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-[#115E59]"
                                >
                                    <span>Lihat Denah Kantin</span>
                                    <span aria-hidden="true">→</span>
                                </Link>
                            </div>
                        </div>

                        <div className="grid gap-3 border-t border-[#99F6E4]/60 pt-4 sm:grid-cols-2 lg:border-l lg:border-t-0 lg:pl-5 lg:pt-0">
                            {featuredCanteens.map((canteen) => (
                                <Link
                                    key={canteen.id}
                                    href={route('canteens.show', canteen.id)}
                                    prefetch
                                    cacheFor={CATALOG_SWR}
                                    className="group flex items-center gap-3.5 rounded-xl border border-[#E2E8F0] bg-white p-2.5 shadow-sm transition hover:border-[#0F766E]/50 hover:shadow-md"
                                >
                                    <div className="flex h-16 w-24 shrink-0 flex-col items-center justify-center rounded-lg bg-gradient-to-br from-[#0F766E] to-[#14B8A6] text-white">
                                        <svg
                                            aria-hidden="true"
                                            className="h-5 w-5 opacity-90"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            strokeWidth="2"
                                        >
                                            <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2" />
                                            <path d="M7 2v20" />
                                            <path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7" />
                                        </svg>
                                        <span className="mt-1 text-[10px] font-bold tracking-wide text-teal-100">
                                            {canteen.code}
                                        </span>
                                    </div>
                                    <div className="min-w-0">
                                        <p className="truncate text-sm font-bold text-[#0F172A] transition group-hover:text-[#0F766E]">
                                            {canteen.name}
                                        </p>
                                        <p className="mt-1 flex items-center gap-1.5 text-xs font-semibold text-[#0F766E]">
                                            <span className="h-2 w-2 shrink-0 rounded-full bg-[#10B981]" />
                                            <span className="truncate">
                                                {canteen.tables_count} meja
                                                aktif · {canteen.open_time}–
                                                {canteen.close_time}
                                            </span>
                                        </p>
                                    </div>
                                </Link>
                            ))}
                        </div>
                    </div>
                </section>
            )}
        </>
    );
}

FacilityCatalog.layout = renderAppLayout;
