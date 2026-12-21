import EditorialShell from '@/Components/Landing/EditorialShell';
import {
    BottomEditorialBackdrop,
    HeadlineSwoosh,
    SpaceCategoryIcon,
} from '@/Components/Landing/LandingIllustrations';
import useEditorialTheme from '@/Hooks/useEditorialTheme';
import { CATALOG_SWR, USER_SWR } from '@/lib/navigationCache';
import { Link, router } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';

export default function CanteenCatalog({ canteens, filters = {} }) {
    const { isDark, toggleTheme } = useEditorialTheme();
    const [reloading, setReloading] = useState(false);
    const [query, setQuery] = useState(filters.q ?? '');

   const refresh = () => {
    setReloading(true);
    router.reload({
        only: ['canteens', 'filters'],
        onFinish: () => setReloading(false),
    });
};

// Dorong kata kunci ke URL (query GET) setelah pengguna berhenti mengetik.
useEffect(() => {
    const trimmed = query.trim();

    if ((filters.q ?? '') === trimmed) {
        return undefined;
    }

    const timer = setTimeout(() => {
        router.get(
            route('canteens.index'),
            trimmed ? { q: trimmed } : {},
            {
                only: ['canteens', 'filters'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }, 300);

    return () => clearTimeout(timer);
}, [query, filters.q]);

    // Server sudah memfilter berdasarkan q; daftar dari props dipakai apa adanya.
const filteredCanteens = Array.isArray(canteens) ? canteens : [];

    const totalTables = useMemo(() => {
        if (!Array.isArray(canteens)) {
            return 0;
        }
        return canteens.reduce(
            (sum, item) => sum + (Number(item.tables_count) || 0),
            0,
        );
    }, [canteens]);

    const heroContent = (
        <div className="relative">
            <div className="max-w-[780px]">
                {/* Auto-Approve Eyebrow Pill */}
                <span
                    className={`inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1 text-xs font-bold backdrop-blur-sm ${
                        isDark
                            ? 'border-teal-500/40 bg-teal-500/15 text-teal-300'
                            : 'border-[#99F6E4] bg-white/85 text-[#0F766E] shadow-sm'
                    }`}
                >
                    <svg
                        aria-hidden="true"
                        className="h-3.5 w-3.5 text-[#0D9488]"
                        viewBox="0 0 24 24"
                        fill="currentColor"
                    >
                        <path d="M13 2L3 14h7l-1 8 10-12h-7l1-8z" />
                    </svg>
                    <span>Auto-Approve · Konfirmasi Instan</span>
                </span>

                {/* Editorial Display Headline */}
                <h1
                    className={`mt-3.5 font-display text-[32px] font-extrabold leading-[1.08] tracking-[-0.032em] sm:text-[44px] lg:text-[52px] ${
                        isDark ? 'text-white' : 'text-[#0B1739]'
                    }`}
                >
                    Pesan Meja Kantin
                    <br />
                    <span className="relative mr-3 inline-block text-[#0F766E]">
                        Tanpa Antre
                        <HeadlineSwoosh
                            accent="teal"
                            className="pointer-events-none absolute -bottom-1.5 left-0 h-[11px] w-full"
                        />
                    </span>
                    Setiap Hari
                </h1>

                {/* Subtitle */}
                <p
                    className={`mt-4 max-w-[520px] text-[14.5px] font-medium leading-[1.58] sm:text-[15.5px] ${
                        isDark ? 'text-slate-300' : 'text-[#334155]'
                    }`}
                >
                    Pilih kantin favoritmu, lihat denah meja secara visual, dan
                    langsung amankan slot makan siangmu tanpa menunggu
                    persetujuan manual.
                </p>

                {/* Floating Glassmorphic Search & Mode Pill Bar */}
                <div
                    className={`mt-6 flex flex-col gap-2 rounded-2xl border p-2 shadow-[0_20px_50px_rgba(15,23,42,0.11)] backdrop-blur-md sm:flex-row sm:items-center ${
                        isDark
                            ? 'border-slate-700/80 bg-slate-900/95'
                            : 'border-white/95 bg-white/95'
                    }`}
                >
                    {/* Segmented Mode Switcher */}
                    <div
                        className={`grid shrink-0 grid-cols-2 rounded-xl p-1 ${
                            isDark ? 'bg-slate-800' : 'bg-[#F0FDFA]'
                        }`}
                    >
                        <Link
                            href={route('facilities.index')}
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
                                <path d="M3 21h18" />
                                <path d="M5 21V7l8-4v18" />
                                <path d="M19 21V11l-6-4" />
                            </svg>
                            <span>Ruangan</span>
                        </Link>
                        <span className="inline-flex items-center justify-center gap-1.5 rounded-lg bg-gradient-to-r from-[#0F766E] to-[#0D9488] px-3.5 py-2 text-xs font-bold text-white shadow-sm">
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
                        </span>
                    </div>

                    {/* Search Field */}
                    <div
                        className={`flex min-w-0 flex-1 items-center gap-3 rounded-xl px-2.5 py-1.5 sm:rounded-none sm:border-l sm:pl-4 ${
                            isDark
                                ? 'sm:border-slate-700/80'
                                : 'sm:border-slate-200/80'
                        }`}
                    >
                        <span
                            aria-hidden="true"
                            className={`inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl ${
                                isDark
                                    ? 'bg-slate-800 text-teal-400'
                                    : 'bg-[#F0FDFA] text-[#0F766E]'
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
                                htmlFor="canteen-search"
                                className={`block text-[11.5px] font-bold leading-tight ${
                                    isDark ? 'text-white' : 'text-[#0F172A]'
                                }`}
                            >
                                Cari kantin kampus
                            </label>
                            <input
                                id="canteen-search"
                                type="search"
                                value={query}
                                onChange={(e) => setQuery(e.target.value)}
                                placeholder="Nama kantin, kode, atau lokasi..."
                                className={`mt-0.5 w-full min-w-0 border-0 bg-transparent p-0 text-[13px] font-medium focus:outline-none focus:ring-0 ${
                                    isDark
                                        ? 'text-slate-200 placeholder:text-slate-500'
                                        : 'text-[#334155] placeholder:text-[#94A3B8]'
                                }`}
                            />
                        </div>
                    </div>

                    {/* Refresh Action */}
                    <button
                        type="button"
                        onClick={refresh}
                        disabled={reloading}
                        className="inline-flex h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#0F766E] to-[#0D9488] px-5 text-xs font-bold text-white shadow-[0_10px_24px_rgba(15,118,110,0.32)] transition hover:from-[#115E59] hover:to-[#0F766E] disabled:opacity-60"
                    >
                        <svg
                            aria-hidden="true"
                            className={`h-3.5 w-3.5 ${reloading ? 'animate-spin' : ''}`}
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2.3"
                        >
                            <path d="M21 12a9 9 0 1 1-2.64-6.36" />
                            <polyline points="21 3 21 9 15 9" />
                        </svg>
                        <span>{reloading ? 'Memuat…' : 'Segarkan'}</span>
                    </button>
                </div>

                {/* Trust Indicators Row */}
                <div className="mt-5 flex flex-wrap items-center gap-x-8 gap-y-3">
                    <div className="flex items-center gap-2.5">
                        <svg
                            aria-hidden="true"
                            className="h-5 w-5 shrink-0 text-[#0F766E]"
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
                            Konfirmasi Auto-Approve
                        </span>
                    </div>

                    <div className="flex items-center gap-2.5">
                        <svg
                            aria-hidden="true"
                            className="h-5 w-5 shrink-0 text-[#0F766E]"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="1.9"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                        >
                            <rect x="3" y="3" width="7" height="7" rx="1.5" />
                            <rect x="14" y="3" width="7" height="7" rx="1.5" />
                            <rect x="3" y="14" width="7" height="7" rx="1.5" />
                            <rect x="14" y="14" width="7" height="7" rx="1.5" />
                        </svg>
                        <span
                            className={`text-[12.5px] font-medium ${
                                isDark ? 'text-slate-300' : 'text-[#334155]'
                            }`}
                        >
                            Denah Meja Interaktif
                        </span>
                    </div>

                    <div className="flex items-center gap-2.5">
                        <svg
                            aria-hidden="true"
                            className="h-5 w-5 shrink-0 text-[#0F766E]"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="1.9"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                        >
                            <rect x="2" y="5" width="20" height="14" rx="2" />
                            <path d="M2 10h20M7 15h3" />
                        </svg>
                        <span
                            className={`text-[12.5px] font-medium ${
                                isDark ? 'text-slate-300' : 'text-[#334155]'
                            }`}
                        >
                            Check-In Cepat via QR Pass
                        </span>
                    </div>
                </div>
            </div>

            {/* Floating Glassmorphic Summary Card (Desktop Bottom-Right) */}
            <div
                className={`hidden items-center gap-3.5 rounded-2xl border px-4 py-3 shadow-[0_16px_40px_rgba(15,23,42,0.16)] backdrop-blur-md lg:absolute lg:bottom-0 lg:right-0 lg:flex ${
                    isDark
                        ? 'border-white/20 bg-slate-900/80 text-white'
                        : 'border-white/90 bg-white/85 text-[#0F172A]'
                }`}
            >
                <span
                    aria-hidden="true"
                    className="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#CCFBF1]/95 text-[#0F766E]"
                >
                    <svg
                        className="h-5 w-5"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2"
                    >
                        <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2" />
                        <path d="M7 2v20" />
                        <path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7" />
                    </svg>
                </span>
                <div className="pr-1">
                    <p
                        className={`text-[11px] font-medium leading-tight ${
                            isDark ? 'text-slate-300' : 'text-[#475569]'
                        }`}
                    >
                        Siap Dipesan Instan
                    </p>
                    <p className="mt-0.5 text-[13.5px] font-extrabold leading-tight tracking-tight">
                        {Array.isArray(canteens) ? canteens.length : 0} Kantin ·{' '}
                        {totalTables} Meja
                    </p>
                </div>
            </div>
        </div>
    );

    return (
        <EditorialShell
            title="Katalog Kantin"
            activeNav="canteens"
            accent="teal"
            heroImage="/images/landing/space-canteen.webp"
            heroImagePosition="object-[75%_center]"
            isDark={isDark}
            onToggleTheme={toggleTheme}
            heroContent={heroContent}
        >
            {/* ============================================================== */}
            {/* MAIN CANTEEN GRID + EDITORIAL SIGNATURE BACKDROP               */}
            {/* ============================================================== */}
            <section className="relative overflow-hidden pb-14 pt-2 sm:pb-16">
                <div className="relative z-10 mx-auto max-w-[1360px] px-4 sm:px-8 lg:px-12">
                    {/* Section Header Row */}
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <p className="text-xs font-bold uppercase tracking-wider text-[#0F766E]">
                                Area Makan Kampus
                            </p>
                            <h2
                                className={`mt-1 font-display text-[24px] font-extrabold tracking-tight sm:text-[28px] ${
                                    isDark ? 'text-white' : 'text-[#0B1739]'
                                }`}
                            >
                                Daftar Kantin Aktif
                            </h2>
                            <p
                                className={`mt-1 text-[13.5px] sm:text-[14.5px] ${
                                    isDark
                                        ? 'text-slate-400'
                                        : 'text-[#64748B]'
                                }`}
                            >
                                Cek ketersediaan slot 30 menit dan pilih meja
                                langsung dari denah interaktif.
                            </p>
                        </div>

                        <Link
                            href={route('facilities.index')}
                            prefetch={['mount', 'hover']}
                            cacheFor={CATALOG_SWR}
                            className={`inline-flex w-fit items-center gap-2 rounded-full border px-5 py-2 text-[13px] font-semibold shadow-sm transition ${
                                isDark
                                    ? 'border-slate-700 bg-slate-900 text-slate-100 hover:border-blue-500 hover:text-blue-400'
                                    : 'border-slate-200/90 bg-white text-[#0F172A] hover:border-[#2563EB]/40 hover:text-[#2563EB]'
                            }`}
                        >
                            <span>Lihat Katalog Ruangan</span>
                            <svg
                                aria-hidden="true"
                                className="h-3.5 w-3.5"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2.3"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                            >
                                <path d="M9 18l6-6-6-6" />
                            </svg>
                        </Link>
                    </div>

                    {/* Canteen Grid States */}
                    {reloading ? (
                        <ul className="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                            {[0, 1, 2].map((item) => (
                                <li
                                    key={item}
                                    className={`overflow-hidden rounded-[20px] border motion-safe:animate-pulse ${
                                        isDark
                                            ? 'border-slate-800 bg-slate-900'
                                            : 'border-slate-200/80 bg-white'
                                    }`}
                                >
                                    <div
                                        className={`aspect-[16/9.4] ${
                                            isDark
                                                ? 'bg-slate-800'
                                                : 'bg-slate-200/70'
                                        }`}
                                    />
                                    <div className="space-y-3 p-5">
                                        <div
                                            className={`h-4 w-2/3 rounded ${
                                                isDark
                                                    ? 'bg-slate-800'
                                                    : 'bg-slate-200/70'
                                            }`}
                                        />
                                        <div
                                            className={`h-3 w-1/2 rounded ${
                                                isDark
                                                    ? 'bg-slate-800'
                                                    : 'bg-slate-200/70'
                                            }`}
                                        />
                                        <div
                                            className={`h-10 w-full rounded-full ${
                                                isDark
                                                    ? 'bg-slate-800/80'
                                                    : 'bg-slate-100'
                                            }`}
                                        />
                                    </div>
                                </li>
                            ))}
                        </ul>
                    ) : canteens === undefined ? (
                        <div className="mt-6 rounded-[20px] border border-red-200 bg-red-50 p-8 text-center">
                            <p className="text-base font-bold text-[#B91C1C]">
                                Katalog kantin gagal dimuat
                            </p>
                            <p className="mt-1 text-sm text-[#475569]">
                                Periksa koneksi lalu coba lagi.
                            </p>
                            <button
                                type="button"
                                onClick={refresh}
                                className="mt-4 rounded-full bg-[#B91C1C] px-5 py-2 text-xs font-bold text-white transition hover:bg-red-800"
                            >
                                Coba lagi
                            </button>
                        </div>
                    ) : filteredCanteens.length === 0 ? (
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
                                {query.trim()
                                    ? 'Kantin tidak ditemukan'
                                    : 'Belum ada kantin aktif'}
                            </p>
                            <p
                                className={`mx-auto mt-1.5 max-w-md text-sm ${
                                    isDark
                                        ? 'text-slate-400'
                                        : 'text-[#64748B]'
                                }`}
                            >
                                {query.trim()
                                    ? 'Coba kata kunci lain untuk menemukan kantin yang kamu cari.'
                                    : 'Katalog akan muncul setelah admin mengaktifkan kantin.'}
                            </p>
                            {query.trim() ? (
                                <button
                                    type="button"
                                    onClick={() => setQuery('')}
                                    className="mt-5 rounded-full bg-[#0F766E] px-6 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-[#115E59]"
                                >
                                    Reset pencarian
                                </button>
                            ) : (
                                <Link
                                    href={route('facilities.index')}
                                    prefetch
                                    cacheFor={CATALOG_SWR}
                                    className="mt-5 inline-block rounded-full bg-[#2563EB] px-6 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-[#1D4ED8]"
                                >
                                    Lihat katalog fasilitas
                                </Link>
                            )}
                        </div>
                    ) : (
                        <ul className="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                            {filteredCanteens.map((canteen) => (
                                <li
                                    key={canteen.id}
                                    className={`cv-card group flex flex-col overflow-hidden rounded-[20px] border transition-all duration-300 hover:-translate-y-1 ${
                                        isDark
                                            ? 'border-slate-800 bg-slate-900 shadow-[0_10px_28px_rgba(0,0,0,0.35)] hover:border-teal-500/50'
                                            : 'border-slate-100/90 bg-white shadow-[0_8px_28px_rgba(15,23,42,0.06)] hover:shadow-[0_18px_40px_rgba(15,118,110,0.13)]'
                                    }`}
                                >
                                    {/* Photo Container */}
                                    <Link
                                        href={route(
                                            'canteens.show',
                                            canteen.id,
                                        )}
                                        prefetch
                                        cacheFor={CATALOG_SWR}
                                        className="relative block aspect-[16/9.4] w-full overflow-hidden bg-slate-100"
                                    >
                                        <img
                                            src="/images/landing/space-canteen.webp"
                                            alt={`Foto ${canteen.name}`}
                                            loading="lazy"
                                            decoding="async"
                                            className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.04]"
                                        />

                                        {/* Top-Left Location Pill */}
                                        {canteen.location && (
                                            <span className="absolute left-3 top-3 inline-flex max-w-[58%] items-center gap-1.5 rounded-full bg-white/95 px-3 py-1 text-[11px] font-bold text-[#0F172A] shadow-md backdrop-blur-sm">
                                                <svg
                                                    aria-hidden="true"
                                                    className="h-3 w-3 shrink-0 text-[#0F766E]"
                                                    viewBox="0 0 24 24"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    strokeWidth="2.1"
                                                >
                                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
                                                    <circle
                                                        cx="12"
                                                        cy="10"
                                                        r="3"
                                                    />
                                                </svg>
                                                <span className="truncate">
                                                    {canteen.location}
                                                </span>
                                            </span>
                                        )}

                                        {/* Top-Right Auto-Approve Pill */}
                                        <span className="absolute right-3 top-3 inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full bg-[#ECFDF5]/95 px-2.5 py-1 text-[11px] font-bold text-[#047857] shadow-md backdrop-blur-sm">
                                            <span className="h-1.5 w-1.5 rounded-full bg-[#10B981]" />
                                            Auto-Approve
                                        </span>

                                        {/* Bottom-Right Floating Chevron */}
                                        <span
                                            aria-hidden="true"
                                            className="absolute bottom-3 right-3 inline-flex h-8 w-8 items-center justify-center rounded-full bg-white/95 text-[#0F172A] shadow-md transition-colors duration-200 group-hover:bg-[#0F766E] group-hover:text-white"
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
                                            <span className="mt-0.5 shrink-0 text-[#0F766E]">
                                                <SpaceCategoryIcon
                                                    variant="canteen"
                                                    className="h-[19px] w-[19px]"
                                                />
                                            </span>
                                            <div className="min-w-0 flex-1">
                                                <div className="flex items-center justify-between gap-2">
                                                    <span
                                                        className={`inline-flex rounded-full px-2.5 py-0.5 text-[10.5px] font-bold ${
                                                            isDark
                                                                ? 'bg-teal-500/15 text-teal-300'
                                                                : 'bg-[#CCFBF1]/80 text-[#0F766E]'
                                                        }`}
                                                    >
                                                        Kantin Kampus
                                                    </span>
                                                    <span className="text-[11px] font-semibold text-[#94A3B8]">
                                                        {canteen.code}
                                                    </span>
                                                </div>

                                                <h3
                                                    className={`mt-1.5 line-clamp-1 font-display text-[17px] font-extrabold tracking-tight transition-colors group-hover:text-[#0F766E] ${
                                                        isDark
                                                            ? 'text-white'
                                                            : 'text-[#0F172A]'
                                                    }`}
                                                >
                                                    <Link
                                                        href={route(
                                                            'canteens.show',
                                                            canteen.id,
                                                        )}
                                                        prefetch
                                                        cacheFor={CATALOG_SWR}
                                                    >
                                                        {canteen.name}
                                                    </Link>
                                                </h3>
                                            </div>
                                        </div>

                                        {/* Compact 4-Stat Grid */}
                                        <dl className="mt-4 grid grid-cols-2 gap-2 text-xs">
                                            {[
                                                {
                                                    label: 'Jam Buka',
                                                    value: `${canteen.open_time}–${canteen.close_time} WIB`,
                                                },
                                                {
                                                    label: 'Meja Aktif',
                                                    value: `${canteen.tables_count} Meja`,
                                                },
                                                {
                                                    label: 'Kursi / Meja',
                                                    value: canteen.min_seats
                                                        ? `${canteen.min_seats}–${canteen.max_seats} Kursi`
                                                        : '—',
                                                },
                                                {
                                                    label: 'Slot Waktu',
                                                    value: `${canteen.slots_count} Slot`,
                                                },
                                            ].map((stat) => (
                                                <div
                                                    key={stat.label}
                                                    className={`min-w-0 rounded-xl border px-3 py-2 ${
                                                        isDark
                                                            ? 'border-slate-800 bg-slate-800/70'
                                                            : 'border-slate-200/75 bg-[#FAFBFD]'
                                                    }`}
                                                >
                                                    <dt className="text-[10.5px] font-medium text-[#64748B]">
                                                        {stat.label}
                                                    </dt>
                                                    <dd
                                                        className={`mt-0.5 truncate font-bold ${
                                                            isDark
                                                                ? 'text-white'
                                                                : 'text-[#0F172A]'
                                                        }`}
                                                    >
                                                        {stat.value}
                                                    </dd>
                                                </div>
                                            ))}
                                        </dl>

                                        {/* Action Footer */}
                                        <div
                                            className={`mt-auto flex items-center gap-2 border-t pt-4 ${
                                                isDark
                                                    ? 'mt-4 border-slate-800'
                                                    : 'mt-4 border-slate-100'
                                            }`}
                                        >
                                            <Link
                                                href={route('bookings.create', {
                                                    resource_type: 'table_slot',
                                                    canteen_id: canteen.id,
                                                })}
                                                prefetch
                                                cacheFor={USER_SWR}
                                                className="flex-1 rounded-full bg-gradient-to-r from-[#0F766E] to-[#0D9488] px-4 py-2.5 text-center text-xs font-bold text-white shadow-sm transition hover:from-[#115E59] hover:to-[#0F766E]"
                                            >
                                                Booking Meja →
                                            </Link>
                                            <Link
                                                href={route(
                                                    'canteens.show',
                                                    canteen.id,
                                                )}
                                                prefetch
                                                cacheFor={CATALOG_SWR}
                                                className={`rounded-full border px-4 py-2.5 text-center text-xs font-bold transition ${
                                                    isDark
                                                        ? 'border-teal-500/40 bg-teal-500/15 text-teal-300 hover:bg-[#0F766E] hover:text-white'
                                                        : 'border-[#99F6E4] bg-[#F0FDFA] text-[#0F766E] hover:bg-[#CCFBF1]'
                                                }`}
                                            >
                                                Denah
                                            </Link>
                                        </div>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}

                    {/* Signature Editorial Strip */}
                    <div className="relative mt-10 flex items-center justify-between pt-2">
                        <div className="relative z-10 ml-8 sm:ml-20 lg:ml-24">
                            <p
                                className={`-rotate-6 font-script text-[24px] font-bold leading-[1.04] tracking-tight sm:text-[28px] ${
                                    isDark
                                        ? 'text-[#2DD4BF]'
                                        : 'text-[#0F766E]'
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
                                className="mt-0.5 h-3 w-28 -rotate-6 text-[#0F766E]/70"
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

                <BottomEditorialBackdrop isDark={isDark} accent="teal" />
            </section>

            {/* ============================================================== */}
            {/* BELOW-THE-FOLD: 3-STEP CANTEEN GUIDE (BERANDA STYLE)           */}
            {/* ============================================================== */}
            <section
                className={`border-t py-12 ${
                    isDark
                        ? 'border-slate-800 bg-[#0E172A]'
                        : 'border-slate-200/70 bg-white'
                }`}
            >
                <div className="mx-auto max-w-[1360px] px-4 sm:px-8 lg:px-12">
                    <div className="max-w-xl">
                        <p className="text-xs font-bold uppercase tracking-wider text-[#0F766E]">
                            Alur Booking Kantin
                        </p>
                        <h2
                            className={`mt-1 font-display text-2xl font-extrabold tracking-tight ${
                                isDark ? 'text-white' : 'text-[#0B1739]'
                            }`}
                        >
                            Amankan Meja Makan dalam 3 Langkah
                        </h2>
                    </div>

                    <div className="mt-6 grid gap-5 md:grid-cols-3">
                        {[
                            {
                                step: '01',
                                title: 'Pilih Kantin & Slot 30 Menit',
                                desc: 'Buka denah kantin untuk mengecek sisa meja yang tersedia sesuai tanggal dan jumlah orang.',
                            },
                            {
                                step: '02',
                                title: 'Konfirmasi Auto-Approve',
                                desc: 'Meja langsung diamankan secara otomatis begitu kamu mengirim reservasi — tanpa menunggu persetujuan.',
                            },
                            {
                                step: '03',
                                title: 'Tunjukkan QR Pass di Lokasi',
                                desc: 'Check-in dibuka 30 menit sebelum slot dimulai. Tunjukkan QR Pass ke petugas kantin saat tiba.',
                            },
                        ].map((item) => (
                            <div
                                key={item.step}
                                className={`rounded-2xl border p-5 ${
                                    isDark
                                        ? 'border-slate-800 bg-slate-900'
                                        : 'border-slate-200/80 bg-[#FAFBFD]'
                                }`}
                            >
                                <span className="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-[#CCFBF1] text-xs font-extrabold text-[#0F766E]">
                                    {item.step}
                                </span>
                                <h3
                                    className={`mt-3 text-base font-bold ${
                                        isDark
                                            ? 'text-white'
                                            : 'text-[#0F172A]'
                                    }`}
                                >
                                    {item.title}
                                </h3>
                                <p
                                    className={`mt-1.5 text-sm leading-relaxed ${
                                        isDark
                                            ? 'text-slate-400'
                                            : 'text-[#475569]'
                                    }`}
                                >
                                    {item.desc}
                                </p>
                            </div>
                        ))}
                    </div>
                </div>
            </section>
        </EditorialShell>
    );
}
