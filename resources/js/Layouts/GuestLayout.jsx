import ApplicationLogo from '@/Components/ApplicationLogo';
import { Link, usePage } from '@inertiajs/react';

/**
 * Denah kantin ilustratif: 2 baris x 5 meja (tampak atas).
 * status: 'available' | 'occupied'. `highlighted` menandai meja yang sedang dipilih.
 */
const PREVIEW_COLUMN_X = [80, 174, 268, 362, 456];
const PREVIEW_ROW_Y = [80, 172];
const PREVIEW_TABLES = [
    { id: 'r1c1', col: 0, row: 0, status: 'available' },
    { id: 'r1c2', col: 1, row: 0, status: 'occupied' },
    { id: 'r1c3', col: 2, row: 0, status: 'available', highlighted: true },
    { id: 'r1c4', col: 3, row: 0, status: 'available' },
    { id: 'r1c5', col: 4, row: 0, status: 'occupied' },
    { id: 'r2c1', col: 0, row: 1, status: 'available' },
    { id: 'r2c2', col: 1, row: 1, status: 'available' },
    { id: 'r2c3', col: 2, row: 1, status: 'occupied' },
    { id: 'r2c4', col: 3, row: 1, status: 'occupied' },
    { id: 'r2c5', col: 4, row: 1, status: 'available' },
];

const TABLE_WIDTH = 76;
const TABLE_HEIGHT = 38;
const TOP_BOTTOM_CHAIR_X = [-30, -8, 14];

function PreviewTable({ x, y, status, highlighted = false }) {
    const isAvailable = status === 'available';
    const chairFill = isAvailable ? '#10B981' : '#CBD5E1';
    const topFill = isAvailable ? '#A7F3D0' : '#E8EDF3';
    const topStroke = highlighted
        ? '#2563EB'
        : isAvailable
          ? '#6EE7B7'
          : '#D5DCE6';
    const halfW = TABLE_WIDTH / 2;
    const halfH = TABLE_HEIGHT / 2;

    return (
        <g transform={`translate(${x}, ${y})`}>
            {highlighted && (
                <rect
                    x={-halfW - 12}
                    y={-halfH - 14}
                    width={TABLE_WIDTH + 24}
                    height={TABLE_HEIGHT + 28}
                    rx="9"
                    fill="#2563EB"
                    fillOpacity="0.08"
                    stroke="#2563EB"
                    strokeWidth="2"
                />
            )}

            {TOP_BOTTOM_CHAIR_X.map((chairX) => (
                <g key={chairX}>
                    <rect x={chairX} y={-halfH - 9} width="16" height="7" rx="3.5" fill={chairFill} />
                    <rect x={chairX} y={halfH + 2} width="16" height="7" rx="3.5" fill={chairFill} />
                </g>
            ))}
            <rect x={-halfW - 8} y="-8" width="6" height="16" rx="3" fill={chairFill} />
            <rect x={halfW + 2} y="-8" width="6" height="16" rx="3" fill={chairFill} />

            <rect
                x={-halfW}
                y={-halfH + 2}
                width={TABLE_WIDTH}
                height={TABLE_HEIGHT}
                rx="6"
                fill="#0F172A"
                fillOpacity="0.06"
            />
            <rect
                x={-halfW}
                y={-halfH}
                width={TABLE_WIDTH}
                height={TABLE_HEIGHT}
                rx="6"
                fill={topFill}
                fillOpacity={isAvailable ? 0.9 : 1}
                stroke={topStroke}
                strokeWidth={highlighted ? 2 : 1.2}
            />

            {isAvailable && (
                <>
                    <circle cx="0" cy="0" r={highlighted ? 4.5 : 3.2} fill={highlighted ? '#2563EB' : '#10B981'} />
                    {highlighted && <circle cx="0" cy="0" r="7" fill="none" stroke="#FFFFFF" strokeWidth="2" />}
                </>
            )}
        </g>
    );
}

function CanteenFloorPreview() {
    return (
        <svg
            aria-hidden="true"
            viewBox="0 0 520 232"
            className="block h-auto w-full"
        >
            {/* Floor outline */}
            <path
                d="M8 222 V6 H512 V222 H236 M196 222 H34"
                fill="none"
                stroke="#CBD5E1"
                strokeWidth="1.5"
            />
            {/* Door swing (bottom-left) */}
            <path
                d="M8 196 A26 26 0 0 1 34 222 M8 196 V222"
                fill="none"
                stroke="#94A3B8"
                strokeWidth="1.4"
            />
            <line x1="196" y1="222" x2="236" y2="222" stroke="#E2E8F0" strokeWidth="1.5" />

            {PREVIEW_TABLES.map((table) => (
                <PreviewTable
                    key={table.id}
                    x={PREVIEW_COLUMN_X[table.col]}
                    y={PREVIEW_ROW_Y[table.row]}
                    status={table.status}
                    highlighted={table.highlighted}
                />
            ))}

            {/* "Tersedia" bubble above highlighted table */}
            <g transform={`translate(${PREVIEW_COLUMN_X[2]}, 22)`}>
                <rect x="-36" y="-12" width="72" height="24" rx="12" fill="#2563EB" />
                <path d="M-6 11 L0 19 L6 11 Z" fill="#2563EB" />
                <text
                    x="0"
                    y="4"
                    textAnchor="middle"
                    fill="#FFFFFF"
                    fontSize="11"
                    fontWeight="700"
                >
                    Tersedia
                </text>
            </g>
        </svg>
    );
}

export default function GuestLayout({ children }) {
    const { component } = usePage();

    return (
        <div className="flex min-h-screen bg-white text-[#0F172A] lg:h-screen lg:overflow-hidden">
            {/* Skip link: muncul saat fokus keyboard */}
            <a
                href="#main-content"
                className="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-[#1D4ED8] focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white focus:shadow-md"
            >
                Lewati ke konten utama
            </a>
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

                {/* Scrollable Form Area — landmark utama */}
                <main
                    id="main-content"
                    tabIndex={-1}
                    className="scrollbar-subtle relative z-10 flex flex-1 flex-col overflow-y-auto px-6 pb-10 pt-4 focus:outline-none sm:px-12 lg:px-16"
                >
                    <div className="mx-auto my-auto w-full max-w-md">
                        <div key={component} className="animate-page-enter">
                            {children}
                        </div>
                    </div>
                </main>

                {/* Subtle Campus Building Vector at Bottom-Left */}
                <img
                    src="/houses_vector.webp"
                    alt=""
                    aria-hidden="true"
                    decoding="async"
                    className="pointer-events-none absolute bottom-0 left-0 z-0 w-[28rem] max-w-[95%] select-none object-contain object-bottom opacity-75"
                />
            </div>

            {/* Right Panel: CampusSpace Visual Showcase (dekoratif) */}
            <div
                aria-hidden="true"
                className="relative hidden overflow-hidden bg-gradient-to-br from-[#2563EB] via-[#1D4ED8] to-[#0F4C81] p-10 pl-20 lg:flex lg:h-full lg:w-[55%] lg:flex-col lg:items-center lg:justify-start lg:pt-20">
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

                <div className="relative z-10 w-full max-w-2xl">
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
                    <div
                        style={{
                            transform:
                                'perspective(1400px) rotateX(3deg) rotateY(-5deg) rotate(-2deg)',
                        }}
                        className="rounded-[28px] border border-white/60 bg-white/90 p-5 shadow-2xl"
                    >
                        <div className="flex items-center justify-between">
                            <div className="flex items-center gap-2.5">
                                <span className="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-[#2563EB]">
                                    <svg
                                        aria-hidden="true"
                                        className="h-5 w-5"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2"
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                    >
                                        <path d="M6 21V4a1 1 0 0 1 1-1h8a1 1 0 0 1 1 1v17" />
                                        <path d="M16 9h2a1 1 0 0 1 1 1v11" />
                                        <path d="M9 7.5h4M9 11h4M9 14.5h4" />
                                        <path d="M4 21h16" />
                                    </svg>
                                </span>
                                <span className="text-base font-bold text-[#0F172A]">
                                    Denah Kantin
                                </span>
                            </div>

                            <div className="flex items-center gap-4 text-xs font-medium text-[#334155]">
                                <span className="inline-flex items-center gap-1.5">
                                    <span className="h-2.5 w-2.5 rounded-full bg-[#10B981]" />
                                    Tersedia
                                </span>
                                <span className="inline-flex items-center gap-1.5">
                                    <span className="h-2.5 w-2.5 rounded-full bg-slate-300" />
                                    Terisi
                                </span>
                            </div>
                        </div>

                        <div className="mt-4 flex gap-3">
                            <div className="flex w-[84px] shrink-0 flex-col items-center justify-center rounded-2xl bg-slate-100 p-3 text-center">
                                <svg
                                    aria-hidden="true"
                                    className="h-7 w-7 text-[#10B981]"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2.4"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                >
                                    <path d="M7 3v8M4 3v5a3 3 0 0 0 6 0V3M7 11v10" />
                                    <path d="M17 21V3c-2.5 1.5-3.5 4-3.5 8 0 1.7 1 2.5 3.5 2.5" />
                                </svg>
                                <span className="mt-2 text-xs font-semibold leading-tight text-[#334155]">
                                    Kantin
                                    <br />
                                    Pusat
                                </span>
                            </div>

                            <div className="min-w-0 flex-1">
                                <CanteenFloorPreview />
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
