import ApplicationLogo from '@/Components/ApplicationLogo';
import { Link, usePage } from '@inertiajs/react';

const PREVIEW_TABLES = [
    { code: 'M1', available: true },
    { code: 'M2', available: false },
    { code: 'M3', available: true, highlighted: true },
    { code: 'M4', available: true },
    { code: 'M5', available: false },
    { code: 'M6', available: true },
    { code: 'M7', available: true },
    { code: 'M8', available: false },
    { code: 'M9', available: false },
    { code: 'M10', available: true },
];

export default function GuestLayout({ children }) {
    const { component } = usePage();

    return (
        <div className="flex min-h-screen bg-white text-[#0F172A] lg:h-screen lg:overflow-hidden">
            {/* Left Panel: Fixed Header + Scrollable Form Area */}
            <div className="relative flex w-full flex-col overflow-hidden lg:h-full lg:w-[45%]">
                {/* Top Header Bar: Brand + Back to Home */}
                <header className="relative z-20 shrink-0 bg-white/95 px-6 pb-4 pt-6 backdrop-blur-sm sm:px-12 sm:pt-8 lg:px-16">
                    <div className="mx-auto flex w-full max-w-md items-center justify-between gap-3">
                        <Link
                            href="/"
                            className="inline-flex items-center gap-2.5 text-xl font-extrabold tracking-tight text-[#0F172A] transition hover:opacity-90"
                        >
                            <ApplicationLogo
                                alt=""
                                className="h-9 w-9 shrink-0 object-contain sm:h-10 sm:w-10"
                            />
                            <span>
                                Campus
                                <span className="text-[#1D4ED8]">Space</span>
                            </span>
                        </Link>

                        <Link
                            href="/"
                            prefetch
                            className="group inline-flex shrink-0 items-center gap-1.5 rounded-full border border-[#E2E8F0] bg-[#F8FAFC] px-3.5 py-1.5 text-xs font-semibold text-[#475569] shadow-sm transition-all hover:border-[#BFDBFE] hover:bg-[#EFF6FF] hover:text-[#1D4ED8] focus:outline-none focus:ring-2 focus:ring-[#1D4ED8] focus:ring-offset-2"
                        >
                            <svg
                                aria-hidden="true"
                                className="h-3.5 w-3.5 transition-transform duration-150 group-hover:-translate-x-0.5"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                            >
                                <path d="M19 12H5" />
                                <path d="m12 19-7-7 7-7" />
                            </svg>
                            <span className="hidden sm:inline">
                                Kembali ke beranda
                            </span>
                            <span className="sm:hidden">Beranda</span>
                        </Link>
                    </div>
                </header>

                {/* Scrollable Form Area */}
                <div className="scrollbar-subtle relative z-10 flex flex-1 flex-col overflow-y-auto px-6 pb-10 pt-4 sm:px-12 lg:px-16">
                    <div className="mx-auto my-auto w-full max-w-md">
                        <div key={component} className="animate-page-enter">
                            {children}
                        </div>
                    </div>
                </div>

                {/* Subtle Campus Building Vector at Bottom-Left */}
                <img
                    src="/houses_vector.webp"
                    alt=""
                    aria-hidden="true"
                    decoding="async"
                    className="pointer-events-none absolute bottom-0 left-0 z-0 w-[28rem] max-w-[95%] select-none object-contain object-bottom opacity-75"
                />
            </div>

            {/* Right Panel: CampusSpace Visual Showcase */}
            <div className="relative hidden overflow-hidden bg-gradient-to-br from-[#2563EB] via-[#1D4ED8] to-[#0F4C81] p-10 pl-20 lg:flex lg:h-full lg:w-[55%] lg:flex-col lg:items-center lg:justify-start lg:pt-20">
                {/* Curved Divider between Left White Panel and Right Blue Panel */}
                <svg
                    aria-hidden="true"
                    viewBox="0 0 100 1000"
                    preserveAspectRatio="none"
                    className="pointer-events-none absolute inset-y-0 left-0 z-10 h-full w-16 xl:w-24"
                >
                    <path
                        d="M 0 0 L 96 0 C 30 300, 30 700, 96 1000 L 0 1000 Z"
                        fill="#FFFFFF"
                        fillOpacity="0.18"
                    />
                    <path
                        d="M 0 0 L 82 0 C 14 300, 14 700, 82 1000 L 0 1000 Z"
                        fill="#FFFFFF"
                    />
                </svg>

                {/* Translucent Campus Building */}
                <img
                    src="/gedung_hr_suparsono_transparan.webp"
                    alt=""
                    aria-hidden="true"
                    decoding="async"
                    className="pointer-events-none absolute bottom-0 right-0 z-0 h-[58%] w-[92%] select-none object-cover object-bottom"
                />

                {/* Decorative Background Glows (radial gradient — zero blur filter pass) */}
                <div
                    aria-hidden="true"
                    style={{
                        background:
                            'radial-gradient(circle, rgba(255,255,255,0.16) 0%, rgba(255,255,255,0) 70%)',
                    }}
                    className="pointer-events-none absolute -right-24 -top-24 h-96 w-96 rounded-full"
                />
                <div
                    aria-hidden="true"
                    style={{
                        background:
                            'radial-gradient(circle, rgba(125,211,252,0.28) 0%, rgba(125,211,252,0) 70%)',
                    }}
                    className="pointer-events-none absolute -bottom-24 -left-24 h-80 w-80 rounded-full"
                />

                <div className="relative z-10 w-full max-w-xl">
                    {/* Top Floating Status Pill */}
                    <div className="mb-6 flex justify-end">
                        <div className="inline-flex items-center gap-2.5 rounded-full bg-white/95 px-4 py-2 text-xs font-semibold text-[#0F172A] shadow-xl">
                            <span className="inline-flex h-5 w-5 items-center justify-center rounded-full bg-[#10B981] text-white">
                                <svg
                                    aria-hidden="true"
                                    className="h-3 w-3"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="3"
                                >
                                    <polyline points="20 6 9 17 4 12" />
                                </svg>
                            </span>
                            <span>Ruang Seminar A-301</span>
                            <span className="text-[#059669]">· Disetujui</span>
                            <span className="text-[#94A3B8]">›</span>
                        </div>
                    </div>

                    {/* Center Tilted Canteen Floor Plan Preview Card */}
                    <div className="-rotate-1 rounded-3xl border border-white/40 bg-white/95 p-5 shadow-2xl">
                        <div className="flex items-center justify-between border-b border-[#F1F5F9] pb-3">
                            <div className="flex items-center gap-2">
                                <span className="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-blue-50 text-[#1D4ED8]">
                                    <svg
                                        aria-hidden="true"
                                        className="h-4 w-4"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2"
                                    >
                                        <rect
                                            x="3"
                                            y="3"
                                            width="18"
                                            height="18"
                                            rx="2"
                                        />
                                        <path d="M9 3v18M3 9h6" />
                                    </svg>
                                </span>
                                <span className="text-sm font-bold text-[#0F172A]">
                                    Denah Kantin
                                </span>
                            </div>

                            <div className="flex items-center gap-3 text-[11px] font-medium text-[#475569]">
                                <span className="inline-flex items-center gap-1">
                                    <span className="h-2 w-2 rounded-full bg-[#10B981]" />
                                    Tersedia
                                </span>
                                <span className="inline-flex items-center gap-1">
                                    <span className="h-2 w-2 rounded-full bg-slate-300" />
                                    Terisi
                                </span>
                            </div>
                        </div>

                        <div className="mt-4 flex gap-3">
                            <div className="flex w-20 shrink-0 flex-col items-center justify-center rounded-2xl bg-[#ECFDF5] p-3 text-center">
                                <svg
                                    aria-hidden="true"
                                    className="h-6 w-6 text-[#059669]"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                >
                                    <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2M7 2v20M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7" />
                                </svg>
                                <span className="mt-1.5 text-[11px] font-bold leading-tight text-[#0F172A]">
                                    Kantin Pusat
                                </span>
                            </div>

                            <div className="grid flex-1 grid-cols-5 gap-2.5 rounded-2xl bg-[#F8FAFC] p-3">
                                {PREVIEW_TABLES.map((table) => (
                                    <div
                                        key={table.code}
                                        className={`relative flex h-11 items-center justify-center rounded-xl border text-[11px] font-bold transition ${
                                            table.highlighted
                                                ? 'border-[#1D4ED8] bg-[#D1FAE5] text-[#047857] ring-2 ring-[#1D4ED8]/20'
                                                : table.available
                                                  ? 'border-emerald-200 bg-[#D1FAE5]/70 text-[#047857]'
                                                  : 'border-slate-200 bg-slate-200/70 text-slate-500'
                                        }`}
                                    >
                                        {table.highlighted && (
                                            <span className="absolute -top-6 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-full bg-[#1D4ED8] px-2 py-0.5 text-[10px] font-semibold text-white shadow">
                                                Tersedia
                                            </span>
                                        )}
                                        {table.code}
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>

                    {/* Bottom-Right Floating Reservation Card */}
                    <div className="mt-5 flex justify-end">
                        <div className="flex w-full max-w-md items-center justify-between gap-4 rounded-2xl border border-white/40 bg-white/95 p-3.5 shadow-2xl">
                            <div className="flex items-center gap-3.5">
                                <div className="flex h-16 w-20 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-slate-200 via-blue-50 to-slate-100 text-[#1D4ED8]/50">
                                    <svg
                                        aria-hidden="true"
                                        className="h-7 w-7"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="1.8"
                                    >
                                        <path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4" />
                                    </svg>
                                </div>
                                <div>
                                    <p className="text-sm font-bold text-[#0F172A]">
                                        Ruang Seminar A-301
                                    </p>
                                    <p className="mt-0.5 text-[11px] font-medium text-[#64748B]">
                                        Selasa, 14 Okt 2026 | 08.00 – 10.00 WIB
                                    </p>
                                    <span className="mt-1.5 inline-flex items-center gap-1 rounded-full bg-[#DCFCE7] px-2.5 py-0.5 text-[11px] font-semibold text-[#15803D]">
                                        <span className="h-1.5 w-1.5 rounded-full bg-[#10B981]" />
                                        Disetujui
                                    </span>
                                </div>
                            </div>

                            <span
                                aria-hidden="true"
                                className="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-50 text-[#1D4ED8]"
                            >
                                →
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}

export function renderGuestLayout(page) {
    return <GuestLayout>{page}</GuestLayout>;
}
