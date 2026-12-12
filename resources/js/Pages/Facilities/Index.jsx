import EditorialShell from '@/Components/Landing/EditorialShell';
import {
    BottomEditorialBackdrop,
    HeadlineSwoosh,
    SpaceCategoryIcon,
} from '@/Components/Landing/LandingIllustrations';
import useEditorialTheme from '@/Hooks/useEditorialTheme';
import { CATALOG_SWR } from '@/lib/navigationCache';
import {
    formatAmenitySummary,
    resolveCategoryVariant,
    resolveFacilityPhoto,
} from '@/lib/spaceMedia';
import { Link, router } from '@inertiajs/react';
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
    if (
        key.includes('rapat') ||
        key.includes('meeting') ||
        key.includes('seminar')
    ) {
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
    const { isDark, toggleTheme } = useEditorialTheme();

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
    const totalFacilities = facilities?.total ?? sortedItems.length;

    const heroContent = (
        <div className="relative">
            <div className="max-w-[960px]">
                {/* Editorial Display Headline */}
                <h1
                    className={`font-display text-[32px] font-extrabold leading-[1.08] tracking-[-0.032em] sm:text-[44px] lg:text-[52px] ${
                        isDark ? 'text-white' : 'text-[#0B1739]'
                    }`}
                >
                    Katalog Ruangan
                    <br />
                    <span className="relative mr-3 inline-block text-[#2563EB]">
                        Ideal
                        <HeadlineSwoosh className="pointer-events-none absolute -bottom-1.5 left-0 h-[11px] w-full" />
                    </span>
                    untuk Agendamu
                </h1>

                {/* Editorial Subtitle */}
                <p
                    className={`mt-4 max-w-[560px] text-[14.5px] font-medium leading-[1.58] sm:text-[15.5px] ${
                        isDark ? 'text-slate-300' : 'text-[#334155]'
                    }`}
                >
                    Temukan ruang kelas, laboratorium, ruang rapat, hingga
                    auditorium kampus. Cek kapasitas, perlengkapan, dan jadwal
                    tersedia secara real-time.
                </p>

                {/* Floating Glassmorphic Search & Filter Pill Bar */}
                <form
                    onSubmit={applyFilters}
                    className={`mt-6 rounded-2xl border p-2.5 shadow-[0_20px_50px_rgba(15,23,42,0.11)] backdrop-blur-md ${
                        isDark
                            ? 'border-slate-700/80 bg-slate-900/95'
                            : 'border-white/95 bg-white/95'
                    }`}
                >
                    {/* Top Row: Switcher + Keyword + Building + Capacity + Submit */}
                    <div className="flex flex-col gap-2 lg:flex-row lg:items-center lg:gap-0">
                        {/* Segmented Mode Switcher */}
                        <div
                            className={`grid shrink-0 grid-cols-2 rounded-xl p-1 lg:mr-3 ${
                                isDark ? 'bg-slate-800' : 'bg-[#F1F5FD]'
                            }`}
                        >
                            <span className="inline-flex items-center justify-center gap-1.5 rounded-lg bg-gradient-to-r from-[#2563EB] to-[#1D4ED8] px-3.5 py-2 text-xs font-bold text-white shadow-sm">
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
                                className={`inline-flex items-center justify-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold transition-colors ${
                                    isDark
                                        ? 'text-slate-300 hover:text-white'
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
                            </Link>
                        </div>

                        {/* Field 1: Keyword */}
                        <div
                            className={`flex min-w-0 flex-1 items-center gap-3 rounded-xl px-2.5 py-1.5 lg:rounded-none lg:border-r lg:pr-4 ${
                                isDark
                                    ? 'lg:border-slate-700/80'
                                    : 'lg:border-slate-200/80'
                            }`}
                        >
                            <span
                                aria-hidden="true"
                                className={`inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl ${
                                    isDark
                                        ? 'bg-slate-800 text-blue-400'
                                        : 'bg-[#F1F5FD] text-[#1E3A8A]'
                                }`}
                            >
                                <svg
                                    className="h-4 w-4"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                >
                                    <circle cx="11" cy="11" r="8" />
                                    <path d="m21 21-4.35-4.35" />
                                </svg>
                            </span>
                            <div className="min-w-0 flex-1">
                                <label
                                    htmlFor="catalog-q"
                                    className={`block text-[11.5px] font-bold leading-tight ${
                                        isDark ? 'text-white' : 'text-[#0F172A]'
                                    }`}
                                >
                                    Cari ruangan
                                </label>
                                <input
                                    id="catalog-q"
                                    type="search"
                                    value={values.q}
                                    onChange={(event) =>
                                        setValues({
                                            ...values,
                                            q: event.target.value,
                                        })
                                    }
                                    placeholder="Nama ruangan, kode, gedung..."
                                    className={`mt-0.5 w-full min-w-0 border-0 bg-transparent p-0 text-[13px] font-medium focus:outline-none focus:ring-0 ${
                                        isDark
                                            ? 'text-slate-200 placeholder:text-slate-500'
                                            : 'text-[#334155] placeholder:text-[#94A3B8]'
                                    }`}
                                />
                            </div>
                        </div>

                        {/* Field 2 & 3: Building + Capacity */}
                        <div className="grid grid-cols-2 gap-2 lg:flex lg:items-center lg:gap-0">
                            <div
                                className={`relative flex min-w-0 items-center gap-2.5 rounded-xl border px-3 py-1.5 lg:w-[195px] lg:rounded-none lg:border-0 lg:border-r lg:px-4 ${
                                    isDark
                                        ? 'border-slate-700/80 lg:border-slate-700/80'
                                        : 'border-slate-200/80 lg:border-slate-200/80'
                                }`}
                            >
                                <svg
                                    aria-hidden="true"
                                    className={`h-4 w-4 shrink-0 ${
                                        isDark
                                            ? 'text-slate-300'
                                            : 'text-[#1E293B]'
                                    }`}
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="1.9"
                                >
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
                                    <circle cx="12" cy="10" r="3" />
                                </svg>
                                <div className="min-w-0 flex-1">
                                    <label
                                        htmlFor="catalog-building"
                                        className={`block text-[11.5px] font-bold leading-tight ${
                                            isDark
                                                ? 'text-white'
                                                : 'text-[#0F172A]'
                                        }`}
                                    >
                                        Lokasi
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
                                        className={`mt-0.5 w-full min-w-0 cursor-pointer appearance-none truncate border-0 bg-transparent bg-none p-0 pr-4 text-[13px] font-medium focus:outline-none focus:ring-0 ${
                                            isDark
                                                ? 'text-slate-300'
                                                : 'text-[#64748B]'
                                        }`}
                                    >
                                        <option
                                            value=""
                                            className="text-slate-900"
                                        >
                                            Semua Gedung
                                        </option>
                                        {buildings.map((building) => (
                                            <option
                                                key={building.id}
                                                value={building.code}
                                                className="text-slate-900"
                                            >
                                                {building.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <svg
                                    aria-hidden="true"
                                    className="pointer-events-none h-3.5 w-3.5 shrink-0 text-[#64748B]"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                >
                                    <path d="M6 9l6 6 6-6" />
                                </svg>
                            </div>

                            <div
                                className={`flex min-w-0 items-center gap-2.5 rounded-xl border px-3 py-1.5 lg:w-[138px] lg:rounded-none lg:border-0 lg:px-4 ${
                                    isDark
                                        ? 'border-slate-700/80'
                                        : 'border-slate-200/80'
                                }`}
                            >
                                <svg
                                    aria-hidden="true"
                                    className={`h-4 w-4 shrink-0 ${
                                        isDark
                                            ? 'text-slate-300'
                                            : 'text-[#1E293B]'
                                    }`}
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="1.9"
                                >
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                    <circle cx="9" cy="7" r="4" />
                                </svg>
                                <div className="min-w-0 flex-1">
                                    <label
                                        htmlFor="catalog-capacity"
                                        className={`block text-[11.5px] font-bold leading-tight ${
                                            isDark
                                                ? 'text-white'
                                                : 'text-[#0F172A]'
                                        }`}
                                    >
                                        Kapasitas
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
                                        className={`mt-0.5 w-full min-w-0 border-0 bg-transparent p-0 text-[13px] font-medium focus:outline-none focus:ring-0 ${
                                            isDark
                                                ? 'text-slate-200 placeholder:text-slate-500'
                                                : 'text-[#334155] placeholder:text-[#94A3B8]'
                                        }`}
                                    />
                                </div>
                            </div>
                        </div>

                        {/* CTA Cluster */}
                        <div className="flex shrink-0 items-center gap-2 lg:ml-1">
                            {hasActiveFilters && (
                                <button
                                    type="button"
                                    onClick={resetFilters}
                                    className={`h-11 rounded-xl border px-3.5 text-xs font-bold transition ${
                                        isDark
                                            ? 'border-slate-700 bg-slate-800 text-slate-200 hover:bg-slate-700'
                                            : 'border-slate-200 bg-slate-50 text-[#475569] hover:bg-slate-100'
                                    }`}
                                >
                                    Reset
                                </button>
                            )}
                            <button
                                type="submit"
                                className="inline-flex h-11 flex-1 items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#2563EB] to-[#1D4ED8] px-6 text-[13.5px] font-bold text-white shadow-[0_10px_24px_rgba(37,99,235,0.34)] transition hover:from-[#1D4ED8] hover:to-[#1E40AF] active:scale-[0.99] lg:flex-none"
                            >
                                <svg
                                    aria-hidden="true"
                                    className="h-4 w-4"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2.4"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                >
                                    <circle cx="11" cy="11" r="8" />
                                    <path d="m21 21-4.35-4.35" />
                                </svg>
                                <span>Cari</span>
                            </button>
                        </div>
                    </div>

                    {/* Availability Window Sub-row */}
                    <div
                        className={`mt-2.5 grid grid-cols-2 gap-2 border-t pt-2.5 sm:grid-cols-4 ${
                            isDark
                                ? 'border-slate-800'
                                : 'border-slate-200/75'
                        }`}
                    >
                        {[
                            {
                                id: 'catalog-date',
                                key: 'date',
                                label: 'Tanggal Cek',
                                type: 'date',
                            },
                            {
                                id: 'catalog-starts-at',
                                key: 'starts_at',
                                label: 'Jam Mulai',
                                type: 'time',
                            },
                            {
                                id: 'catalog-ends-at',
                                key: 'ends_at',
                                label: 'Jam Selesai',
                                type: 'time',
                            },
                            {
                                id: 'catalog-participants',
                                key: 'participants',
                                label: 'Jumlah Peserta',
                                type: 'number',
                                placeholder: 'cth. 20',
                            },
                        ].map((field) => (
                            <div
                                key={field.id}
                                className={`flex min-w-0 flex-col gap-0.5 rounded-xl border px-3 py-1.5 transition ${
                                    isDark
                                        ? 'border-slate-800 bg-slate-950/50 focus-within:border-blue-500/60'
                                        : 'border-slate-200/80 bg-[#FAFBFD] focus-within:border-[#2563EB]/60 focus-within:bg-white'
                                }`}
                            >
                                <label
                                    htmlFor={field.id}
                                    className={`text-[10.5px] font-bold uppercase tracking-wide ${
                                        isDark
                                            ? 'text-slate-400'
                                            : 'text-[#64748B]'
                                    }`}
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
                                    className={`w-full min-w-0 border-0 bg-transparent p-0 text-xs font-semibold focus:outline-none focus:ring-0 ${
                                        isDark
                                            ? 'text-slate-100 placeholder:text-slate-500'
                                            : 'text-[#0F172A] placeholder:text-[#94A3B8]'
                                    }`}
                                />
                            </div>
                        ))}
                    </div>

                    {/* Amenity Filter Chips */}
                    {amenityOptions.length > 0 && (
                        <div
                            className={`mt-2.5 flex flex-wrap items-center gap-1.5 border-t pt-2.5 ${
                                isDark
                                    ? 'border-slate-800'
                                    : 'border-slate-200/75'
                            }`}
                        >
                            <span
                                className={`mr-1 text-[11px] font-bold ${
                                    isDark
                                        ? 'text-slate-400'
                                        : 'text-[#64748B]'
                                }`}
                            >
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
                                        className={`inline-flex items-center rounded-full border px-3 py-1 text-[11px] font-semibold transition ${
                                            isSelected
                                                ? 'border-[#2563EB] bg-[#2563EB] text-white shadow-sm'
                                                : isDark
                                                  ? 'border-slate-700 bg-slate-800/80 text-slate-300 hover:border-blue-500/60 hover:text-white'
                                                  : 'border-slate-200 bg-[#FAFBFD] text-[#334155] hover:border-[#93C5FD] hover:text-[#2563EB]'
                                        }`}
                                    >
                                        {option.label}
                                    </button>
                                );
                            })}
                        </div>
                    )}
                </form>

                {/* Trust Indicators Row */}
                <div className="mt-5 flex flex-wrap items-center gap-x-8 gap-y-3">
                    <div className="flex items-center gap-2.5">
                        <svg
                            aria-hidden="true"
                            className="h-5 w-5 shrink-0 text-[#2563EB]"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="1.9"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                        >
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                            <path d="m9 12 2 2 4-4" />
                        </svg>
                        <span
                            className={`text-[12.5px] font-medium ${
                                isDark ? 'text-slate-300' : 'text-[#334155]'
                            }`}
                        >
                            Jadwal Real-Time Bebas Bentrok
                        </span>
                    </div>

                    <div className="flex items-center gap-2.5">
                        <svg
                            aria-hidden="true"
                            className="h-5 w-5 shrink-0 text-[#2563EB]"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="1.9"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                        >
                            <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2" />
                        </svg>
                        <span
                            className={`text-[12.5px] font-medium ${
                                isDark ? 'text-slate-300' : 'text-[#334155]'
                            }`}
                        >
                            Approval Transparan &amp; Cepat
                        </span>
                    </div>

                    <div className="flex items-center gap-2.5">
                        <svg
                            aria-hidden="true"
                            className="h-5 w-5 shrink-0 text-[#2563EB]"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="1.9"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                        >
                            <rect x="3" y="4" width="18" height="16" rx="2" />
                            <path d="M7 9h10M7 13h6" />
                        </svg>
                        <span
                            className={`text-[12.5px] font-medium ${
                                isDark ? 'text-slate-300' : 'text-[#334155]'
                            }`}
                        >
                            Bukti Reservasi &amp; QR Check-In
                        </span>
                    </div>
                </div>
            </div>

            {/* Floating Glassmorphic Summary Pill (Desktop Bottom-Right) */}
            <div
                className={`hidden items-center gap-3.5 rounded-2xl border px-4 py-3 shadow-[0_16px_40px_rgba(15,23,42,0.16)] backdrop-blur-md xl:absolute xl:bottom-0 xl:right-0 xl:flex ${
                    isDark
                        ? 'border-white/20 bg-slate-900/80 text-white'
                        : 'border-white/90 bg-white/85 text-[#0F172A]'
                }`}
            >
                <span
                    aria-hidden="true"
                    className="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#DBEAFE]/90 text-[#2563EB]"
                >
                    <svg
                        className="h-5 w-5"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2"
                    >
                        <path d="M3 21h18" />
                        <path d="M5 21V7l8-4v18" />
                        <path d="M19 21V11l-6-4" />
                    </svg>
                </span>
                <div className="pr-1">
                    <p
                        className={`text-[11px] font-medium leading-tight ${
                            isDark ? 'text-slate-300' : 'text-[#475569]'
                        }`}
                    >
                        Katalog Terverifikasi
                    </p>
                    <p className="mt-0.5 text-[13.5px] font-extrabold leading-tight tracking-tight">
                        {totalFacilities} Ruangan Aktif
                    </p>
                </div>
            </div>
        </div>
    );

    return (
        <EditorialShell
            title="Katalog Fasilitas"
            activeNav="facilities"
            accent="blue"
            heroImage="/images/landing/hero-campus.webp"
            isDark={isDark}
            onToggleTheme={toggleTheme}
            types={types}
            heroContent={heroContent}
        >
            {/* ============================================================== */}
            {/* MAIN CATALOG GRID + EDITORIAL SIGNATURE BACKDROP               */}
            {/* ============================================================== */}
            <section className="relative overflow-hidden pb-14 pt-2 sm:pb-16">
                <div className="relative z-10 mx-auto max-w-[1360px] px-4 sm:px-8 lg:px-12">
                    {/* Section Header & Sort Row */}
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <p className="text-xs font-bold uppercase tracking-wider text-[#2563EB]">
                                Eksplorasi Ruang Kampus
                            </p>
                            <h2
                                className={`mt-1 font-display text-[24px] font-extrabold tracking-tight sm:text-[28px] ${
                                    isDark ? 'text-white' : 'text-[#0B1739]'
                                }`}
                            >
                                Pilih Ruangan Sesuai Kebutuhan
                            </h2>
                            <p
                                className={`mt-1 text-[13.5px] sm:text-[14.5px] ${
                                    isDark
                                        ? 'text-slate-400'
                                        : 'text-[#64748B]'
                                }`}
                            >
                                Menampilkan {sortedItems.length} dari{' '}
                                {totalFacilities} ruangan aktif di seluruh
                                gedung kampus.
                            </p>
                        </div>

                        {/* Sort Pill Selector */}
                        <div
                            className={`relative flex w-full items-center rounded-full border px-4 py-2 shadow-sm sm:w-auto sm:shrink-0 ${
                                isDark
                                    ? 'border-slate-700 bg-slate-900 text-slate-100'
                                    : 'border-slate-200/90 bg-white text-[#0F172A]'
                            }`}
                        >
                            <svg
                                aria-hidden="true"
                                className="mr-2 h-3.5 w-3.5 text-[#64748B]"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2"
                            >
                                <path d="M3 6h18M7 12h10M10 18h4" />
                            </svg>
                            <label htmlFor="catalog-sort" className="sr-only">
                                Urutkan fasilitas
                            </label>
                            <select
                                id="catalog-sort"
                                value={sortBy}
                                onChange={(e) => setSortBy(e.target.value)}
                                className="w-full min-w-0 cursor-pointer appearance-none border-0 bg-transparent bg-none py-0 pl-0 pr-6 text-xs font-semibold focus:outline-none focus:ring-0 sm:w-auto"
                            >
                                <option
                                    value="default"
                                    className="text-slate-900"
                                >
                                    Urutan Default
                                </option>
                                <option
                                    value="capacity_desc"
                                    className="text-slate-900"
                                >
                                    Kapasitas Terbesar
                                </option>
                                <option
                                    value="capacity_asc"
                                    className="text-slate-900"
                                >
                                    Kapasitas Terkecil
                                </option>
                                <option
                                    value="name_asc"
                                    className="text-slate-900"
                                >
                                    Nama A–Z
                                </option>
                            </select>
                            <svg
                                aria-hidden="true"
                                className="pointer-events-none absolute right-3.5 h-3.5 w-3.5 text-[#64748B]"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2"
                            >
                                <path d="M6 9l6 6 6-6" />
                            </svg>
                        </div>
                    </div>

                    {/* Category Filter Pills */}
                    <div className="scrollbar-none mt-5 flex items-center gap-2 overflow-x-auto pb-1">
                        <button
                            type="button"
                            onClick={() => handleTypePill('')}
                            aria-pressed={values.type === ''}
                            className={`inline-flex shrink-0 items-center gap-1.5 rounded-full border px-4 py-2 text-xs font-bold transition ${
                                values.type === ''
                                    ? 'border-[#2563EB] bg-[#2563EB] text-white shadow-sm'
                                    : isDark
                                      ? 'border-slate-700 bg-slate-900 text-slate-300 hover:border-blue-500'
                                      : 'border-slate-200 bg-white text-[#334155] hover:border-[#93C5FD] hover:text-[#2563EB]'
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
                                <rect
                                    x="3"
                                    y="3"
                                    width="7"
                                    height="7"
                                    rx="1.5"
                                />
                                <rect
                                    x="14"
                                    y="3"
                                    width="7"
                                    height="7"
                                    rx="1.5"
                                />
                                <rect
                                    x="3"
                                    y="14"
                                    width="7"
                                    height="7"
                                    rx="1.5"
                                />
                                <rect
                                    x="14"
                                    y="14"
                                    width="7"
                                    height="7"
                                    rx="1.5"
                                />
                            </svg>
                            <span>Semua Ruang</span>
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
                                            ? 'border-[#2563EB] bg-[#2563EB] text-white shadow-sm'
                                            : isDark
                                              ? 'border-slate-700 bg-slate-900 text-slate-300 hover:border-blue-500'
                                              : 'border-slate-200 bg-white text-[#334155] hover:border-[#93C5FD] hover:text-[#2563EB]'
                                    }`}
                                >
                                    <TypeIcon slug={type.slug} />
                                    <span>{type.name}</span>
                                </button>
                            );
                        })}
                    </div>

                    {/* Availability Status Banners */}
                    {isInvalidWindow && (
                        <p
                            role="status"
                            className={`mt-5 rounded-2xl border px-4 py-3 text-xs font-semibold ${
                                isDark
                                    ? 'border-amber-500/40 bg-amber-950/50 text-amber-200'
                                    : 'border-amber-200 bg-amber-50 text-amber-800'
                            }`}
                        >
                            Lengkapi tanggal, jam mulai/selesai yang valid, dan
                            jumlah peserta untuk mencari ketersediaan.
                        </p>
                    )}

                    {isSearchMode && (
                        <p
                            role="status"
                            className={`mt-5 rounded-2xl border px-4 py-3 text-xs font-semibold ${
                                isDark
                                    ? 'border-blue-500/40 bg-blue-950/50 text-blue-200'
                                    : 'border-[#BFDBFE] bg-[#EFF6FF] text-[#1E3A8A]'
                            }`}
                        >
                            {availability.available_count} dari{' '}
                            {availability.total_candidates} ruangan tersedia ·{' '}
                            {formatIndonesianDate(availability.date)}{' '}
                            {availability.starts_at}–{availability.ends_at} WIB
                            · untuk {availability.participants} peserta
                        </p>
                    )}

                    {/* Facility Cards Grid */}
                    {sortedItems.length === 0 ? (
                        <div
                            className={`mt-6 rounded-[20px] border border-dashed p-12 text-center ${
                                isDark
                                    ? 'border-slate-700 bg-slate-900/60'
                                    : 'border-slate-300 bg-white'
                            }`}
                        >
                            <p
                                className={`font-display text-lg font-extrabold ${
                                    isDark ? 'text-white' : 'text-[#0B1739]'
                                }`}
                            >
                                Fasilitas tidak ditemukan
                            </p>
                            <p
                                className={`mx-auto mt-1.5 max-w-md text-sm ${
                                    isDark
                                        ? 'text-slate-400'
                                        : 'text-[#64748B]'
                                }`}
                            >
                                {isSearchMode
                                    ? 'Tidak ada ruangan yang tersedia pada tanggal dan jam tersebut. Coba jam lain atau reset filter.'
                                    : 'Coba kata kunci lain atau reset filter untuk melihat semua fasilitas aktif.'}
                            </p>
                            <button
                                type="button"
                                onClick={resetFilters}
                                className="mt-5 rounded-full bg-[#2563EB] px-6 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-[#1D4ED8]"
                            >
                                Lihat semua fasilitas
                            </button>
                        </div>
                    ) : (
                        <>
                            <ul className="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                                {sortedItems.map((facility) => {
                                    const variant =
                                        resolveCategoryVariant(facility);
                                    const photoSrc =
                                        resolveFacilityPhoto(facility);
                                    const actionHref = isSearchMode
                                        ? route('bookings.create', {
                                              resource_type: 'interval',
                                              facility_id: facility.id,
                                              date: availability.date,
                                              starts_at: availability.starts_at,
                                              ends_at: availability.ends_at,
                                              participants:
                                                  availability.participants,
                                          })
                                        : route('facilities.show', facility.id);

                                    return (
                                        <li
                                            key={facility.id}
                                            className={`cv-card group flex flex-col overflow-hidden rounded-[20px] border transition-all duration-300 hover:-translate-y-1 ${
                                                isDark
                                                    ? 'border-slate-800 bg-slate-900 shadow-[0_10px_28px_rgba(0,0,0,0.35)] hover:border-blue-500/50'
                                                    : 'border-slate-100/90 bg-white shadow-[0_8px_28px_rgba(15,23,42,0.06)] hover:shadow-[0_18px_40px_rgba(37,99,235,0.12)]'
                                            }`}
                                        >
                                            {/* Photo Container */}
                                            <Link
                                                href={route(
                                                    'facilities.show',
                                                    facility.id,
                                                )}
                                                prefetch
                                                cacheFor={CATALOG_SWR}
                                                className="relative block aspect-[16/9.4] w-full overflow-hidden bg-slate-100"
                                            >
                                                <img
                                                    src={photoSrc}
                                                    alt={`Foto ${facility.name}`}
                                                    loading="lazy"
                                                    decoding="async"
                                                    className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.04]"
                                                />

                                                {/* Top-Left Building Pill */}
                                                {facility.building?.name && (
                                                    <span className="absolute left-3 top-3 inline-flex max-w-[60%] items-center gap-1.5 rounded-full bg-white/95 px-3 py-1 text-[11px] font-bold text-[#0F172A] shadow-md backdrop-blur-sm">
                                                        <svg
                                                            aria-hidden="true"
                                                            className="h-3 w-3 shrink-0 text-[#2563EB]"
                                                            viewBox="0 0 24 24"
                                                            fill="none"
                                                            stroke="currentColor"
                                                            strokeWidth="2.1"
                                                        >
                                                            <path d="M3 21h18" />
                                                            <path d="M5 21V7l8-4v18" />
                                                            <path d="M19 21V11l-6-4" />
                                                        </svg>
                                                        <span className="truncate">
                                                            {
                                                                facility
                                                                    .building
                                                                    .name
                                                            }
                                                        </span>
                                                    </span>
                                                )}

                                                {/* Top-Right Status Pill */}
                                                <span
                                                    title={
                                                        isSearchMode
                                                            ? 'Tersedia pada jam ini'
                                                            : undefined
                                                    }
                                                    className="absolute right-3 top-3 inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full bg-[#ECFDF5]/95 px-2.5 py-1 text-[11px] font-bold text-[#047857] shadow-md backdrop-blur-sm"
                                                >
                                                    <span className="h-1.5 w-1.5 rounded-full bg-[#10B981]" />
                                                    Tersedia
                                                </span>

                                                {/* Bottom-Right Floating Chevron */}
                                                <span
                                                    aria-hidden="true"
                                                    className="absolute bottom-3 right-3 inline-flex h-8 w-8 items-center justify-center rounded-full bg-white/95 text-[#0F172A] shadow-md transition-colors duration-200 group-hover:bg-[#2563EB] group-hover:text-white"
                                                >
                                                    <svg
                                                        className="h-4 w-4"
                                                        viewBox="0 0 24 24"
                                                        fill="none"
                                                        stroke="currentColor"
                                                        strokeWidth="2.4"
                                                        strokeLinecap="round"
                                                        strokeLinejoin="round"
                                                    >
                                                        <path d="M9 18l6-6-6-6" />
                                                    </svg>
                                                </span>
                                            </Link>

                                            {/* Card Body */}
                                            <div className="flex flex-1 flex-col p-4 sm:p-5">
                                                <div className="flex items-start gap-2.5">
                                                    <span className="mt-0.5 shrink-0 text-[#2563EB]">
                                                        <SpaceCategoryIcon
                                                            variant={variant}
                                                            className="h-[19px] w-[19px]"
                                                        />
                                                    </span>
                                                    <div className="min-w-0 flex-1">
                                                        <div className="flex items-center justify-between gap-2">
                                                            <span
                                                                className={`inline-flex rounded-full px-2.5 py-0.5 text-[10.5px] font-bold ${
                                                                    isDark
                                                                        ? 'bg-blue-500/15 text-blue-300'
                                                                        : 'bg-[#EFF6FF] text-[#1D4ED8]'
                                                                }`}
                                                            >
                                                                {facility.type
                                                                    ?.name ??
                                                                    'Fasilitas'}
                                                            </span>
                                                            <span className="text-[11px] font-semibold text-[#94A3B8]">
                                                                {facility.code}
                                                            </span>
                                                        </div>

                                                        <h3
                                                            className={`mt-1.5 line-clamp-1 font-display text-[16.5px] font-extrabold tracking-tight transition-colors group-hover:text-[#2563EB] ${
                                                                isDark
                                                                    ? 'text-white'
                                                                    : 'text-[#0F172A]'
                                                            }`}
                                                        >
                                                            <Link
                                                                href={route(
                                                                    'facilities.show',
                                                                    facility.id,
                                                                )}
                                                                prefetch
                                                                cacheFor={
                                                                    CATALOG_SWR
                                                                }
                                                            >
                                                                {facility.name}
                                                            </Link>
                                                        </h3>

                                                        <p
                                                            className={`mt-0.5 line-clamp-1 text-[12px] font-medium ${
                                                                isDark
                                                                    ? 'text-slate-400'
                                                                    : 'text-[#64748B]'
                                                            }`}
                                                        >
                                                            {formatAmenitySummary(
                                                                facility,
                                                                2,
                                                            )}
                                                        </p>
                                                    </div>
                                                </div>

                                                {/* Amenity Chips */}
                                                {facility.amenities?.length >
                                                    0 && (
                                                    <div className="mt-3 flex flex-wrap items-center gap-1.5">
                                                        {facility.amenities
                                                            .slice(0, 3)
                                                            .map((amenity) => (
                                                                <span
                                                                    key={
                                                                        amenity.value
                                                                    }
                                                                    className={`inline-flex items-center rounded-full border px-2.5 py-0.5 text-[10.5px] font-medium ${
                                                                        isDark
                                                                            ? 'border-slate-700 bg-slate-800/80 text-slate-300'
                                                                            : 'border-slate-200/80 bg-[#FAFBFD] text-[#475569]'
                                                                    }`}
                                                                >
                                                                    {
                                                                        amenity.label
                                                                    }
                                                                </span>
                                                            ))}
                                                        {facility.amenities
                                                            .length > 3 && (
                                                            <span
                                                                className={`inline-flex items-center rounded-full px-2 py-0.5 text-[10.5px] font-bold ${
                                                                    isDark
                                                                        ? 'bg-blue-500/20 text-blue-300'
                                                                        : 'bg-[#EFF6FF] text-[#1D4ED8]'
                                                                }`}
                                                            >
                                                                +
                                                                {facility
                                                                    .amenities
                                                                    .length - 3}
                                                            </span>
                                                        )}
                                                    </div>
                                                )}

                                                {/* Bottom Row: Star Status + Action CTA */}
                                                <div
                                                    className={`mt-auto flex items-center justify-between gap-2 border-t pt-3.5 ${
                                                        isDark
                                                            ? 'mt-4 border-slate-800'
                                                            : 'mt-4 border-slate-100'
                                                    }`}
                                                >
                                                    <div className="flex min-w-0 items-center gap-1 text-[12px]">
                                                        <svg
                                                            aria-hidden="true"
                                                            className="h-3.5 w-3.5 shrink-0 text-[#F59E0B]"
                                                            viewBox="0 0 24 24"
                                                            fill="currentColor"
                                                        >
                                                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
                                                        </svg>
                                                        <span
                                                            className={`font-bold ${
                                                                isDark
                                                                    ? 'text-slate-100'
                                                                    : 'text-[#0F172A]'
                                                            }`}
                                                        >
                                                            {facility.requires_approval
                                                                ? 'Approval'
                                                                : 'Instan'}
                                                        </span>
                                                        <span className="truncate text-[11px] text-[#94A3B8]">
                                                            • Gratis
                                                        </span>
                                                    </div>

                                                    <Link
                                                        href={actionHref}
                                                        prefetch
                                                        cacheFor={CATALOG_SWR}
                                                        className={`inline-flex shrink-0 items-center gap-1.5 rounded-full px-4 py-1.5 text-xs font-bold transition ${
                                                            isSearchMode
                                                                ? 'bg-gradient-to-r from-[#2563EB] to-[#1D4ED8] text-white shadow-sm hover:from-[#1D4ED8] hover:to-[#1E40AF]'
                                                                : isDark
                                                                  ? 'border border-blue-500/40 bg-blue-500/15 text-blue-300 hover:bg-[#2563EB] hover:text-white'
                                                                  : 'border border-[#2563EB]/25 bg-[#EFF6FF] text-[#1D4ED8] hover:border-[#2563EB] hover:bg-[#2563EB] hover:text-white'
                                                        }`}
                                                    >
                                                        <span>
                                                            {isSearchMode
                                                                ? 'Booking Ini'
                                                                : 'Cek Jadwal'}
                                                        </span>
                                                        <span aria-hidden="true">
                                                            →
                                                        </span>
                                                    </Link>
                                                </div>
                                            </div>
                                        </li>
                                    );
                                })}
                            </ul>

                            {/* Pagination */}
                            {facilities.links.length > 3 && (
                                <nav
                                    aria-label="Pagination katalog"
                                    className="mt-8 flex flex-wrap items-center justify-center gap-2"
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
                                                className={`rounded-full border px-4 py-2 text-xs font-bold transition ${
                                                    link.active
                                                        ? 'border-[#2563EB] bg-[#2563EB] text-white shadow-sm'
                                                        : isDark
                                                          ? 'border-slate-700 bg-slate-900 text-slate-200 hover:border-blue-500'
                                                          : 'border-slate-200 bg-white text-[#0F172A] hover:border-[#93C5FD] hover:text-[#2563EB]'
                                                }`}
                                            >
                                                {paginationLabel(link.label)}
                                            </Link>
                                        ) : (
                                            <span
                                                key={index}
                                                className={`rounded-full border px-4 py-2 text-xs ${
                                                    isDark
                                                        ? 'border-slate-800 bg-slate-900/50 text-slate-600'
                                                        : 'border-slate-200/70 bg-slate-50 text-slate-400'
                                                }`}
                                            >
                                                {paginationLabel(link.label)}
                                            </span>
                                        ),
                                    )}
                                </nav>
                            )}
                        </>
                    )}

                    {/* Signature Editorial Strip: Handwritten Script */}
                    <div className="relative mt-10 flex items-center justify-between pt-2">
                        <div className="relative z-10 ml-8 sm:ml-20 lg:ml-24">
                            <p
                                className={`-rotate-6 font-script text-[24px] font-bold leading-[1.04] tracking-tight sm:text-[28px] ${
                                    isDark
                                        ? 'text-[#60A5FA]'
                                        : 'text-[#1D4ED8]'
                                }`}
                            >
                                Your Campus,
                                <br />
                                Our Space
                            </p>
                            <svg
                                aria-hidden="true"
                                viewBox="0 0 130 14"
                                fill="none"
                                className="mt-0.5 h-3 w-28 -rotate-6 text-[#2563EB]/70"
                            >
                                <path
                                    d="M4 9.5C38 5.2 84 4.2 126 7.8"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                    strokeLinecap="round"
                                />
                            </svg>
                        </div>
                    </div>
                </div>

                {/* Bottom-Left Blob & Bottom-Right Campus Skyline Line-Art */}
                <BottomEditorialBackdrop isDark={isDark} accent="blue" />
            </section>

            {/* ============================================================== */}
            {/* BOTTOM CROSS-PROMO: KANTIN KAMPUS (AUTO-APPROVE)               */}
            {/* ============================================================== */}
            {featuredCanteens.length > 0 && (
                <section
                    className={`border-t py-12 ${
                        isDark
                            ? 'border-slate-800 bg-[#0E172A]'
                            : 'border-slate-200/70 bg-white'
                    }`}
                >
                    <div className="mx-auto max-w-[1360px] px-4 sm:px-8 lg:px-12">
                        <div
                            className={`overflow-hidden rounded-3xl border p-5 shadow-sm sm:p-8 ${
                                isDark
                                    ? 'border-teal-900/60 bg-gradient-to-br from-slate-900 to-teal-950/40'
                                    : 'border-[#CCFBF1] bg-gradient-to-br from-[#F0FDFA] via-white to-[#EFF6FF]'
                            }`}
                        >
                            <div className="grid grid-cols-1 items-center gap-6 lg:grid-cols-[minmax(0,0.95fr)_minmax(0,1.45fr)]">
                                <div className="flex min-w-0 flex-col items-start gap-4 sm:flex-row">
                                    <span
                                        aria-hidden="true"
                                        className="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#0F766E] text-white shadow-md shadow-teal-600/20"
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
                                    <div className="min-w-0 flex-1">
                                        <span className="inline-flex rounded-full bg-[#CCFBF1] px-2.5 py-0.5 text-[11px] font-bold text-[#0F766E]">
                                            Auto-Approve &amp; QR Pass
                                        </span>
                                        <h2
                                            className={`mt-2 font-display text-xl font-extrabold tracking-tight ${
                                                isDark
                                                    ? 'text-white'
                                                    : 'text-[#0F172A]'
                                            }`}
                                        >
                                            Butuh Meja Kantin Tanpa Antre?
                                        </h2>
                                        <p
                                            className={`mt-1 text-sm leading-relaxed ${
                                                isDark
                                                    ? 'text-slate-300'
                                                    : 'text-[#475569]'
                                            }`}
                                        >
                                            Pilih meja favorit langsung dari
                                            denah kantin, konfirmasi instan
                                            tanpa menunggu persetujuan.
                                        </p>
                                        <Link
                                            href={route('canteens.index')}
                                            prefetch
                                            cacheFor={CATALOG_SWR}
                                            className="mt-4 inline-flex items-center gap-2 rounded-full bg-[#0F766E] px-5 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-[#115E59]"
                                        >
                                            <span>Lihat Denah Kantin</span>
                                            <span aria-hidden="true">→</span>
                                        </Link>
                                    </div>
                                </div>

                                <div className="grid min-w-0 grid-cols-1 gap-3.5 sm:grid-cols-2">
                                    {featuredCanteens.map((canteen) => (
                                        <Link
                                            key={canteen.id}
                                            href={route(
                                                'canteens.show',
                                                canteen.id,
                                            )}
                                            prefetch
                                            cacheFor={CATALOG_SWR}
                                            className={`group flex min-w-0 items-center gap-3.5 overflow-hidden rounded-2xl border p-3 shadow-sm transition ${
                                                isDark
                                                    ? 'border-slate-700 bg-slate-900/90 hover:border-teal-500/60'
                                                    : 'border-slate-200/80 bg-white hover:border-[#0F766E]/50 hover:shadow-md'
                                            }`}
                                        >
                                            <img
                                                src="/images/landing/space-canteen.webp"
                                                alt={`Foto ${canteen.name}`}
                                                loading="lazy"
                                                decoding="async"
                                                className="h-16 w-20 shrink-0 rounded-xl object-cover"
                                            />
                                            <div className="min-w-0 flex-1">
                                                <p
                                                    className={`truncate text-sm font-bold transition group-hover:text-[#0F766E] ${
                                                        isDark
                                                            ? 'text-white'
                                                            : 'text-[#0F172A]'
                                                    }`}
                                                >
                                                    {canteen.name}
                                                </p>
                                                <p className="mt-1 flex items-center gap-1.5 text-xs font-semibold text-[#0F766E]">
                                                    <span className="h-2 w-2 shrink-0 rounded-full bg-[#10B981]" />
                                                    <span className="truncate">
                                                        {canteen.tables_count}{' '}
                                                        meja aktif •{' '}
                                                        {canteen.open_time}–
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
                                    ))}
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            )}
        </EditorialShell>
    );
}
