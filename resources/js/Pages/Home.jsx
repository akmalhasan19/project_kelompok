import { renderAppLayout } from '@/Layouts/AppLayout';
import { CATALOG_SWR } from '@/lib/navigationCache';
import { Head, Link, router } from '@inertiajs/react';
import { useMemo, useRef, useState } from 'react';

const SHORT_DATE_FORMATTER = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});

function formatShortDate(isoDate) {
    if (!isoDate) {
        return 'Pilih Tanggal';
    }
    const parts = isoDate.split('-').map(Number);
    if (parts.length !== 3 || parts.some(Number.isNaN)) {
        return isoDate;
    }
    const date = new Date(parts[0], parts[1] - 1, parts[2]);
    return SHORT_DATE_FORMATTER.format(date);
}

function TypeIcon({ slug = '', className = 'h-4 w-4' }) {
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

export default function Home({
    facilities = [],
    types = [],
    canteens = [],
}) {
    const [searchMode, setSearchMode] = useState('ruangan');
    const [query, setQuery] = useState('');
    const [capacity, setCapacity] = useState('');
    const [date, setDate] = useState('');
    const [activeType, setActiveType] = useState('');
    const [sortBy, setSortBy] = useState('capacity_desc');
    const dateInputRef = useRef(null);

    const handleSearchSubmit = (event) => {
        event.preventDefault();

        if (searchMode === 'kantin') {
            router.get(route('canteens.index'));
            return;
        }

        const params = {};
        if (query.trim()) {
            params.q = query.trim();
        }
        if (capacity) {
            params.capacity = capacity;
        }
        if (activeType) {
            params.type = activeType;
        }

        router.get(route('facilities.index'), params);
    };

    const visibleFacilities = useMemo(() => {
        const filtered = facilities.filter((facility) => {
            if (activeType && facility.type?.slug !== activeType) {
                return false;
            }
            if (capacity && Number(facility.capacity) < Number(capacity)) {
                return false;
            }
            if (query.trim()) {
                const needle = query.trim().toLowerCase();
                const haystack = [
                    facility.name,
                    facility.code,
                    facility.building?.name,
                    facility.type?.name,
                ]
                    .filter(Boolean)
                    .join(' ')
                    .toLowerCase();
                if (!haystack.includes(needle)) {
                    return false;
                }
            }
            return true;
        });

        const sorted = [...filtered].sort((a, b) => {
            if (sortBy === 'capacity_asc') {
                return Number(a.capacity) - Number(b.capacity);
            }
            if (sortBy === 'name_asc') {
                return (a.name ?? '').localeCompare(b.name ?? '', 'id');
            }
            return Number(b.capacity) - Number(a.capacity);
        });

        return sorted.slice(0, 6);
    }, [facilities, activeType, capacity, query, sortBy]);

    const featuredCanteens = canteens.slice(0, 2);

    return (
        <>
            <Head title="Beranda" />

            {/* Hero Section + Floating Search Bar */}
            <section className="relative overflow-hidden rounded-3xl border border-[#DBEAFE]/80 bg-gradient-to-br from-[#EFF6FF] via-[#F8FAFC] to-[#DBEAFE]/60 px-5 py-8 shadow-[0_2px_12px_rgba(29,78,216,0.05)] sm:px-8 sm:py-10 lg:px-10">
                {/* Decorative campus architectural motif on desktop */}
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute -right-10 -top-10 hidden h-72 w-96 opacity-25 lg:block"
                >
                    <svg
                        viewBox="0 0 400 280"
                        fill="none"
                        className="h-full w-full"
                    >
                        <rect
                            x="60"
                            y="50"
                            width="280"
                            height="180"
                            rx="18"
                            fill="#1D4ED8"
                            fillOpacity="0.16"
                        />
                        <rect
                            x="95"
                            y="82"
                            width="48"
                            height="36"
                            rx="6"
                            fill="#1D4ED8"
                            fillOpacity="0.28"
                        />
                        <rect
                            x="160"
                            y="82"
                            width="48"
                            height="36"
                            rx="6"
                            fill="#1D4ED8"
                            fillOpacity="0.28"
                        />
                        <rect
                            x="225"
                            y="82"
                            width="48"
                            height="36"
                            rx="6"
                            fill="#1D4ED8"
                            fillOpacity="0.28"
                        />
                        <rect
                            x="95"
                            y="134"
                            width="48"
                            height="36"
                            rx="6"
                            fill="#1D4ED8"
                            fillOpacity="0.22"
                        />
                        <rect
                            x="160"
                            y="134"
                            width="48"
                            height="36"
                            rx="6"
                            fill="#1D4ED8"
                            fillOpacity="0.22"
                        />
                        <rect
                            x="225"
                            y="134"
                            width="48"
                            height="36"
                            rx="6"
                            fill="#1D4ED8"
                            fillOpacity="0.22"
                        />
                        <circle
                            cx="320"
                            cy="210"
                            r="42"
                            fill="#0F766E"
                            fillOpacity="0.18"
                        />
                    </svg>
                </div>

                <div className="relative z-10 max-w-3xl">
                    <h1 className="text-3xl font-extrabold leading-[1.15] tracking-tight text-[#0F172A] sm:text-4xl lg:text-[42px]">
                        Booking Ruangan &amp;
                        <br className="hidden sm:block" /> Meja Kantin Kampus{' '}
                        <span className="text-[#1D4ED8]">Tanpa Ribet.</span>
                    </h1>
                    <p className="mt-3 max-w-2xl text-sm leading-relaxed text-[#475569] sm:text-base">
                        Cek ketersediaan real-time, pilih meja di denah kantin,
                        dan ajukan ruangan dalam hitungan detik.
                    </p>
                </div>

                {/* Floating Pill Search Bar */}
                <form
                    onSubmit={handleSearchSubmit}
                    className="relative z-10 mt-6 flex flex-col gap-2 rounded-2xl border border-[#E2E8F0] bg-white p-2 shadow-[0_10px_28px_rgba(15,23,42,0.08)] lg:flex-row lg:items-center"
                >
                    {/* Segmented Mode Toggle */}
                    <div
                        role="tablist"
                        aria-label="Jenis pencarian"
                        className="relative grid shrink-0 grid-cols-2 rounded-xl bg-[#F1F5F9] p-1"
                    >
                        <span
                            aria-hidden="true"
                            className={`pointer-events-none absolute bottom-1 left-1 top-1 w-[calc((100%-0.5rem)/2)] rounded-lg shadow-sm transition-[transform,background-color] duration-300 ease-in-out motion-reduce:transition-none ${
                                searchMode === 'kantin'
                                    ? 'translate-x-full bg-[#0F766E]'
                                    : 'translate-x-0 bg-[#1D4ED8]'
                            }`}
                        />
                        <button
                            type="button"
                            role="tab"
                            aria-selected={searchMode === 'ruangan'}
                            onClick={() => setSearchMode('ruangan')}
                            className={`relative z-10 inline-flex items-center justify-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold transition-colors duration-300 ease-in-out motion-reduce:transition-none ${
                                searchMode === 'ruangan'
                                    ? 'text-white'
                                    : 'text-[#475569] hover:text-[#0F172A]'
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
                                <path d="M3 21h18" />
                                <path d="M5 21V7l8-4v18" />
                                <path d="M19 21V11l-6-4" />
                            </svg>
                            <span>Ruangan</span>
                        </button>
                        <button
                            type="button"
                            role="tab"
                            aria-selected={searchMode === 'kantin'}
                            onClick={() => setSearchMode('kantin')}
                            className={`relative z-10 inline-flex items-center justify-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold transition-colors duration-300 ease-in-out motion-reduce:transition-none ${
                                searchMode === 'kantin'
                                    ? 'text-white'
                                    : 'text-[#475569] hover:text-[#0F172A]'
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
                                <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2" />
                                <path d="M7 2v20" />
                                <path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7" />
                            </svg>
                            <span>Kantin</span>
                        </button>
                    </div>

                    {/* Search Keyword Input */}
                    <div className="flex min-w-0 flex-1 items-center gap-2 rounded-xl px-3 py-1.5 lg:border-l lg:border-[#E2E8F0] lg:rounded-none">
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
                        <label htmlFor="home-search-q" className="sr-only">
                            Cari ruangan atau gedung
                        </label>
                        <input
                            id="home-search-q"
                            type="search"
                            value={query}
                            onChange={(e) => setQuery(e.target.value)}
                            placeholder={
                                searchMode === 'ruangan'
                                    ? 'Cari nama ruangan atau gedung...'
                                    : 'Cari nama kantin atau lokasi...'
                            }
                            className="w-full min-w-0 border-0 bg-transparent p-0 text-base text-[#0F172A] placeholder:text-[#94A3B8] focus:outline-none focus:ring-0 sm:text-sm"
                        />
                    </div>

                    {/* Capacity Select & Date Picker */}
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
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                            </svg>
                            <label
                                htmlFor="home-capacity"
                                className="sr-only"
                            >
                                Kapasitas minimal
                            </label>
                            <select
                                id="home-capacity"
                                value={capacity}
                                onChange={(e) => setCapacity(e.target.value)}
                                className="w-full min-w-0 appearance-none border-0 bg-transparent py-0 pl-0 pr-6 text-base font-semibold text-[#334155] focus:outline-none focus:ring-0 sm:text-xs"
                            >
                                <option value="">Kapasitas</option>
                                <option value="10">≥ 10 Orang</option>
                                <option value="20">≥ 20 Orang</option>
                                <option value="40">≥ 40 Orang</option>
                                <option value="100">≥ 100 Orang</option>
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

                        <div
                            onClick={() => {
                                if (dateInputRef.current?.showPicker) {
                                    dateInputRef.current.showPicker();
                                } else {
                                    dateInputRef.current?.focus();
                                }
                            }}
                            className="relative flex min-w-0 cursor-pointer items-center justify-between gap-2 rounded-xl border border-[#E2E8F0] px-2.5 py-2 sm:px-3 lg:min-w-[146px] lg:rounded-none lg:border-0 lg:border-l lg:border-[#E2E8F0]"
                        >
                            <div className="flex min-w-0 flex-1 items-center gap-1.5">
                                <svg
                                    aria-hidden="true"
                                    className="h-4 w-4 shrink-0 text-[#64748B]"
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
                                    <path d="M16 2v4" />
                                    <path d="M8 2v4" />
                                    <path d="M3 10h18" />
                                </svg>
                                <span className="truncate text-[11px] font-semibold text-[#334155] sm:text-xs">
                                    {formatShortDate(date)}
                                </span>
                            </div>
                            <svg
                                aria-hidden="true"
                                className="h-3.5 w-3.5 shrink-0 text-[#64748B]"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2"
                            >
                                <path d="M6 9l6 6 6-6" />
                            </svg>
                            <label htmlFor="home-date" className="sr-only">
                                Pilih Tanggal
                            </label>
                            <input
                                ref={dateInputRef}
                                id="home-date"
                                type="date"
                                value={date}
                                onChange={(e) => setDate(e.target.value)}
                                className="absolute inset-0 h-full w-full cursor-pointer opacity-0"
                            />
                        </div>
                    </div>

                    {/* Submit CTA */}
                    <button
                        type="submit"
                        className={`inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl px-5 py-2.5 text-sm font-bold text-white shadow-sm transition ${
                            searchMode === 'kantin'
                                ? 'bg-[#0F766E] hover:bg-[#115E59]'
                                : 'bg-[#1D4ED8] hover:bg-[#1E40AF]'
                        }`}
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
                </form>
            </section>

            {/* Category Pills & Sort Row */}
            <section className="mt-6 flex flex-wrap items-center justify-between gap-3">
                <div className="flex min-w-0 flex-1 items-center gap-2 overflow-x-auto pb-1">
                    <button
                        type="button"
                        onClick={() => setActiveType('')}
                        aria-pressed={activeType === ''}
                        className={`inline-flex shrink-0 items-center gap-1.5 rounded-full border px-4 py-2 text-xs font-bold transition ${
                            activeType === ''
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
                        const isSelected = activeType === type.slug;
                        return (
                            <button
                                key={type.id}
                                type="button"
                                onClick={() =>
                                    setActiveType(isSelected ? '' : type.slug)
                                }
                                aria-pressed={isSelected}
                                className={`inline-flex shrink-0 items-center gap-1.5 rounded-full border px-4 py-2 text-xs font-semibold transition ${
                                    isSelected
                                        ? 'border-[#1D4ED8] bg-[#1D4ED8] text-white shadow-sm'
                                        : 'border-[#E2E8F0] bg-white text-[#334155] hover:border-[#93C5FD] hover:text-[#1D4ED8]'
                                }`}
                            >
                                <TypeIcon
                                    slug={type.slug}
                                    className="h-3.5 w-3.5"
                                />
                                <span>{type.name}</span>
                            </button>
                        );
                    })}
                </div>

                {/* Sort Select Pill */}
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
                    <label htmlFor="home-sort" className="sr-only">
                        Urutkan ruangan
                    </label>
                    <select
                        id="home-sort"
                        value={sortBy}
                        onChange={(e) => setSortBy(e.target.value)}
                        className="w-full min-w-0 appearance-none border-0 bg-transparent py-0.5 pl-0 pr-5 text-base font-semibold text-[#0F172A] focus:outline-none focus:ring-0 sm:w-auto sm:text-xs"
                    >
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

            {/* 3-Column Facility Card Grid */}
            <section className="mt-5">
                {visibleFacilities.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-[#CBD5E1] bg-white p-10 text-center">
                        <p className="text-base font-bold text-[#0F172A]">
                            Ruangan tidak ditemukan
                        </p>
                        <p className="mt-1 text-sm text-[#64748B]">
                            Coba ubah filter kategori atau kata kunci pencarian
                            untuk melihat fasilitas lainnya.
                        </p>
                        <button
                            type="button"
                            onClick={() => {
                                setQuery('');
                                setCapacity('');
                                setActiveType('');
                            }}
                            className="mt-4 rounded-xl bg-[#1D4ED8] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#1E40AF]"
                        >
                            Reset Filter
                        </button>
                    </div>
                ) : (
                    <>
                        <ul className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            {visibleFacilities.map((facility) => (
                                <li
                                    key={facility.id}
                                    className="cv-card group flex flex-col overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-[0_1px_3px_rgba(15,23,42,0.04)] transition-[transform,box-shadow] duration-200 hover:-translate-y-0.5 hover:shadow-tokenMd"
                                >
                                    <Link
                                        href={route(
                                            'facilities.show',
                                            facility.id,
                                        )}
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

                                        {/* Floating Top-Left Building Pill */}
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

                                        {/* Floating Top-Right Available Pill */}
                                        <span className="absolute right-3 top-3 inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full bg-[#ECFDF5]/95 px-2.5 py-1 text-[11px] font-bold text-[#047857] shadow-sm">
                                            <span className="h-1.5 w-1.5 rounded-full bg-[#10B981]" />
                                            Tersedia
                                        </span>
                                    </Link>

                                    <div className="flex flex-1 flex-col p-4 sm:p-5">
                                        <div>
                                            <span className="inline-flex rounded-md bg-[#EFF6FF] px-2.5 py-0.5 text-[11px] font-bold text-[#1D4ED8]">
                                                {facility.type?.name ??
                                                    'Fasilitas'}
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
                                                    <circle
                                                        cx="9"
                                                        cy="7"
                                                        r="4"
                                                    />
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
                                                    <circle
                                                        cx="12"
                                                        cy="12"
                                                        r="9"
                                                    />
                                                    <polyline points="12 7 12 12 15 15" />
                                                </svg>
                                                {facility.code}
                                            </span>
                                        </div>

                                        <div className="mt-auto pt-4">
                                            <Link
                                                href={route(
                                                    'facilities.show',
                                                    facility.id,
                                                )}
                                                prefetch
                                                cacheFor={CATALOG_SWR}
                                                className="inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-[#93C5FD] bg-white px-4 py-2.5 text-xs font-bold text-[#1D4ED8] transition-colors hover:border-[#1D4ED8] hover:bg-[#1D4ED8] hover:text-white"
                                            >
                                                <span>Cek Jadwal</span>
                                                <span aria-hidden="true">→</span>
                                            </Link>
                                        </div>
                                    </div>
                                </li>
                            ))}
                        </ul>

                        <div className="mt-4 flex justify-end">
                            <Link
                                href={route('facilities.index')}
                                prefetch
                                cacheFor={CATALOG_SWR}
                                className="inline-flex items-center gap-1 text-xs font-bold text-[#1D4ED8] transition-colors hover:text-[#1E40AF]"
                            >
                                <span>Lihat semua katalog ruangan</span>
                                <span aria-hidden="true">→</span>
                            </Link>
                        </div>
                    </>
                )}
            </section>

            {/* Bottom Highlight Banner: Kantin Kampus (Auto-Approve) */}
            <section className="mt-6 rounded-2xl border border-[#CCFBF1] bg-[#F0FDFA] p-5 shadow-[0_1px_3px_rgba(15,118,110,0.06)]">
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

                    {/* Featured Canteens */}
                    <div className="grid gap-3 border-t border-[#99F6E4]/60 pt-4 sm:grid-cols-2 lg:border-l lg:border-t-0 lg:pl-5 lg:pt-0">
                        {featuredCanteens.length > 0 ? (
                            featuredCanteens.map((canteen) => (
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
                                        {canteen.location && (
                                            <p className="mt-0.5 truncate text-[11px] text-[#64748B]">
                                                {canteen.location}
                                            </p>
                                        )}
                                    </div>
                                </Link>
                            ))
                        ) : (
                            <div className="col-span-2 rounded-xl border border-dashed border-[#99F6E4] bg-white/70 p-4 text-center text-xs text-[#475569]">
                                Belum ada kantin aktif saat ini.
                            </div>
                        )}
                    </div>
                </div>
            </section>
        </>
    );
}

Home.layout = renderAppLayout;
