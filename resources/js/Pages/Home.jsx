import ApplicationLogo from '@/Components/ApplicationLogo';
import {
    BottomEditorialBackdrop,
    HeadlineSwoosh,
    HeroWaveMask,
    SpaceCategoryIcon,
} from '@/Components/Landing/LandingIllustrations';
import { MobileBottomNav, MobileDrawer } from '@/Components/ResponsiveNav';
import Toast from '@/Components/UI/Toast';
import {
    BACKOFFICE_SWR,
    CATALOG_SWR,
    USER_SWR,
} from '@/lib/navigationCache';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';

const SHORT_DATE_FORMATTER = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});

function formatShortDate(isoDate) {
    if (!isoDate) {
        return 'Pilih tanggal';
    }
    const parts = isoDate.split('-').map(Number);
    if (parts.length !== 3 || parts.some(Number.isNaN)) {
        return isoDate;
    }
    const date = new Date(parts[0], parts[1] - 1, parts[2]);
    return SHORT_DATE_FORMATTER.format(date);
}

function getInitials(name = '') {
    const parts = name.trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) {
        return 'CS';
    }
    if (parts.length === 1) {
        return parts[0].slice(0, 2).toUpperCase();
    }
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
}

function resolveFacilityPhoto(facility, fallbackVariant = 'classroom') {
    const url = facility?.cover_url;
    const isSeededGradientPlaceholder =
        typeof url === 'string' &&
        /\/storage\/facilities\/(untidar|demo)\//i.test(url);

    if (url && !isSeededGradientPlaceholder) {
        return url;
    }

    const slug = (facility?.type?.slug ?? '').toLowerCase();
    const name = (facility?.name ?? '').toLowerCase();

    if (
        fallbackVariant === 'auditorium' ||
        slug.includes('aula') ||
        name.includes('auditorium') ||
        name.includes('aula')
    ) {
        return '/images/landing/space-auditorium.webp';
    }

    if (
        fallbackVariant === 'meeting' ||
        slug.includes('seminar') ||
        slug.includes('studio') ||
        name.includes('rapat') ||
        name.includes('senat') ||
        name.includes('seminar')
    ) {
        return '/images/landing/space-meeting.webp';
    }

    return '/images/landing/space-classroom.webp';
}

function resolveCategoryVariant(facility) {
    const slug = (facility?.type?.slug ?? '').toLowerCase();
    const name = (facility?.name ?? '').toLowerCase();

    if (
        slug.includes('aula') ||
        name.includes('auditorium') ||
        name.includes('aula')
    ) {
        return 'auditorium';
    }

    if (
        slug.includes('seminar') ||
        name.includes('rapat') ||
        name.includes('senat') ||
        name.includes('seminar')
    ) {
        return 'meeting';
    }

    return 'classroom';
}

function formatAmenitySummary(facility) {
    const parts = [];
    if (facility?.capacity) {
        parts.push(`Hingga ${facility.capacity} orang`);
    }

    const amenityLabels = (facility?.amenities ?? [])
        .map((item) => {
            const val = item?.value ?? '';
            if (val === 'ac') {
                return 'AC';
            }
            if (val === 'projector') {
                return 'Proyektor';
            }
            if (val === 'wifi') {
                return 'Wi-Fi';
            }
            if (val === 'sound_system') {
                return 'Audio';
            }
            if (val === 'computer') {
                return 'Komputer';
            }
            return item?.label ?? '';
        })
        .filter(Boolean);

    parts.push(...amenityLabels.slice(0, 2));

    return parts.join(' • ');
}

function buildPopularCards(facilities = [], canteens = []) {
    const usedIds = new Set();
    const pickFacility = (predicate) => {
        const found = facilities.find(
            (item) => !usedIds.has(item.id) && predicate(item),
        );
        if (found) {
            usedIds.add(found.id);
        }
        return found ?? null;
    };

    const auditorium =
        pickFacility(
            (f) =>
                (f.type?.slug ?? '').includes('aula') ||
                (f.name ?? '').toLowerCase().includes('auditorium'),
        ) ?? pickFacility(() => true);

    const meeting =
        pickFacility(
            (f) =>
                (f.type?.slug ?? '').includes('seminar') ||
                (f.name ?? '').toLowerCase().includes('rapat') ||
                (f.name ?? '').toLowerCase().includes('senat'),
        ) ?? pickFacility(() => true);

    const classroom =
        pickFacility(
            (f) =>
                (f.type?.slug ?? '').includes('kelas') ||
                (f.type?.slug ?? '').includes('perpustakaan') ||
                (f.type?.slug ?? '').includes('lab'),
        ) ?? pickFacility(() => true);

    const cards = [];

    if (auditorium) {
        cards.push({
            key: `facility-${auditorium.id}`,
            href: route('facilities.show', auditorium.id),
            image: resolveFacilityPhoto(auditorium, 'auditorium'),
            imageAlt: `Foto ${auditorium.name}`,
            title: auditorium.name,
            specs: formatAmenitySummary(auditorium),
            variant: 'auditorium',
            isMostPopular: true,
            statusHighlight: 'Unggulan',
            statusDetail: auditorium.building?.code
                ? `(${auditorium.building.code})`
                : '(Aula Utama)',
            topLabel: 'Akses Civitas',
            mainValue: 'Gratis',
            unit: '/ sesi',
        });
    }

    if (meeting) {
        cards.push({
            key: `facility-${meeting.id}`,
            href: route('facilities.show', meeting.id),
            image: resolveFacilityPhoto(meeting, 'meeting'),
            imageAlt: `Foto ${meeting.name}`,
            title: meeting.name,
            specs: formatAmenitySummary(meeting),
            variant: 'meeting',
            isMostPopular: false,
            statusHighlight: meeting.requires_approval ? 'Terjadwal' : 'Instan',
            statusDetail: meeting.building?.code
                ? `(${meeting.building.code})`
                : '(Rapat & Seminar)',
            topLabel: 'Akses Civitas',
            mainValue: 'Gratis',
            unit: '/ sesi',
        });
    }

    if (classroom) {
        cards.push({
            key: `facility-${classroom.id}`,
            href: route('facilities.show', classroom.id),
            image: resolveFacilityPhoto(classroom, 'classroom'),
            imageAlt: `Foto ${classroom.name}`,
            title: classroom.name,
            specs: formatAmenitySummary(classroom),
            variant: 'classroom',
            isMostPopular: false,
            statusHighlight: classroom.requires_approval
                ? 'Tersedia'
                : 'Instan',
            statusDetail: classroom.building?.code
                ? `(${classroom.building.code})`
                : '(Ruang Belajar)',
            topLabel: 'Akses Civitas',
            mainValue: 'Gratis',
            unit: '/ sesi',
        });
    }

    const primaryCanteen = canteens[0] ?? null;

    if (primaryCanteen) {
        const timeRange =
            primaryCanteen.open_time && primaryCanteen.close_time
                ? `${primaryCanteen.open_time}–${primaryCanteen.close_time}`
                : 'Area Makan';
        cards.push({
            key: `canteen-${primaryCanteen.id}`,
            href: route('canteens.show', primaryCanteen.id),
            image: '/images/landing/space-canteen.webp',
            imageAlt: `Foto ${primaryCanteen.name}`,
            title: primaryCanteen.name,
            specs: `${primaryCanteen.tables_count} meja aktif • ${timeRange}`,
            variant: 'canteen',
            isMostPopular: false,
            statusHighlight: 'Auto-Approve',
            statusDetail: `(${primaryCanteen.slots_count} slot)`,
            topLabel: 'Booking Meja',
            mainValue: 'Gratis',
            unit: '/ slot',
        });
    } else {
        const fourth = pickFacility(() => true);
        if (fourth) {
            cards.push({
                key: `facility-${fourth.id}`,
                href: route('facilities.show', fourth.id),
                image: resolveFacilityPhoto(fourth, 'classroom'),
                imageAlt: `Foto ${fourth.name}`,
                title: fourth.name,
                specs: formatAmenitySummary(fourth),
                variant: resolveCategoryVariant(fourth),
                isMostPopular: false,
                statusHighlight: 'Tersedia',
                statusDetail: fourth.building?.code
                    ? `(${fourth.building.code})`
                    : '(Kampus)',
                topLabel: 'Akses Civitas',
                mainValue: 'Gratis',
                unit: '/ sesi',
            });
        }
    }

    return cards;
}

export default function Home({
    canLogin = true,
    canRegister = true,
    facilities = [],
    types = [],
    buildings = [],
    canteens = [],
}) {
    const { props } = usePage();
    const { auth, flash, unreadNotificationsCount = 0 } = props;

    const user = auth?.user ?? null;
    const roles = user?.roles ?? [];
    const permissions = user?.permissions ?? [];
    const isAdmin = roles.includes('Admin');
    const canApprove = isAdmin || roles.includes('Manager');
    const canVerifyCanteen = permissions.includes('canteen.verify');

    const [isDark, setIsDark] = useState(false);
    const [browseOpen, setBrowseOpen] = useState(false);
    const [helpOpen, setHelpOpen] = useState(false);
    const [userMenuOpen, setUserMenuOpen] = useState(false);
    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);

    // Hero search bar state
    const [selectedNeed, setSelectedNeed] = useState('');
    const [selectedDate, setSelectedDate] = useState('');
    const [selectedBuilding, setSelectedBuilding] = useState('');
    const dateInputRef = useRef(null);

    // Below-the-fold catalog explorer state
    const [activeType, setActiveType] = useState('');
    const [sortBy, setSortBy] = useState('capacity_desc');

    const browseRef = useRef(null);
    const helpRef = useRef(null);
    const userMenuRef = useRef(null);

    const closeMobileMenu = useCallback(() => setMobileMenuOpen(false), []);
    const toggleMobileMenu = useCallback(
        () => setMobileMenuOpen((open) => !open),
        [],
    );

    useEffect(() => {
        return router.on('start', () => {
            setBrowseOpen(false);
            setHelpOpen(false);
            setUserMenuOpen(false);
            setMobileMenuOpen(false);
        });
    }, []);

    useEffect(() => {
        const handleClickOutside = (event) => {
            if (
                browseRef.current &&
                !browseRef.current.contains(event.target)
            ) {
                setBrowseOpen(false);
            }
            if (helpRef.current && !helpRef.current.contains(event.target)) {
                setHelpOpen(false);
            }
            if (
                userMenuRef.current &&
                !userMenuRef.current.contains(event.target)
            ) {
                setUserMenuOpen(false);
            }
        };

        const handleEsc = (event) => {
            if (event.key === 'Escape') {
                setBrowseOpen(false);
                setHelpOpen(false);
                setUserMenuOpen(false);
            }
        };

        document.addEventListener('mousedown', handleClickOutside);
        document.addEventListener('keydown', handleEsc);

        return () => {
            document.removeEventListener('mousedown', handleClickOutside);
            document.removeEventListener('keydown', handleEsc);
        };
    }, []);

    const popularCards = useMemo(
        () => buildPopularCards(facilities, canteens),
        [facilities, canteens],
    );

    const explorerFacilities = useMemo(() => {
        const filtered = facilities.filter((facility) => {
            if (activeType && facility.type?.slug !== activeType) {
                return false;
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

        return sorted.slice(0, 8);
    }, [facilities, activeType, sortBy]);

    const handleSearchSubmit = (event) => {
        event.preventDefault();

        if (selectedNeed === '__canteen__') {
            router.get(route('canteens.index'));
            return;
        }

        const params = {};
        if (selectedNeed) {
            params.type = selectedNeed;
        }
        if (selectedBuilding) {
            params.building = selectedBuilding;
        }
        if (selectedDate) {
            params.date = selectedDate;
        }

        router.get(route('facilities.index'), params);
    };

    const scrollToSection = (id) => {
        setHelpOpen(false);
        setBrowseOpen(false);
        const target = document.getElementById(id);
        if (target) {
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    };

    return (
        <div
            className={`min-h-screen w-full overflow-x-clip transition-colors duration-300 ${
                isDark
                    ? 'bg-[#0B1220] text-slate-100'
                    : 'bg-[#FAFBFD] text-[#0F172A]'
            }`}
        >
            <Head title="Beranda" />

            <a
                href="#main-content"
                className="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-[#2563EB] focus:px-4 py-2 text-sm font-semibold text-white shadow-md"
            >
                Lewati ke konten utama
            </a>

            {/* Global Flash Toasts */}
            {(flash?.success || flash?.error || flash?.warning) && (
                <div className="fixed right-4 top-20 z-50 w-full max-w-sm space-y-2">
                    {flash?.success && (
                        <Toast variant="success" message={flash.success} />
                    )}
                    {flash?.warning && (
                        <Toast variant="warning" message={flash.warning} />
                    )}
                    {flash?.error && (
                        <Toast
                            variant="error"
                            message={flash.error}
                            autoDismiss={false}
                        />
                    )}
                </div>
            )}

            {/* ============================================================== */}
            {/* HERO CANVAS (Full-Bleed Twilight Campus + Frosted Diagonal)    */}
            {/* ============================================================== */}
            <div
                className={`relative overflow-hidden ${
                    isDark
                        ? 'bg-gradient-to-br from-[#0F172A] via-[#111C33] to-[#172554]'
                        : 'bg-gradient-to-br from-[#EDF3FF] via-[#F6F9FF] to-[#FFF9F0]'
                }`}
            >
                {/* Right-side Architectural Twilight Campus Building Photo */}
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-0 z-0 w-full"
                >
                    <img
                        src="/images/landing/hero-campus.webp"
                        alt=""
                        fetchPriority="high"
                        decoding="async"
                        className="h-full w-full object-cover object-[80%_bottom] opacity-25 sm:opacity-35 lg:opacity-100"
                        style={{
                            WebkitMaskImage:
                                'linear-gradient(114deg, transparent 0%, transparent 33%, rgba(0,0,0,0.38) 44%, rgba(0,0,0,0.92) 55%, #000000 66%)',
                            maskImage:
                                'linear-gradient(114deg, transparent 0%, transparent 33%, rgba(0,0,0,0.38) 44%, rgba(0,0,0,0.92) 55%, #000000 66%)',
                        }}
                    />

                    {/* Soft twilight top-right readability scrim for nav pills */}
                    <div
                        className="absolute inset-x-0 top-0 h-24"
                        style={{
                            background: isDark
                                ? 'linear-gradient(180deg, rgba(11,18,32,0.58) 0%, rgba(11,18,32,0) 100%)'
                                : 'linear-gradient(180deg, rgba(30,58,138,0.22) 0%, rgba(30,58,138,0) 100%)',
                        }}
                    />
                </div>

                {/* Translucent Diagonal Architectural Frosted Planes (Left/Center) */}
                <svg
                    aria-hidden="true"
                    viewBox="0 0 1440 640"
                    fill="none"
                    preserveAspectRatio="none"
                    className="pointer-events-none absolute inset-0 z-[1] h-full w-full"
                >
                    <defs>
                        <linearGradient
                            id="heroDiagonalLeft"
                            x1="0"
                            y1="0"
                            x2="780"
                            y2="640"
                            gradientUnits="userSpaceOnUse"
                        >
                            <stop
                                offset="0%"
                                stopColor={isDark ? '#0F172A' : '#EAF1FF'}
                                stopOpacity={isDark ? '0.96' : '0.95'}
                            />
                            <stop
                                offset="62%"
                                stopColor={isDark ? '#0F172A' : '#F8FAFF'}
                                stopOpacity={isDark ? '0.90' : '0.90'}
                            />
                            <stop
                                offset="100%"
                                stopColor={isDark ? '#111827' : '#FFF8EE'}
                                stopOpacity={isDark ? '0.82' : '0.88'}
                            />
                        </linearGradient>
                        <linearGradient
                            id="heroBeamBlue"
                            x1="360"
                            y1="0"
                            x2="180"
                            y2="640"
                            gradientUnits="userSpaceOnUse"
                        >
                            <stop
                                offset="0%"
                                stopColor={isDark ? '#1E3A8A' : '#CFE0FF'}
                                stopOpacity={isDark ? '0.32' : '0.45'}
                            />
                            <stop
                                offset="100%"
                                stopColor={isDark ? '#1E3A8A' : '#E0ECFF'}
                                stopOpacity="0"
                            />
                        </linearGradient>
                        <linearGradient
                            id="heroBeamFrost"
                            x1="700"
                            y1="0"
                            x2="420"
                            y2="640"
                            gradientUnits="userSpaceOnUse"
                        >
                            <stop
                                offset="0%"
                                stopColor={isDark ? '#1E293B' : '#FFFFFF'}
                                stopOpacity={isDark ? '0.45' : '0.68'}
                            />
                            <stop
                                offset="68%"
                                stopColor={isDark ? '#1E293B' : '#F8FAFF'}
                                stopOpacity={isDark ? '0.2' : '0.42'}
                            />
                            <stop
                                offset="100%"
                                stopColor={isDark ? '#1E293B' : '#FFFFFF'}
                                stopOpacity="0"
                            />
                        </linearGradient>
                    </defs>

                    {/* Primary luminous left backdrop polygon */}
                    <polygon
                        points="0,0 595,0 325,640 0,640"
                        fill="url(#heroDiagonalLeft)"
                    />

                    {/* Soft diagonal ice-blue glass stripe */}
                    <polygon
                        points="450,0 570,0 300,640 180,640"
                        fill="url(#heroBeamBlue)"
                    />

                    {/* Wide translucent white crystalline wedge overlapping sky */}
                    <polygon
                        points="560,0 1005,0 645,640 285,640"
                        fill="url(#heroBeamFrost)"
                    />
                </svg>

                {/* ========================================================== */}
                {/* TOP NAVIGATION BAR (Transparent Overlay on Hero)           */}
                {/* ========================================================== */}
                <header className="relative z-30">
                    <div className="mx-auto flex h-[68px] max-w-[1360px] items-center justify-between px-4 sm:px-8 lg:px-12">
                        {/* Brand Logo */}
                        <Link
                            href="/"
                            prefetch={['mount', 'hover']}
                            cacheFor={CATALOG_SWR}
                            className="flex items-center gap-2.5 text-[19px] font-extrabold tracking-tight transition-opacity hover:opacity-90"
                        >
                            <ApplicationLogo
                                alt=""
                                className="h-9 w-9 shrink-0 object-contain drop-shadow-sm"
                            />
                            <span
                                className={
                                    isDark ? 'text-white' : 'text-[#0F172A]'
                                }
                            >
                                Campus
                                <span className="text-[#2563EB]">Space</span>
                            </span>
                        </Link>

                        {/* Center Navigation Pills */}
                        <nav
                            aria-label="Navigasi utama"
                            className="hidden items-center gap-1 md:flex lg:gap-2"
                        >
                            <Link
                                href="/"
                                prefetch={['mount', 'hover']}
                                cacheFor={CATALOG_SWR}
                                aria-current="page"
                                className={`rounded-full px-5 py-1.5 text-[14px] font-semibold transition ${
                                    isDark
                                        ? 'bg-[#2563EB]/25 text-[#93C5FD] ring-1 ring-[#60A5FA]/30'
                                        : 'bg-[#D7E6FE]/90 text-[#1D4ED8] shadow-[inset_0_1px_0_rgba(255,255,255,0.75)]'
                                }`}
                            >
                                Beranda
                            </Link>

                            {/* Jelajah Ruang Dropdown */}
                            <div ref={browseRef} className="relative">
                                <button
                                    type="button"
                                    onClick={() => {
                                        setBrowseOpen((open) => !open);
                                        setHelpOpen(false);
                                    }}
                                    aria-expanded={browseOpen}
                                    aria-haspopup="menu"
                                    className={`inline-flex items-center gap-1.5 rounded-full px-4 py-1.5 text-[14px] font-medium transition ${
                                        isDark
                                            ? 'text-slate-200 hover:bg-white/10 hover:text-white'
                                            : 'text-[#1E293B] hover:bg-white/60 hover:text-[#1D4ED8]'
                                    }`}
                                >
                                    <span>Jelajah Ruang</span>
                                    <svg
                                        aria-hidden="true"
                                        className={`h-3.5 w-3.5 transition-transform duration-200 ${
                                            browseOpen ? 'rotate-180' : ''
                                        }`}
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2.2"
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                    >
                                        <path d="M6 9l6 6 6-6" />
                                    </svg>
                                </button>

                                {browseOpen && (
                                    <div
                                        role="menu"
                                        className={`absolute left-0 mt-2.5 w-60 origin-top-left rounded-2xl border p-2 shadow-xl backdrop-blur-md ${
                                            isDark
                                                ? 'border-slate-700 bg-slate-900/95 text-slate-100'
                                                : 'border-slate-200/90 bg-white/95 text-[#0F172A]'
                                        }`}
                                    >
                                        <Link
                                            href={route('facilities.index')}
                                            prefetch="hover"
                                            cacheFor={CATALOG_SWR}
                                            role="menuitem"
                                            className={`flex items-center justify-between rounded-xl px-3 py-2 text-sm font-semibold transition ${
                                                isDark
                                                    ? 'hover:bg-slate-800'
                                                    : 'hover:bg-[#EFF6FF] hover:text-[#1D4ED8]'
                                            }`}
                                        >
                                            <span>Semua Ruangan</span>
                                            <span className="text-xs opacity-60">
                                                →
                                            </span>
                                        </Link>
                                        <Link
                                            href={route('canteens.index')}
                                            prefetch="hover"
                                            cacheFor={CATALOG_SWR}
                                            role="menuitem"
                                            className={`flex items-center justify-between rounded-xl px-3 py-2 text-sm font-semibold transition ${
                                                isDark
                                                    ? 'hover:bg-slate-800'
                                                    : 'hover:bg-emerald-50 hover:text-[#0F766E]'
                                            }`}
                                        >
                                            <span>Kantin Kampus</span>
                                            <span className="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-[#047857]">
                                                Auto
                                            </span>
                                        </Link>

                                        {types.length > 0 && (
                                            <>
                                                <div
                                                    className={`my-1.5 border-t ${
                                                        isDark
                                                            ? 'border-slate-800'
                                                            : 'border-slate-100'
                                                    }`}
                                                />
                                                <p className="px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                                    Kategori Fasilitas
                                                </p>
                                                <div className="max-h-52 overflow-y-auto">
                                                    {types.map((type) => (
                                                        <Link
                                                            key={type.id}
                                                            href={route(
                                                                'facilities.index',
                                                                {
                                                                    type: type.slug,
                                                                },
                                                            )}
                                                            prefetch="hover"
                                                            cacheFor={
                                                                CATALOG_SWR
                                                            }
                                                            role="menuitem"
                                                            className={`block rounded-xl px-3 py-1.5 text-sm font-medium transition ${
                                                                isDark
                                                                    ? 'text-slate-300 hover:bg-slate-800 hover:text-white'
                                                                    : 'text-[#475569] hover:bg-slate-50 hover:text-[#0F172A]'
                                                            }`}
                                                        >
                                                            {type.name}
                                                        </Link>
                                                    ))}
                                                </div>
                                            </>
                                        )}
                                    </div>
                                )}
                            </div>

                            <Link
                                href={route('canteens.index')}
                                prefetch={['mount', 'hover']}
                                cacheFor={CATALOG_SWR}
                                className={`rounded-full px-4 py-1.5 text-[14px] font-medium transition ${
                                    isDark
                                        ? 'text-slate-200 hover:bg-white/10 hover:text-white'
                                        : 'text-[#1E293B] hover:bg-white/60 hover:text-[#1D4ED8]'
                                }`}
                            >
                                Kantin
                            </Link>

                            {/* Bantuan / Panduan Dropdown */}
                            <div ref={helpRef} className="relative">
                                <button
                                    type="button"
                                    onClick={() => {
                                        setHelpOpen((open) => !open);
                                        setBrowseOpen(false);
                                    }}
                                    aria-expanded={helpOpen}
                                    aria-haspopup="menu"
                                    className={`inline-flex items-center gap-1.5 rounded-full px-4 py-1.5 text-[14px] font-medium transition ${
                                        isDark
                                            ? 'text-slate-200 hover:bg-white/10 hover:text-white'
                                            : 'text-[#1E293B] hover:bg-white/60 hover:text-[#1D4ED8]'
                                    }`}
                                >
                                    <span>Panduan</span>
                                    <svg
                                        aria-hidden="true"
                                        className={`h-3.5 w-3.5 transition-transform duration-200 ${
                                            helpOpen ? 'rotate-180' : ''
                                        }`}
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2.2"
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                    >
                                        <path d="M6 9l6 6 6-6" />
                                    </svg>
                                </button>

                                {helpOpen && (
                                    <div
                                        role="menu"
                                        className={`absolute left-0 mt-2.5 w-56 origin-top-left rounded-2xl border p-2 shadow-xl backdrop-blur-md ${
                                            isDark
                                                ? 'border-slate-700 bg-slate-900/95 text-slate-100'
                                                : 'border-slate-200/90 bg-white/95 text-[#0F172A]'
                                        }`}
                                    >
                                        <button
                                            type="button"
                                            role="menuitem"
                                            onClick={() =>
                                                scrollToSection('cara-booking')
                                            }
                                            className={`block w-full rounded-xl px-3 py-2 text-left text-sm font-medium transition ${
                                                isDark
                                                    ? 'text-slate-200 hover:bg-slate-800'
                                                    : 'text-[#334155] hover:bg-slate-50 hover:text-[#1D4ED8]'
                                            }`}
                                        >
                                            Cara Reservasi Ruangan
                                        </button>
                                        <button
                                            type="button"
                                            role="menuitem"
                                            onClick={() =>
                                                scrollToSection('kantin-kampus')
                                            }
                                            className={`block w-full rounded-xl px-3 py-2 text-left text-sm font-medium transition ${
                                                isDark
                                                    ? 'text-slate-200 hover:bg-slate-800'
                                                    : 'text-[#334155] hover:bg-slate-50 hover:text-[#1D4ED8]'
                                            }`}
                                        >
                                            Panduan Booking Kantin
                                        </button>
                                        <button
                                            type="button"
                                            role="menuitem"
                                            onClick={() =>
                                                scrollToSection('jelajah-ruang')
                                            }
                                            className={`block w-full rounded-xl px-3 py-2 text-left text-sm font-medium transition ${
                                                isDark
                                                    ? 'text-slate-200 hover:bg-slate-800'
                                                    : 'text-[#334155] hover:bg-slate-50 hover:text-[#1D4ED8]'
                                            }`}
                                        >
                                            Filter Kategori Cepat
                                        </button>
                                    </div>
                                )}
                            </div>

                            {user && (
                                <Link
                                    href={route('bookings.index')}
                                    prefetch="hover"
                                    cacheFor={USER_SWR}
                                    className={`rounded-full px-4 py-1.5 text-[14px] font-medium transition ${
                                        isDark
                                            ? 'text-slate-200 hover:bg-white/10 hover:text-white'
                                            : 'text-[#1E293B] hover:bg-white/60 hover:text-[#1D4ED8]'
                                    }`}
                                >
                                    Booking Saya
                                </Link>
                            )}
                        </nav>

                        {/* Right Controls (Theme Toggle + Divider + Auth/User Pills) */}
                        <div className="hidden items-center gap-3 md:flex">
                            <button
                                type="button"
                                onClick={() => setIsDark((prev) => !prev)}
                                aria-label={
                                    isDark
                                        ? 'Aktifkan mode terang'
                                        : 'Aktifkan mode gelap'
                                }
                                title={
                                    isDark
                                        ? 'Ganti ke mode terang'
                                        : 'Ganti ke mode gelap'
                                }
                                className="inline-flex h-9 w-9 items-center justify-center rounded-full text-slate-600 transition hover:bg-white/20 hover:text-[#2563EB] lg:text-white/95 lg:hover:text-white"
                            >
                                {isDark ? (
                                    <svg
                                        aria-hidden="true"
                                        className="h-[19px] w-[19px]"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="1.9"
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                    >
                                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z" />
                                    </svg>
                                ) : (
                                    <svg
                                        aria-hidden="true"
                                        className="h-[19px] w-[19px]"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="1.9"
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                    >
                                        <circle cx="12" cy="12" r="4" />
                                        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
                                    </svg>
                                )}
                            </button>

                            <span
                                aria-hidden="true"
                                className="h-5 w-px bg-slate-300/80 lg:bg-white/40"
                            />

                            {user ? (
                                <>
                                    <Link
                                        href={route('notifications.index')}
                                        prefetch="hover"
                                        cacheFor={USER_SWR}
                                        aria-label={
                                            unreadNotificationsCount > 0
                                                ? `Notifikasi (${unreadNotificationsCount} belum dibaca)`
                                                : 'Notifikasi'
                                        }
                                        className="relative inline-flex h-9 w-9 items-center justify-center rounded-full text-slate-700 transition hover:bg-white/20 lg:text-white"
                                    >
                                        <svg
                                            aria-hidden="true"
                                            className="h-5 w-5"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            strokeWidth="1.9"
                                            strokeLinecap="round"
                                            strokeLinejoin="round"
                                        >
                                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
                                            <path d="M13.73 21a2 2 0 0 1-3.46 0" />
                                        </svg>
                                        {unreadNotificationsCount > 0 && (
                                            <span className="absolute right-1.5 top-1.5 h-2.5 w-2.5 rounded-full bg-[#EF4444] ring-2 ring-white" />
                                        )}
                                    </Link>

                                    <div ref={userMenuRef} className="relative">
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setUserMenuOpen((open) => !open)
                                            }
                                            aria-expanded={userMenuOpen}
                                            aria-haspopup="menu"
                                            className="flex items-center gap-2 rounded-full border border-white/50 bg-white/85 py-1 pl-1 pr-3 text-sm font-semibold text-[#0F172A] shadow-sm backdrop-blur-md transition hover:bg-white"
                                        >
                                            {user.avatar_url ? (
                                                <img
                                                    src={user.avatar_url}
                                                    alt=""
                                                    decoding="async"
                                                    className="h-8 w-8 rounded-full object-cover"
                                                />
                                            ) : (
                                                <span className="inline-flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-[#2563EB] to-[#0F766E] text-xs font-bold text-white">
                                                    {getInitials(user.name)}
                                                </span>
                                            )}
                                            <span className="max-w-[110px] truncate text-xs font-bold">
                                                {user.name}
                                            </span>
                                            <svg
                                                aria-hidden="true"
                                                className={`h-3.5 w-3.5 text-slate-500 transition-transform ${
                                                    userMenuOpen
                                                        ? 'rotate-180'
                                                        : ''
                                                }`}
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                strokeWidth="2.2"
                                            >
                                                <path d="M6 9l6 6 6-6" />
                                            </svg>
                                        </button>

                                        {userMenuOpen && (
                                            <div
                                                role="menu"
                                                className="absolute right-0 mt-2.5 w-56 origin-top-right rounded-2xl border border-[#E2E8F0] bg-white py-2 text-[#0F172A] shadow-xl"
                                            >
                                                <div className="border-b border-[#E2E8F0] px-4 py-2.5">
                                                    <p className="truncate text-sm font-bold">
                                                        {user.name}
                                                    </p>
                                                    <p className="truncate text-xs text-[#64748B]">
                                                        {user.email}
                                                    </p>
                                                </div>

                                                <div className="py-1">
                                                    <Link
                                                        href={route(
                                                            'dashboard',
                                                        )}
                                                        prefetch="hover"
                                                        cacheFor={USER_SWR}
                                                        role="menuitem"
                                                        className="block px-4 py-2 text-sm font-medium text-[#334155] transition hover:bg-slate-50 hover:text-[#1D4ED8]"
                                                    >
                                                        Dashboard
                                                    </Link>
                                                    <Link
                                                        href={route(
                                                            'bookings.index',
                                                        )}
                                                        prefetch="hover"
                                                        cacheFor={USER_SWR}
                                                        role="menuitem"
                                                        className="block px-4 py-2 text-sm font-medium text-[#334155] transition hover:bg-slate-50 hover:text-[#1D4ED8]"
                                                    >
                                                        Booking Saya
                                                    </Link>
                                                    {canVerifyCanteen && (
                                                        <Link
                                                            href={route(
                                                                'canteen.scanner.index',
                                                            )}
                                                            prefetch="hover"
                                                            cacheFor={
                                                                BACKOFFICE_SWR
                                                            }
                                                            role="menuitem"
                                                            className="block px-4 py-2 text-sm font-medium text-[#334155] transition hover:bg-slate-50 hover:text-[#1D4ED8]"
                                                        >
                                                            Scanner Kantin
                                                        </Link>
                                                    )}
                                                    <Link
                                                        href={route(
                                                            'profile.edit',
                                                        )}
                                                        prefetch="hover"
                                                        cacheFor={USER_SWR}
                                                        role="menuitem"
                                                        className="block px-4 py-2 text-sm font-medium text-[#334155] transition hover:bg-slate-50 hover:text-[#1D4ED8]"
                                                    >
                                                        Profil
                                                    </Link>
                                                    {canApprove && (
                                                        <Link
                                                            href={route(
                                                                'manager.index',
                                                            )}
                                                            prefetch="hover"
                                                            cacheFor={
                                                                BACKOFFICE_SWR
                                                            }
                                                            role="menuitem"
                                                            className="block px-4 py-2 text-sm font-medium text-[#334155] transition hover:bg-slate-50 hover:text-[#1D4ED8]"
                                                        >
                                                            Panel Manager
                                                        </Link>
                                                    )}
                                                    {isAdmin && (
                                                        <Link
                                                            href={route(
                                                                'admin.index',
                                                            )}
                                                            prefetch="hover"
                                                            cacheFor={
                                                                BACKOFFICE_SWR
                                                            }
                                                            role="menuitem"
                                                            className="block px-4 py-2 text-sm font-medium text-[#334155] transition hover:bg-slate-50 hover:text-[#1D4ED8]"
                                                        >
                                                            Panel Admin
                                                        </Link>
                                                    )}
                                                </div>

                                                <div className="border-t border-[#E2E8F0] pt-1">
                                                    <Link
                                                        href={route('logout')}
                                                        method="post"
                                                        as="button"
                                                        role="menuitem"
                                                        onSuccess={() =>
                                                            router.flushAll()
                                                        }
                                                        className="block w-full px-4 py-2 text-left text-sm font-semibold text-[#B91C1C] transition hover:bg-red-50"
                                                    >
                                                        Keluar
                                                    </Link>
                                                </div>
                                            </div>
                                        )}
                                    </div>
                                </>
                            ) : (
                                <>
                                    {canLogin && (
                                        <Link
                                            href={route('login')}
                                            prefetch="hover"
                                            cacheFor={CATALOG_SWR}
                                            className={`rounded-full border px-5 py-2 text-[13.5px] font-semibold backdrop-blur-md transition ${
                                                isDark
                                                    ? 'border-white/40 bg-white/10 text-white hover:bg-white/20'
                                                    : 'border-slate-300/90 bg-white/75 text-[#0F172A] hover:bg-white lg:border-white/65 lg:bg-white/15 lg:text-white lg:hover:bg-white/25'
                                            }`}
                                        >
                                            Masuk
                                        </Link>
                                    )}
                                    {canRegister && (
                                        <Link
                                            href={route('register')}
                                            prefetch="hover"
                                            cacheFor={CATALOG_SWR}
                                            className="rounded-full bg-[#2563EB] px-5 py-2 text-[13.5px] font-semibold text-white shadow-[0_8px_22px_rgba(37,99,235,0.4)] transition hover:bg-[#1D4ED8]"
                                        >
                                            Daftar
                                        </Link>
                                    )}
                                </>
                            )}
                        </div>

                        {/* Mobile Right Actions */}
                        <div className="flex items-center gap-2 md:hidden">
                            <button
                                type="button"
                                onClick={() => setIsDark((prev) => !prev)}
                                aria-label="Ganti tema"
                                className={`inline-flex h-10 w-10 items-center justify-center rounded-xl border ${
                                    isDark
                                        ? 'border-slate-700 bg-slate-800/80 text-slate-200'
                                        : 'border-white/80 bg-white/80 text-[#475569]'
                                }`}
                            >
                                {isDark ? (
                                    <svg
                                        aria-hidden="true"
                                        className="h-5 w-5"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="1.9"
                                    >
                                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z" />
                                    </svg>
                                ) : (
                                    <svg
                                        aria-hidden="true"
                                        className="h-5 w-5"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="1.9"
                                    >
                                        <circle cx="12" cy="12" r="4" />
                                        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
                                    </svg>
                                )}
                            </button>

                            <button
                                type="button"
                                onClick={toggleMobileMenu}
                                aria-expanded={mobileMenuOpen}
                                aria-controls="mobile-nav"
                                aria-label="Toggle navigasi"
                                className={`inline-flex h-10 w-10 items-center justify-center rounded-xl border ${
                                    isDark
                                        ? 'border-slate-700 bg-slate-800/80 text-slate-200'
                                        : 'border-white/80 bg-white/85 text-[#0F172A] shadow-sm'
                                }`}
                            >
                                <svg
                                    aria-hidden="true"
                                    className="h-5 w-5"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                >
                                    {mobileMenuOpen ? (
                                        <path
                                            strokeLinecap="round"
                                            strokeLinejoin="round"
                                            d="M6 18L18 6M6 6l12 12"
                                        />
                                    ) : (
                                        <path
                                            strokeLinecap="round"
                                            strokeLinejoin="round"
                                            d="M4 6h16M4 12h16M4 18h16"
                                        />
                                    )}
                                </svg>
                            </button>
                        </div>
                    </div>

                    <MobileDrawer
                        open={mobileMenuOpen}
                        onClose={closeMobileMenu}
                        user={user}
                        isAdmin={isAdmin}
                        canApprove={canApprove}
                        canVerifyCanteen={canVerifyCanteen}
                        unreadNotificationsCount={unreadNotificationsCount}
                    />
                </header>

                {/* ========================================================== */}
                {/* HERO CONTENT AREA                                          */}
                {/* ========================================================== */}
                <section className="relative z-20 mx-auto max-w-[1360px] px-4 pb-16 pt-3 sm:px-8 sm:pb-20 sm:pt-5 lg:px-12 lg:pb-20 lg:pt-5">
                    <div className="max-w-[770px]">
                        {/* Eyebrow Pill */}
                        <div
                            className={`inline-flex items-center gap-2 rounded-full border px-4 py-1.5 text-xs font-medium shadow-[0_4px_18px_rgba(37,99,235,0.08)] backdrop-blur-sm ${
                                isDark
                                    ? 'border-slate-700/80 bg-slate-900/75 text-slate-200'
                                    : 'border-[#DCE8FD] bg-white/90 text-[#334155]'
                            }`}
                        >
                            <svg
                                aria-hidden="true"
                                className="h-3.5 w-3.5 text-[#3B82F6]"
                                viewBox="0 0 24 24"
                                fill="currentColor"
                            >
                                <path d="M12 2L14.4 9.6L22 12L14.4 14.4L12 22L9.6 14.4L2 12L9.6 9.6L12 2Z" />
                            </svg>
                            <span>Cari • Reservasi • Siap Pakai</span>
                        </div>

                        {/* Hero Headline with Signature Blue Accented Word + Swoosh */}
                        <h1
                            className={`mt-4 font-display text-[32px] font-extrabold leading-[1.08] tracking-[-0.032em] sm:text-[46px] lg:text-[54px] ${
                                isDark ? 'text-white' : 'text-[#0B1739]'
                            }`}
                        >
                            Temukan Ruang
                            <br />
                            <span className="relative mr-3 inline-block text-[#2563EB]">
                                Terbaik
                                <HeadlineSwoosh className="pointer-events-none absolute -bottom-1.5 left-0 h-[11px] w-full" />
                            </span>
                            untuk Kebutuhanmu
                        </h1>

                        {/* Hero Subtitle */}
                        <p
                            className={`mt-4 max-w-[440px] text-[14.5px] font-medium leading-[1.58] sm:text-[15.5px] ${
                                isDark ? 'text-slate-300' : 'text-[#334155]'
                            }`}
                        >
                            Dari ruang rapat hingga auditorium, reservasi
                            ruangan &amp; meja kantin kampus dengan mudah.
                        </p>

                        {/* Floating Search Pill Bar */}
                        <form
                            onSubmit={handleSearchSubmit}
                            className={`mt-6 grid w-full grid-cols-1 gap-2 rounded-2xl border p-2 shadow-[0_20px_50px_rgba(15,23,42,0.11)] backdrop-blur-md md:grid-cols-[1.28fr_0.92fr_1fr_auto] md:items-center md:gap-0 ${
                                isDark
                                    ? 'border-slate-700/80 bg-slate-900/95'
                                    : 'border-white/95 bg-white/95'
                            }`}
                        >
                            {/* Field 1: What do you need? */}
                            <div
                                className={`relative flex min-w-0 items-center gap-3 rounded-xl px-3 py-2 md:rounded-none md:border-r md:py-1.5 md:pl-3 md:pr-4 ${
                                    isDark
                                        ? 'md:border-slate-700/80'
                                        : 'md:border-slate-200/80'
                                }`}
                            >
                                <span
                                    aria-hidden="true"
                                    className={`inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ${
                                        isDark
                                            ? 'bg-slate-800 text-blue-400'
                                            : 'bg-[#F1F5FD] text-[#1E3A8A]'
                                    }`}
                                >
                                    <svg
                                        className="h-5 w-5"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="1.8"
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                    >
                                        <rect
                                            x="4"
                                            y="3"
                                            width="16"
                                            height="18"
                                            rx="2"
                                        />
                                        <path d="M9 7h2M13 7h2M9 11h2M13 11h2M9 15h2M13 15h2M10 21v-3h4v3" />
                                    </svg>
                                </span>
                                <div className="min-w-0 flex-1">
                                    <label
                                        htmlFor="landing-need"
                                        className={`block text-[12px] font-bold leading-tight ${
                                            isDark
                                                ? 'text-white'
                                                : 'text-[#0F172A]'
                                        }`}
                                    >
                                        Butuh ruang apa?
                                    </label>
                                    <select
                                        id="landing-need"
                                        value={selectedNeed}
                                        onChange={(e) =>
                                            setSelectedNeed(e.target.value)
                                        }
                                        className={`mt-0.5 w-full min-w-0 max-w-full cursor-pointer appearance-none truncate border-0 bg-transparent bg-none p-0 pr-5 text-[13px] font-medium focus:outline-none focus:ring-0 ${
                                            isDark
                                                ? 'text-slate-300'
                                                : 'text-[#64748B]'
                                        }`}
                                    >
                                        <option
                                            value=""
                                            className="text-slate-900"
                                        >
                                            cth. Aula, Ruang Rapat...
                                        </option>
                                        <option
                                            value="__canteen__"
                                            className="text-slate-900"
                                        >
                                            Kantin Kampus (Meja)
                                        </option>
                                        {types.map((type) => (
                                            <option
                                                key={type.id}
                                                value={type.slug}
                                                className="text-slate-900"
                                            >
                                                {type.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <svg
                                    aria-hidden="true"
                                    className="pointer-events-none h-4 w-4 shrink-0 text-[#64748B]"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                >
                                    <path d="M6 9l6 6 6-6" />
                                </svg>
                            </div>

                            {/* Field 2: When? */}
                            <div
                                onClick={() => {
                                    if (dateInputRef.current?.showPicker) {
                                        dateInputRef.current.showPicker();
                                    } else {
                                        dateInputRef.current?.focus();
                                    }
                                }}
                                className={`relative flex min-w-0 cursor-pointer items-center gap-3 rounded-xl px-3 py-2 md:rounded-none md:border-r md:px-4 md:py-1.5 ${
                                    isDark
                                        ? 'md:border-slate-700/80'
                                        : 'md:border-slate-200/80'
                                }`}
                            >
                                <svg
                                    aria-hidden="true"
                                    className={`h-5 w-5 shrink-0 ${
                                        isDark
                                            ? 'text-slate-300'
                                            : 'text-[#1E293B]'
                                    }`}
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="1.8"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                >
                                    <rect
                                        x="3"
                                        y="4"
                                        width="18"
                                        height="18"
                                        rx="2"
                                    />
                                    <path d="M16 2v4M8 2v4M3 10h18" />
                                    <path d="M8 14h.01M12 14h.01M16 14h.01M8 18h.01M12 18h.01" />
                                </svg>
                                <div className="min-w-0 flex-1">
                                    <label
                                        htmlFor="landing-date"
                                        className={`block text-[12px] font-bold leading-tight ${
                                            isDark
                                                ? 'text-white'
                                                : 'text-[#0F172A]'
                                        }`}
                                    >
                                        Kapan?
                                    </label>
                                    <span
                                        className={`mt-0.5 block truncate text-[13px] font-medium ${
                                            isDark
                                                ? 'text-slate-300'
                                                : 'text-[#64748B]'
                                        }`}
                                    >
                                        {formatShortDate(selectedDate)}
                                    </span>
                                </div>
                                <svg
                                    aria-hidden="true"
                                    className="pointer-events-none h-4 w-4 shrink-0 text-[#64748B]"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                >
                                    <path d="M6 9l6 6 6-6" />
                                </svg>
                                <input
                                    ref={dateInputRef}
                                    id="landing-date"
                                    type="date"
                                    value={selectedDate}
                                    onChange={(e) =>
                                        setSelectedDate(e.target.value)
                                    }
                                    className="absolute inset-0 h-full w-full cursor-pointer opacity-0"
                                />
                            </div>

                            {/* Field 3: Location */}
                            <div className="relative flex min-w-0 items-center gap-3 rounded-xl px-3 py-2 md:rounded-none md:px-4 md:py-1.5">
                                <svg
                                    aria-hidden="true"
                                    className={`h-5 w-5 shrink-0 ${
                                        isDark
                                            ? 'text-slate-300'
                                            : 'text-[#1E293B]'
                                    }`}
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="1.8"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                >
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
                                    <circle cx="12" cy="10" r="3" />
                                </svg>
                                <div className="min-w-0 flex-1">
                                    <label
                                        htmlFor="landing-location"
                                        className={`block text-[12px] font-bold leading-tight ${
                                            isDark
                                                ? 'text-white'
                                                : 'text-[#0F172A]'
                                        }`}
                                    >
                                        Lokasi
                                    </label>
                                    <select
                                        id="landing-location"
                                        value={selectedBuilding}
                                        onChange={(e) =>
                                            setSelectedBuilding(e.target.value)
                                        }
                                        className={`mt-0.5 w-full min-w-0 max-w-full cursor-pointer appearance-none truncate border-0 bg-transparent bg-none p-0 pr-5 text-[13px] font-medium focus:outline-none focus:ring-0 ${
                                            isDark
                                                ? 'text-slate-300'
                                                : 'text-[#64748B]'
                                        }`}
                                    >
                                        <option
                                            value=""
                                            className="text-slate-900"
                                        >
                                            Semua lokasi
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
                                    className="pointer-events-none h-4 w-4 shrink-0 text-[#64748B]"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                >
                                    <path d="M6 9l6 6 6-6" />
                                </svg>
                            </div>

                            {/* Primary Search CTA */}
                            <button
                                type="submit"
                                className="inline-flex h-12 shrink-0 items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#2563EB] to-[#1D4ED8] px-7 text-[14px] font-bold text-white shadow-[0_10px_24px_rgba(37,99,235,0.34)] transition hover:from-[#1D4ED8] hover:to-[#1E40AF] active:scale-[0.99] md:ml-1 md:h-[52px]"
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
                        </form>

                        {/* Trust Indicators Row (Below Search Bar) */}
                        <div className="mt-5 flex flex-wrap items-center gap-x-8 gap-y-3">
                            <div className="flex items-center gap-2.5">
                                <svg
                                    aria-hidden="true"
                                    className="h-6 w-6 shrink-0 text-[#2563EB]"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="1.8"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                >
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                                    <path d="m9 12 2 2 4-4" />
                                </svg>
                                <span
                                    className={`text-[12.5px] font-medium leading-[1.3] ${
                                        isDark
                                            ? 'text-slate-300'
                                            : 'text-[#334155]'
                                    }`}
                                >
                                    Booking Aman &amp;
                                    <br />
                                    Terpercaya
                                </span>
                            </div>

                            <div className="flex items-center gap-2.5">
                                <svg
                                    aria-hidden="true"
                                    className="h-6 w-6 shrink-0 text-[#2563EB]"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="1.8"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                >
                                    <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2" />
                                </svg>
                                <span
                                    className={`text-[12.5px] font-medium leading-[1.3] ${
                                        isDark
                                            ? 'text-slate-300'
                                            : 'text-[#334155]'
                                    }`}
                                >
                                    Konfirmasi Cepat
                                </span>
                            </div>

                            <div className="flex items-center gap-2.5">
                                <svg
                                    aria-hidden="true"
                                    className="h-6 w-6 shrink-0 text-[#2563EB]"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="1.8"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                >
                                    <rect
                                        x="2"
                                        y="5"
                                        width="20"
                                        height="14"
                                        rx="2"
                                    />
                                    <path d="M2 10h20M7 15h3" />
                                </svg>
                                <span
                                    className={`text-[12.5px] font-medium leading-[1.3] ${
                                        isDark
                                            ? 'text-slate-300'
                                            : 'text-[#334155]'
                                    }`}
                                >
                                    Jadwal Real-Time
                                    <br />
                                    &amp; QR Check-In
                                </span>
                            </div>
                        </div>
                    </div>

                    {/* Floating Glassmorphic Social Proof Card (Bottom-Right over Hero Steps) */}
                    <div
                        className={`hidden items-center gap-3.5 rounded-2xl border px-4 py-3 shadow-[0_16px_40px_rgba(15,23,42,0.16)] backdrop-blur-md lg:absolute lg:bottom-[44px] lg:right-12 lg:flex ${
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
                                fill="currentColor"
                            >
                                <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z" />
                            </svg>
                        </span>
                        <div className="pr-1">
                            <p
                                className={`text-[11px] font-medium leading-tight ${
                                    isDark ? 'text-slate-300' : 'text-[#475569]'
                                }`}
                            >
                                Dipercaya oleh
                            </p>
                            <p className="mt-0.5 text-[13.5px] font-extrabold leading-tight tracking-tight">
                                10.000+ Civitas Kampus
                            </p>
                        </div>
                        <svg
                            aria-hidden="true"
                            className="h-6 w-6 shrink-0 text-[#2563EB]"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2.1"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                        >
                            <polyline points="22 7 13.5 15.5 8.5 10.5 2 17" />
                            <polyline points="16 7 22 7 22 13" />
                        </svg>
                    </div>
                </section>

                {/* Signature Organic S-Curve White Wave Divider */}
                <HeroWaveMask isDark={isDark} />
            </div>

            {/* ============================================================== */}
            {/* MAIN CONTENT                                                   */}
            {/* ============================================================== */}
            <main id="main-content" tabIndex={-1} className="focus:outline-none">
                {/* ========================================================== */}
                {/* POPULAR SPACES 4-COLUMN SHOWCASE + BOTTOM EDITORIAL BAND   */}
                {/* ========================================================== */}
                <section className="relative overflow-hidden pb-12 pt-1 sm:pb-14 lg:pb-14">
                    <div className="relative z-10 mx-auto max-w-[1360px] px-4 sm:px-8 lg:px-12">
                        {/* Section Header Row */}
                        <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                            <div>
                                <h2
                                    className={`font-display text-[24px] font-extrabold tracking-tight sm:text-[28px] ${
                                        isDark ? 'text-white' : 'text-[#0B1739]'
                                    }`}
                                >
                                    Ruang Populer
                                </h2>
                                <p
                                    className={`mt-1 text-[13.5px] sm:text-[14.5px] ${
                                        isDark
                                            ? 'text-slate-400'
                                            : 'text-[#64748B]'
                                    }`}
                                >
                                    Temukan ruang paling sering dipesan, cocok
                                    untuk setiap agenda kampus.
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
                                <span>Lihat Semua Ruang</span>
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

                        {/* 4-Column Popular Spaces Grid */}
                        <div className="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                            {popularCards.map((card) => (
                                <Link
                                    key={card.key}
                                    href={card.href}
                                    prefetch={['mount', 'hover']}
                                    cacheFor={CATALOG_SWR}
                                    className={`group flex flex-col overflow-hidden rounded-[20px] border transition-all duration-300 hover:-translate-y-1 ${
                                        isDark
                                            ? 'border-slate-800 bg-slate-900 shadow-[0_10px_28px_rgba(0,0,0,0.35)] hover:border-blue-500/50'
                                            : 'border-slate-100/90 bg-white shadow-[0_8px_28px_rgba(15,23,42,0.06)] hover:shadow-[0_18px_40px_rgba(37,99,235,0.12)]'
                                    }`}
                                >
                                    {/* Card Photo Container */}
                                    <div className="relative aspect-[16/9.4] w-full overflow-hidden bg-slate-100">
                                        <img
                                            src={card.image}
                                            alt={card.imageAlt}
                                            loading="eager"
                                            decoding="async"
                                            className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.04]"
                                        />

                                        {/* Floating Top-Right "Most Popular" Pill (Card 1) */}
                                        {card.isMostPopular && (
                                            <span className="absolute right-3 top-3 inline-flex items-center gap-1 rounded-full bg-white/95 px-3 py-1 text-[11px] font-bold text-[#DC2626] shadow-md backdrop-blur-sm">
                                                <svg
                                                    aria-hidden="true"
                                                    className="h-3.5 w-3.5 text-[#EF4444]"
                                                    viewBox="0 0 24 24"
                                                    fill="currentColor"
                                                >
                                                    <path d="M13.5 2.5c.3 2.5-1.1 4.4-2.5 5.9-1.2 1.3-2.5 2.7-2.5 5.1 0 2.1 1.6 3.9 3.7 4 2.4.1 4.3-1.8 4.3-4.2 0-1.6-.8-3-1.7-4.1-.3-.4-.1-1 .4-.9 2.7.8 4.8 3.4 4.8 6.5 0 4-3.3 7.2-7.5 7.2S5 18.8 5 14.8c0-3.8 2.6-6.9 5.5-9.5 1.1-1 2.2-1.9 3-2.8z" />
                                                </svg>
                                                <span>Terpopuler</span>
                                            </span>
                                        )}

                                        {/* Floating Bottom-Right Circular Chevron Button */}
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
                                    </div>

                                    {/* Card Body */}
                                    <div className="flex flex-1 flex-col justify-between p-4">
                                        <div className="flex items-start gap-2.5">
                                            <span className="mt-0.5 shrink-0 text-[#2563EB]">
                                                <SpaceCategoryIcon
                                                    variant={card.variant}
                                                    className="h-[19px] w-[19px]"
                                                />
                                            </span>
                                            <div className="min-w-0">
                                                <h3
                                                    className={`line-clamp-1 text-[15px] font-bold tracking-tight transition-colors group-hover:text-[#2563EB] ${
                                                        isDark
                                                            ? 'text-white'
                                                            : 'text-[#0F172A]'
                                                    }`}
                                                >
                                                    {card.title}
                                                </h3>
                                                <p
                                                    className={`mt-0.5 line-clamp-1 text-[11.5px] font-medium ${
                                                        isDark
                                                            ? 'text-slate-400'
                                                            : 'text-[#64748B]'
                                                    }`}
                                                >
                                                    {card.specs}
                                                </p>
                                            </div>
                                        </div>

                                        {/* Bottom Row: Star Metric (Left) + Access/Cost Rhythm (Right) */}
                                        <div className="mt-4 flex items-end justify-between gap-2 pt-1">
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
                                                    {card.statusHighlight}
                                                </span>
                                                <span className="truncate text-[11px] text-[#94A3B8]">
                                                    {card.statusDetail}
                                                </span>
                                            </div>

                                            <div className="shrink-0 text-right leading-tight">
                                                <p className="text-[10.5px] font-medium text-[#94A3B8]">
                                                    {card.topLabel}
                                                </p>
                                                <p className="mt-0.5 text-[13px]">
                                                    <span
                                                        className={`font-extrabold ${
                                                            isDark
                                                                ? 'text-white'
                                                                : 'text-[#0F172A]'
                                                        }`}
                                                    >
                                                        {card.mainValue}
                                                    </span>{' '}
                                                    <span className="text-[11px] font-medium text-[#64748B]">
                                                        {card.unit}
                                                    </span>
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </Link>
                            ))}
                        </div>

                        {/* Signature Bottom Editorial Strip: Handwritten Script + Scroll Oval + Skyline */}
                        <div className="relative mt-7 flex items-center justify-between pt-2 sm:mt-8">
                            {/* Left Handwritten Tagline */}
                            <div className="relative z-10 ml-12 sm:ml-24 lg:ml-28">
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

                            {/* Center Slender Oval Down-Scroll Button */}
                            <button
                                type="button"
                                onClick={() => scrollToSection('jelajah-ruang')}
                                aria-label="Gulir ke daftar ruangan lainnya"
                                className={`group absolute left-1/2 top-1/2 z-10 inline-flex h-[54px] w-[34px] -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full border transition duration-300 ${
                                    isDark
                                        ? 'border-blue-400/50 bg-slate-900/90 text-blue-400 hover:border-blue-400 hover:bg-[#2563EB] hover:text-white'
                                        : 'border-[#2563EB]/55 bg-white/90 text-[#2563EB] shadow-sm hover:border-[#2563EB] hover:bg-[#2563EB] hover:text-white'
                                }`}
                            >
                                <svg
                                    aria-hidden="true"
                                    className="h-4 w-4 transition-transform duration-300 group-hover:translate-y-0.5"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                >
                                    <path d="M12 5v14M19 12l-7 7-7-7" />
                                </svg>
                            </button>

                            <div className="w-24" aria-hidden="true" />
                        </div>
                    </div>

                    {/* Bottom-Left Blob & Bottom-Right Campus Skyline Line-Art */}
                    <BottomEditorialBackdrop isDark={isDark} />
                </section>

                {/* ========================================================== */}
                {/* BELOW-THE-FOLD: QUICK CATEGORY EXPLORER                    */}
                {/* ========================================================== */}
                <section
                    id="jelajah-ruang"
                    className={`scroll-mt-8 border-t py-14 sm:py-16 ${
                        isDark
                            ? 'border-slate-800 bg-[#0E172A]'
                            : 'border-slate-200/70 bg-white'
                    }`}
                >
                    <div className="mx-auto max-w-[1360px] px-4 sm:px-8 lg:px-12">
                        <div className="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                            <div>
                                <p className="text-xs font-bold uppercase tracking-wider text-[#2563EB]">
                                    Katalog Fasilitas Kampus
                                </p>
                                <h2
                                    className={`mt-1 font-display text-2xl font-extrabold tracking-tight sm:text-[28px] ${
                                        isDark ? 'text-white' : 'text-[#0B1739]'
                                    }`}
                                >
                                    Jelajah Berdasarkan Kategori
                                </h2>
                            </div>

                            {/* Sort Selector */}
                            <div
                                className={`relative flex w-full items-center rounded-full border px-4 py-2 sm:w-auto ${
                                    isDark
                                        ? 'border-slate-700 bg-slate-900 text-slate-200'
                                        : 'border-slate-200 bg-[#FAFBFD] text-[#0F172A]'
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
                                <label htmlFor="home-sort" className="sr-only">
                                    Urutkan ruangan
                                </label>
                                <select
                                    id="home-sort"
                                    value={sortBy}
                                    onChange={(e) => setSortBy(e.target.value)}
                                    className="w-full appearance-none border-0 bg-transparent bg-none py-0 pl-0 pr-6 text-xs font-semibold focus:outline-none focus:ring-0 sm:w-auto"
                                >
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
                                onClick={() => setActiveType('')}
                                aria-pressed={activeType === ''}
                                className={`inline-flex shrink-0 items-center gap-1.5 rounded-full border px-4 py-2 text-xs font-bold transition ${
                                    activeType === ''
                                        ? 'border-[#2563EB] bg-[#2563EB] text-white shadow-sm'
                                        : isDark
                                          ? 'border-slate-700 bg-slate-900 text-slate-300 hover:border-blue-500'
                                          : 'border-slate-200 bg-white text-[#334155] hover:border-[#93C5FD] hover:text-[#2563EB]'
                                }`}
                            >
                                Semua Ruang
                            </button>

                            {types.map((type) => {
                                const isSelected = activeType === type.slug;
                                return (
                                    <button
                                        key={type.id}
                                        type="button"
                                        onClick={() =>
                                            setActiveType(
                                                isSelected ? '' : type.slug,
                                            )
                                        }
                                        aria-pressed={isSelected}
                                        className={`inline-flex shrink-0 items-center gap-1.5 rounded-full border px-4 py-2 text-xs font-semibold transition ${
                                            isSelected
                                                ? 'border-[#2563EB] bg-[#2563EB] text-white shadow-sm'
                                                : isDark
                                                  ? 'border-slate-700 bg-slate-900 text-slate-300 hover:border-blue-500'
                                                  : 'border-slate-200 bg-white text-[#334155] hover:border-[#93C5FD] hover:text-[#2563EB]'
                                        }`}
                                    >
                                        {type.name}
                                    </button>
                                );
                            })}
                        </div>

                        {/* Facilities Grid */}
                        {explorerFacilities.length === 0 ? (
                            <div
                                className={`mt-6 rounded-2xl border border-dashed p-10 text-center ${
                                    isDark
                                        ? 'border-slate-700 bg-slate-900/50'
                                        : 'border-slate-300 bg-[#FAFBFD]'
                                }`}
                            >
                                <p className="text-base font-bold">
                                    Belum ada ruangan pada kategori ini
                                </p>
                                <button
                                    type="button"
                                    onClick={() => setActiveType('')}
                                    className="mt-4 rounded-full bg-[#2563EB] px-5 py-2 text-xs font-bold text-white transition hover:bg-[#1D4ED8]"
                                >
                                    Tampilkan Semua Kategori
                                </button>
                            </div>
                        ) : (
                            <ul className="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                                {explorerFacilities.map((facility) => (
                                    <li
                                        key={facility.id}
                                        className={`cv-card group flex flex-col overflow-hidden rounded-2xl border transition-all duration-200 hover:-translate-y-0.5 ${
                                            isDark
                                                ? 'border-slate-800 bg-slate-900 hover:border-blue-500/40'
                                                : 'border-slate-200/80 bg-[#FAFBFD] hover:border-[#93C5FD] hover:bg-white hover:shadow-md'
                                        }`}
                                    >
                                        <Link
                                            href={route(
                                                'facilities.show',
                                                facility.id,
                                            )}
                                            prefetch="hover"
                                            cacheFor={CATALOG_SWR}
                                            className="flex flex-1 flex-col p-4"
                                        >
                                            <div className="flex items-center justify-between gap-2">
                                                <span
                                                    className={`inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold ${
                                                        isDark
                                                            ? 'bg-blue-500/15 text-blue-300'
                                                            : 'bg-[#EFF6FF] text-[#1D4ED8]'
                                                    }`}
                                                >
                                                    {facility.type?.name ??
                                                        'Fasilitas'}
                                                </span>
                                                <span className="inline-flex items-center gap-1 text-[11px] font-semibold text-[#059669]">
                                                    <span className="h-1.5 w-1.5 rounded-full bg-[#10B981]" />
                                                    {facility.requires_approval
                                                        ? 'Approval'
                                                        : 'Langsung'}
                                                </span>
                                            </div>

                                            <h3
                                                className={`mt-3 line-clamp-2 text-[15px] font-bold leading-snug transition-colors group-hover:text-[#2563EB] ${
                                                    isDark
                                                        ? 'text-white'
                                                        : 'text-[#0F172A]'
                                                }`}
                                            >
                                                {facility.name}
                                            </h3>

                                            <p
                                                className={`mt-1.5 line-clamp-1 text-xs ${
                                                    isDark
                                                        ? 'text-slate-400'
                                                        : 'text-[#64748B]'
                                                }`}
                                            >
                                                {facility.building?.name ??
                                                    'Area Kampus'}
                                            </p>

                                            <div
                                                className={`mt-auto flex items-center justify-between border-t pt-3 text-xs font-semibold ${
                                                    isDark
                                                        ? 'mt-4 border-slate-800 text-slate-300'
                                                        : 'mt-4 border-slate-200/70 text-[#475569]'
                                                }`}
                                            >
                                                <span>
                                                    {facility.capacity} Orang
                                                </span>
                                                <span className="text-[#2563EB] transition-transform group-hover:translate-x-0.5">
                                                    Cek Jadwal →
                                                </span>
                                            </div>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}

                        <div className="mt-7 flex justify-center">
                            <Link
                                href={route('facilities.index')}
                                prefetch="hover"
                                cacheFor={CATALOG_SWR}
                                className="inline-flex items-center gap-2 rounded-full border border-[#2563EB]/30 bg-[#EFF6FF] px-6 py-2.5 text-xs font-bold text-[#1D4ED8] transition hover:bg-[#2563EB] hover:text-white"
                            >
                                <span>Buka Katalog Lengkap Ruangan</span>
                                <span aria-hidden="true">→</span>
                            </Link>
                        </div>
                    </div>
                </section>

                {/* ========================================================== */}
                {/* BELOW-THE-FOLD: KANTIN KAMPUS (AUTO-APPROVE)               */}
                {/* ========================================================== */}
                <section
                    id="kantin-kampus"
                    className={`scroll-mt-8 py-12 ${
                        isDark ? 'bg-[#0B1220]' : 'bg-[#FAFBFD]'
                    }`}
                >
                    <div className="mx-auto max-w-[1360px] px-4 sm:px-8 lg:px-12">
                        <div
                            className={`rounded-3xl border p-6 shadow-sm sm:p-8 ${
                                isDark
                                    ? 'border-teal-900/60 bg-gradient-to-br from-slate-900 to-teal-950/40'
                                    : 'border-[#CCFBF1] bg-gradient-to-br from-[#F0FDFA] via-white to-[#EFF6FF]'
                            }`}
                        >
                            <div className="grid items-center gap-6 lg:grid-cols-[minmax(0,0.95fr)_minmax(0,1.45fr)]">
                                <div className="flex items-start gap-4">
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
                                    <div>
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
                                            Kantin Kampus Tanpa Antre Meja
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
                                            prefetch="hover"
                                            cacheFor={CATALOG_SWR}
                                            className="mt-4 inline-flex items-center gap-2 rounded-full bg-[#0F766E] px-5 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-[#115E59]"
                                        >
                                            <span>Lihat Denah Kantin</span>
                                            <span aria-hidden="true">→</span>
                                        </Link>
                                    </div>
                                </div>

                                <div className="grid gap-3.5 sm:grid-cols-2">
                                    {canteens.length > 0 ? (
                                        canteens.slice(0, 2).map((canteen) => (
                                            <Link
                                                key={canteen.id}
                                                href={route(
                                                    'canteens.show',
                                                    canteen.id,
                                                )}
                                                prefetch="hover"
                                                cacheFor={CATALOG_SWR}
                                                className={`group flex items-center gap-3.5 rounded-2xl border p-3 shadow-sm transition ${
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
                                                <div className="min-w-0">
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
                                                            {
                                                                canteen.tables_count
                                                            }{' '}
                                                            meja •{' '}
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
                                        ))
                                    ) : (
                                        <div className="col-span-2 rounded-2xl border border-dashed border-[#99F6E4] bg-white/70 p-4 text-center text-xs text-[#475569]">
                                            Belum ada kantin aktif saat ini.
                                        </div>
                                    )}
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {/* ========================================================== */}
                {/* BELOW-THE-FOLD: 3-STEP BOOKING GUIDE                       */}
                {/* ========================================================== */}
                <section
                    id="cara-booking"
                    className={`scroll-mt-8 border-t py-14 ${
                        isDark
                            ? 'border-slate-800 bg-[#0E172A]'
                            : 'border-slate-200/70 bg-white'
                    }`}
                >
                    <div className="mx-auto max-w-[1360px] px-4 sm:px-8 lg:px-12">
                        <div className="max-w-xl">
                            <p className="text-xs font-bold uppercase tracking-wider text-[#2563EB]">
                                Alur Reservasi
                            </p>
                            <h2
                                className={`mt-1 font-display text-2xl font-extrabold tracking-tight ${
                                    isDark ? 'text-white' : 'text-[#0B1739]'
                                }`}
                            >
                                Pesan Ruang Kampus dalam 3 Langkah
                            </h2>
                        </div>

                        <div className="mt-7 grid gap-5 md:grid-cols-3">
                            {[
                                {
                                    step: '01',
                                    title: 'Pilih Ruang & Cek Jadwal',
                                    desc: 'Filter berdasarkan kategori, gedung, kapasitas, atau tanggal untuk melihat slot tersedia secara real-time.',
                                },
                                {
                                    step: '02',
                                    title: 'Ajukan atau Auto-Approve',
                                    desc: 'Kirim pengajuan ruangan ke pengelola fasilitas, atau dapatkan konfirmasi otomatis untuk meja kantin.',
                                },
                                {
                                    step: '03',
                                    title: 'Check-In dengan QR Pass',
                                    desc: 'Tunjukkan bukti reservasi atau QR Pass saat tiba di lokasi untuk verifikasi cepat dan tertib.',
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
                                    <span className="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-[#DBEAFE] text-xs font-extrabold text-[#1D4ED8]">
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
            </main>

            {/* ============================================================== */}
            {/* MINIMAL LANDING FOOTER                                         */}
            {/* ============================================================== */}
            <footer
                className={`border-t pb-20 pt-6 md:pb-6 ${
                    isDark
                        ? 'border-slate-800 bg-[#0B1220] text-slate-400'
                        : 'border-slate-200/80 bg-[#FAFBFD] text-[#475569]'
                }`}
            >
                <div className="mx-auto flex max-w-[1360px] flex-col items-center justify-between gap-3 px-4 text-xs sm:flex-row sm:px-8 lg:px-12">
                    <div className="flex items-center gap-2">
                        <ApplicationLogo
                            alt=""
                            className="h-6 w-6 object-contain"
                        />
                        <p>
                            &copy; {new Date().getFullYear()} CampusSpace —
                            Sistem Reservasi Ruangan &amp; Kantin Kampus
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-4">
                        <Link
                            href={route('facilities.index')}
                            className="font-semibold transition hover:text-[#2563EB]"
                        >
                            Ruangan
                        </Link>
                        <Link
                            href={route('canteens.index')}
                            className="font-semibold transition hover:text-[#2563EB]"
                        >
                            Kantin
                        </Link>
                        <span>Zona waktu: Asia/Jakarta (WIB)</span>
                    </div>
                </div>
            </footer>

            {/* Mobile Bottom Navigation */}
            <MobileBottomNav
                user={user}
                mobileMenuOpen={mobileMenuOpen}
                onOpenMenu={toggleMobileMenu}
            />
        </div>
    );
}
