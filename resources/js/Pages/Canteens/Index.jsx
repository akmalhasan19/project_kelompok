import { renderAppLayout } from '@/Layouts/AppLayout';
import { CATALOG_SWR, USER_SWR } from '@/lib/navigationCache';
import { Head, Link, router } from '@inertiajs/react';
import { useMemo, useState } from 'react';

export default function CanteenCatalog({ canteens }) {
    const [reloading, setReloading] = useState(false);
    const [query, setQuery] = useState('');

    const refresh = () => {
        setReloading(true);
        router.reload({
            only: ['canteens'],
            onFinish: () => setReloading(false),
        });
    };

    const filteredCanteens = useMemo(() => {
        if (!Array.isArray(canteens)) {
            return [];
        }
        const needle = query.trim().toLowerCase();
        if (!needle) {
            return canteens;
        }
        return canteens.filter((canteen) =>
            [canteen.name, canteen.code, canteen.location]
                .filter(Boolean)
                .join(' ')
                .toLowerCase()
                .includes(needle),
        );
    }, [canteens, query]);

    return (
        <>
            <Head title="Katalog Kantin" />

            {/* Hero Banner */}
            <section className="relative overflow-hidden rounded-3xl border border-[#CCFBF1] bg-gradient-to-br from-[#F0FDFA] via-[#F8FAFC] to-[#CCFBF1]/60 px-5 py-7 shadow-[0_2px_12px_rgba(15,118,110,0.06)] sm:px-8 sm:py-9">
                <div className="max-w-3xl">
                    <span className="inline-flex items-center gap-1.5 rounded-full border border-[#99F6E4]/80 bg-[#CCFBF1]/80 px-3 py-1 text-xs font-bold text-[#0F766E]">
                        <svg
                            aria-hidden="true"
                            className="h-3.5 w-3.5 text-[#0284C7]"
                            viewBox="0 0 24 24"
                            fill="currentColor"
                        >
                            <path d="M13 2L3 14h7l-1 8 10-12h-7l1-8z" />
                        </svg>
                        <span>Auto-Approve · Konfirmasi Instan</span>
                    </span>
                    <h1 className="mt-3 text-2xl font-extrabold tracking-tight text-[#0F172A] sm:text-4xl">
                        Pesan Meja Kantin{' '}
                        <span className="text-[#0F766E]">Tanpa Antre.</span>
                    </h1>
                    <p className="mt-2 max-w-2xl text-sm leading-relaxed text-[#475569] sm:text-base">
                        Pilih kantin favoritmu, lihat denah meja secara visual,
                        dan langsung amankan slot makan siangmu tanpa menunggu
                        persetujuan.
                    </p>
                </div>

                {/* Floating Search & Mode Bar */}
                <div className="mt-5 flex flex-col gap-2 rounded-2xl border border-[#E2E8F0] bg-white p-2 shadow-[0_10px_28px_rgba(15,23,42,0.08)] sm:flex-row sm:items-center">
                    <div className="grid shrink-0 grid-cols-2 rounded-xl bg-[#F1F5F9] p-1">
                        <Link
                            href={route('facilities.index')}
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
                                <path d="M3 21h18" />
                                <path d="M5 21V7l8-4v18" />
                                <path d="M19 21V11l-6-4" />
                            </svg>
                            <span>Ruangan</span>
                        </Link>
                        <span className="inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#0F766E] px-3.5 py-2 text-xs font-bold text-white shadow-sm">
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

                    <div className="flex min-w-0 flex-1 items-center gap-2 px-3 py-1.5 sm:border-l sm:border-[#E2E8F0]">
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
                        <label htmlFor="canteen-search" className="sr-only">
                            Cari kantin
                        </label>
                        <input
                            id="canteen-search"
                            type="search"
                            value={query}
                            onChange={(e) => setQuery(e.target.value)}
                            placeholder="Cari nama kantin, kode, atau lokasi..."
                            className="w-full min-w-0 border-0 bg-transparent p-0 text-base text-[#0F172A] placeholder:text-[#94A3B8] focus:outline-none focus:ring-0 sm:text-sm"
                        />
                    </div>

                    <button
                        type="button"
                        onClick={refresh}
                        disabled={reloading}
                        className="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] px-4 py-2.5 text-xs font-bold text-[#334155] transition hover:bg-slate-100 disabled:opacity-60"
                    >
                        {reloading ? 'Memuat…' : 'Segarkan'}
                    </button>
                </div>
            </section>

            {/* Canteen Grid */}
            {reloading ? (
                <ul className="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    {[0, 1, 2].map((item) => (
                        <li
                            key={item}
                            className="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white motion-safe:animate-pulse"
                        >
                            <div className="h-36 bg-slate-200" />
                            <div className="space-y-3 p-5">
                                <div className="h-4 w-2/3 rounded bg-slate-200" />
                                <div className="h-3 w-1/2 rounded bg-slate-200" />
                                <div className="h-10 w-full rounded-xl bg-slate-100" />
                            </div>
                        </li>
                    ))}
                </ul>
            ) : canteens === undefined ? (
                <div className="mt-6 rounded-2xl border border-red-200 bg-red-50 p-6 text-center">
                    <p className="text-base font-bold text-[#B91C1C]">
                        Katalog kantin gagal dimuat
                    </p>
                    <p className="mt-1 text-sm text-[#475569]">
                        Periksa koneksi lalu coba lagi.
                    </p>
                    <button
                        type="button"
                        onClick={refresh}
                        className="mt-4 rounded-xl bg-[#B91C1C] px-4 py-2 text-xs font-bold text-white transition hover:bg-red-800"
                    >
                        Coba lagi
                    </button>
                </div>
            ) : filteredCanteens.length === 0 ? (
                <div className="mt-6 rounded-2xl border border-dashed border-[#CBD5E1] bg-white p-10 text-center">
                    <p className="text-base font-bold text-[#0F172A]">
                        {query.trim()
                            ? 'Kantin tidak ditemukan'
                            : 'Belum ada kantin aktif'}
                    </p>
                    <p className="mt-1 text-sm text-[#64748B]">
                        {query.trim()
                            ? 'Coba kata kunci lain untuk menemukan kantin.'
                            : 'Katalog akan muncul setelah admin mengaktifkan kantin.'}
                    </p>
                    {query.trim() ? (
                        <button
                            type="button"
                            onClick={() => setQuery('')}
                            className="mt-4 rounded-xl bg-[#0F766E] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#115E59]"
                        >
                            Reset pencarian
                        </button>
                    ) : (
                        <Link
                            href={route('facilities.index')}
                            prefetch
                            cacheFor={CATALOG_SWR}
                            className="mt-4 inline-block rounded-xl bg-[#1D4ED8] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#1E40AF]"
                        >
                            Lihat katalog fasilitas
                        </Link>
                    )}
                </div>
            ) : (
                <ul className="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    {filteredCanteens.map((canteen) => (
                        <li
                            key={canteen.id}
                            className="cv-card group flex flex-col overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-[0_1px_3px_rgba(15,23,42,0.04)] transition-[transform,box-shadow] duration-200 hover:-translate-y-0.5 hover:shadow-tokenMd"
                        >
                            <Link
                                href={route('canteens.show', canteen.id)}
                                prefetch
                                cacheFor={CATALOG_SWR}
                                className="relative flex h-36 w-full flex-col items-center justify-center bg-gradient-to-br from-[#0F766E] via-[#0D9488] to-[#14B8A6] text-white"
                            >
                                <svg
                                    aria-hidden="true"
                                    className="h-9 w-9 opacity-90"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="1.8"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                >
                                    <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2" />
                                    <path d="M7 2v20" />
                                    <path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7" />
                                </svg>
                                <span className="mt-1.5 text-xs font-bold tracking-wider text-teal-100">
                                    {canteen.code}
                                </span>

                                {canteen.location && (
                                    <span className="absolute left-3 top-3 inline-flex max-w-[58%] items-center gap-1 rounded-full bg-white/95 px-2.5 py-1 text-[11px] font-bold text-[#0F172A] shadow-sm">
                                        <span className="truncate">
                                            {canteen.location}
                                        </span>
                                    </span>
                                )}

                                <span className="absolute right-3 top-3 inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full bg-[#ECFDF5]/95 px-2.5 py-1 text-[11px] font-bold text-[#047857] shadow-sm">
                                    <span className="h-1.5 w-1.5 rounded-full bg-[#10B981]" />
                                    Auto-Approve
                                </span>
                            </Link>

                            <div className="flex flex-1 flex-col p-5">
                                <h2 className="text-lg font-extrabold tracking-tight text-[#0F172A]">
                                    <Link
                                        href={route(
                                            'canteens.show',
                                            canteen.id,
                                        )}
                                        prefetch
                                        cacheFor={CATALOG_SWR}
                                        className="transition hover:text-[#0F766E]"
                                    >
                                        {canteen.name}
                                    </Link>
                                </h2>

                                <dl className="mt-3.5 grid grid-cols-2 gap-2.5 text-xs">
                                    <div className="min-w-0 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2">
                                        <dt className="text-[11px] text-[#64748B]">
                                            Jam Buka
                                        </dt>
                                        <dd className="mt-0.5 truncate font-bold text-[#0F172A]">
                                            {canteen.open_time}–
                                            {canteen.close_time} WIB
                                        </dd>
                                    </div>
                                    <div className="min-w-0 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2">
                                        <dt className="text-[11px] text-[#64748B]">
                                            Meja Aktif
                                        </dt>
                                        <dd className="mt-0.5 truncate font-bold text-[#0F172A]">
                                            {canteen.tables_count} Meja
                                        </dd>
                                    </div>
                                    <div className="min-w-0 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2">
                                        <dt className="text-[11px] text-[#64748B]">
                                            Kursi / Meja
                                        </dt>
                                        <dd className="mt-0.5 truncate font-bold text-[#0F172A]">
                                            {canteen.min_seats
                                                ? `${canteen.min_seats}–${canteen.max_seats} Kursi`
                                                : '—'}
                                        </dd>
                                    </div>
                                    <div className="min-w-0 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2">
                                        <dt className="text-[11px] text-[#64748B]">
                                            Slot Waktu
                                        </dt>
                                        <dd className="mt-0.5 truncate font-bold text-[#0F172A]">
                                            {canteen.slots_count} Slot
                                        </dd>
                                    </div>
                                </dl>

                                <div className="mt-auto flex items-center gap-2 pt-4">
                                    <Link
                                        href={route('bookings.create', {
                                            resource_type: 'table_slot',
                                            canteen_id: canteen.id,
                                        })}
                                        prefetch
                                        cacheFor={USER_SWR}
                                        className="flex-1 rounded-xl bg-[#0F766E] px-4 py-2.5 text-center text-xs font-bold text-white shadow-sm transition-colors hover:bg-[#115E59]"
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
                                        className="rounded-xl border border-[#99F6E4] bg-[#F0FDFA] px-3.5 py-2.5 text-center text-xs font-bold text-[#0F766E] transition-colors hover:bg-[#CCFBF1]"
                                    >
                                        Denah
                                    </Link>
                                </div>
                            </div>
                        </li>
                    ))}
                </ul>
            )}
        </>
    );
}

CanteenCatalog.layout = renderAppLayout;
