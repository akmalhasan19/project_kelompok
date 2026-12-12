import ApplicationLogo from '@/Components/ApplicationLogo';
import {
    EditorialHeroBackdrop,
    HeroWaveMask,
} from '@/Components/Landing/LandingIllustrations';
import { MobileBottomNav, MobileDrawer } from '@/Components/ResponsiveNav';
import Toast from '@/Components/UI/Toast';
import {
    BACKOFFICE_SWR,
    CATALOG_SWR,
    USER_SWR,
} from '@/lib/navigationCache';
import { getInitials } from '@/lib/spaceMedia';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';

export default function EditorialShell({
    title,
    activeNav = 'facilities',
    accent = 'blue',
    heroImage = '/images/landing/hero-campus.webp',
    heroImagePosition = 'object-[80%_bottom]',
    compactHero = false,
    showHeroBackdrop = true,
    isDark = false,
    onToggleTheme,
    types = [],
    heroContent,
    children,
}) {
    const { props } = usePage();
    const { auth, flash, unreadNotificationsCount = 0 } = props;

    const user = auth?.user ?? null;
    const roles = user?.roles ?? [];
    const permissions = user?.permissions ?? [];
    const isAdmin = roles.includes('Admin');
    const canApprove = isAdmin || roles.includes('Manager');
    const canVerifyCanteen = permissions.includes('canteen.verify');

    const [browseOpen, setBrowseOpen] = useState(false);
    const [userMenuOpen, setUserMenuOpen] = useState(false);
    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);

    const browseRef = useRef(null);
    const userMenuRef = useRef(null);

    const closeMobileMenu = useCallback(() => setMobileMenuOpen(false), []);
    const toggleMobileMenu = useCallback(
        () => setMobileMenuOpen((open) => !open),
        [],
    );

    useEffect(() => {
        return router.on('start', (event) => {
            // Inertia also fires 'start' for prefetch requests (e.g.
            // hovering a `prefetch="hover"` menu item). Those are not
            // navigations, so ignore them — otherwise hovering an item
            // inside an open dropdown closes the dropdown instantly.
            if (event.detail?.visit?.prefetch) {
                return;
            }

            setBrowseOpen(false);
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

    const isTeal = accent === 'teal';

    const heroCanvasGradient = isDark
        ? isTeal
            ? 'bg-gradient-to-br from-[#0F172A] via-[#0F242A] to-[#134E4A]'
            : 'bg-gradient-to-br from-[#0F172A] via-[#111C33] to-[#172554]'
        : isTeal
          ? 'bg-gradient-to-br from-[#E6FBF6] via-[#F4FFFC] to-[#FFF9F0]'
          : 'bg-gradient-to-br from-[#EDF3FF] via-[#F6F9FF] to-[#FFF9F0]';

    const activePillClass = (target) => {
        if (target === 'canteens') {
            return isDark
                ? 'bg-[#0F766E]/35 text-[#5EEAD4] ring-1 ring-[#2DD4BF]/35'
                : 'bg-[#CCFBF1]/95 text-[#0F766E] shadow-[inset_0_1px_0_rgba(255,255,255,0.75)]';
        }
        return isDark
            ? 'bg-[#2563EB]/25 text-[#93C5FD] ring-1 ring-[#60A5FA]/30'
            : 'bg-[#D7E6FE]/90 text-[#1D4ED8] shadow-[inset_0_1px_0_rgba(255,255,255,0.75)]';
    };

    const inactiveNavClass = isDark
        ? 'text-slate-200 hover:bg-white/10 hover:text-white'
        : isTeal
          ? 'text-[#1E293B] hover:bg-white/60 hover:text-[#0F766E]'
          : 'text-[#1E293B] hover:bg-white/60 hover:text-[#1D4ED8]';

    return (
        <div
            className={`flex min-h-screen w-full flex-col overflow-x-clip transition-colors duration-300 ${
                isDark
                    ? 'bg-[#0B1220] text-slate-100'
                    : 'bg-[#FAFBFD] text-[#0F172A]'
            }`}
        >
            {title && <Head title={title} />}

            <a
                href="#main-content"
                className="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-[#2563EB] focus:px-4 focus:py-2 text-sm font-semibold text-white shadow-md"
            >
                Lewati ke konten utama
            </a>

            {/* Global Floating Flash Toasts */}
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
            {/* HEADER / OPTIONAL HERO CANVAS                                  */}
            {/* ============================================================== */}
            <div
                className={
                    showHeroBackdrop
                        ? `relative overflow-hidden ${heroCanvasGradient}`
                        : `sticky top-0 z-30 border-b backdrop-blur-md transition-colors duration-300 ${
                              isDark
                                  ? 'border-slate-800/80 bg-[#0B1220]/90'
                                  : 'border-slate-200/80 bg-[#FAFBFD]/90'
                          }`
                }
            >
                {showHeroBackdrop && (
                    <EditorialHeroBackdrop
                        isDark={isDark}
                        accent={accent}
                        heroImage={heroImage}
                        imagePosition={heroImagePosition}
                    />
                )}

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
                                <span
                                    className={
                                        isTeal
                                            ? 'text-[#0F766E]'
                                            : 'text-[#2563EB]'
                                    }
                                >
                                    Space
                                </span>
                            </span>
                        </Link>

                        {/* Center Navigation Pills */}
                        <nav
                            aria-label="Navigasi utama"
                            className="hidden items-center gap-1 md:flex lg:gap-1.5"
                        >
                            <Link
                                href="/"
                                prefetch={['mount', 'hover']}
                                cacheFor={CATALOG_SWR}
                                aria-current={
                                    activeNav === 'home' ? 'page' : undefined
                                }
                                className={`rounded-full px-4 py-1.5 text-[14px] transition ${
                                    activeNav === 'home'
                                        ? `font-semibold ${activePillClass('home')}`
                                        : `font-medium ${inactiveNavClass}`
                                }`}
                            >
                                Beranda
                            </Link>

                            {/* Ruangan Link / Dropdown */}
                            {types.length > 0 ? (
                                <div ref={browseRef} className="relative">
                                    <div className="inline-flex items-center">
                                        <Link
                                            href={route('facilities.index')}
                                            prefetch={['mount', 'hover']}
                                            cacheFor={CATALOG_SWR}
                                            aria-current={
                                                activeNav === 'facilities'
                                                    ? 'page'
                                                    : undefined
                                            }
                                            className={`inline-flex items-center gap-1 rounded-l-full py-1.5 pl-4 pr-2 text-[14px] transition ${
                                                activeNav === 'facilities'
                                                    ? `font-semibold ${activePillClass('facilities')}`
                                                    : `font-medium ${inactiveNavClass}`
                                            }`}
                                        >
                                            <span>Ruangan</span>
                                        </Link>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setBrowseOpen((open) => !open)
                                            }
                                            aria-label="Pilih kategori ruangan"
                                            aria-expanded={browseOpen}
                                            aria-haspopup="menu"
                                            className={`inline-flex items-center rounded-r-full py-1.5 pl-1 pr-3 text-[14px] transition ${
                                                activeNav === 'facilities'
                                                    ? `font-semibold ${activePillClass('facilities')}`
                                                    : `font-medium ${inactiveNavClass}`
                                            }`}
                                        >
                                            <svg
                                                aria-hidden="true"
                                                className={`h-3.5 w-3.5 transition-transform duration-200 ${
                                                    browseOpen
                                                        ? 'rotate-180'
                                                        : ''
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
                                    </div>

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
                                                            { type: type.slug },
                                                        )}
                                                        prefetch="hover"
                                                        cacheFor={CATALOG_SWR}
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
                                        </div>
                                    )}
                                </div>
                            ) : (
                                <Link
                                    href={route('facilities.index')}
                                    prefetch={['mount', 'hover']}
                                    cacheFor={CATALOG_SWR}
                                    aria-current={
                                        activeNav === 'facilities'
                                            ? 'page'
                                            : undefined
                                    }
                                    className={`rounded-full px-4 py-1.5 text-[14px] transition ${
                                        activeNav === 'facilities'
                                            ? `font-semibold ${activePillClass('facilities')}`
                                            : `font-medium ${inactiveNavClass}`
                                    }`}
                                >
                                    Ruangan
                                </Link>
                            )}

                            <Link
                                href={route('canteens.index')}
                                prefetch={['mount', 'hover']}
                                cacheFor={CATALOG_SWR}
                                aria-current={
                                    activeNav === 'canteens'
                                        ? 'page'
                                        : undefined
                                }
                                className={`rounded-full px-4 py-1.5 text-[14px] transition ${
                                    activeNav === 'canteens'
                                        ? `font-semibold ${activePillClass('canteens')}`
                                        : `font-medium ${inactiveNavClass}`
                                }`}
                            >
                                Kantin
                            </Link>

                            {user && (
                                <Link
                                    href={route('bookings.index')}
                                    prefetch="hover"
                                    cacheFor={USER_SWR}
                                    aria-current={
                                        activeNav === 'bookings'
                                            ? 'page'
                                            : undefined
                                    }
                                    className={`rounded-full px-4 py-1.5 text-[14px] transition ${
                                        activeNav === 'bookings'
                                            ? `font-semibold ${activePillClass('bookings')}`
                                            : `font-medium ${inactiveNavClass}`
                                    }`}
                                >
                                    Booking Saya
                                </Link>
                            )}

                            {canVerifyCanteen && (
                                <Link
                                    href={route('canteen.scanner.index')}
                                    prefetch="hover"
                                    cacheFor={BACKOFFICE_SWR}
                                    className={`rounded-full px-4 py-1.5 text-[14px] font-medium transition ${inactiveNavClass}`}
                                >
                                    Scanner
                                </Link>
                            )}
                        </nav>

                        {/* Right Controls (Theme Toggle + Divider + Auth/User Pills) */}
                        <div className="hidden items-center gap-3 md:flex">
                            {onToggleTheme && (
                                <>
                                    <button
                                        type="button"
                                        onClick={onToggleTheme}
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
                                        className={
                                            showHeroBackdrop
                                                ? 'inline-flex h-9 w-9 items-center justify-center rounded-full text-slate-600 transition hover:bg-white/20 hover:text-[#2563EB] lg:bg-slate-900/20 lg:text-white/95 lg:backdrop-blur-sm lg:hover:bg-slate-900/35 lg:hover:text-white'
                                                : `inline-flex h-9 w-9 items-center justify-center rounded-full border transition ${
                                                      isDark
                                                          ? 'border-slate-700/80 bg-slate-900/80 text-slate-200 hover:border-blue-500/50 hover:bg-slate-800 hover:text-white'
                                                          : 'border-slate-200/90 bg-white text-slate-600 shadow-sm hover:border-[#93C5FD] hover:bg-[#EFF6FF] hover:text-[#2563EB]'
                                                  }`
                                        }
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
                                        className={
                                            showHeroBackdrop
                                                ? 'h-5 w-px bg-slate-300/80 lg:bg-white/40'
                                                : `h-5 w-px ${
                                                      isDark
                                                          ? 'bg-slate-700/80'
                                                          : 'bg-slate-200'
                                                  }`
                                        }
                                    />
                                </>
                            )}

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
                                        className={
                                            showHeroBackdrop
                                                ? 'relative inline-flex h-9 w-9 items-center justify-center rounded-full text-slate-700 transition hover:bg-white/20 lg:bg-slate-900/20 lg:text-white lg:backdrop-blur-sm lg:hover:bg-slate-900/35'
                                                : `relative inline-flex h-9 w-9 items-center justify-center rounded-full border transition ${
                                                      isDark
                                                          ? 'border-slate-700/80 bg-slate-900/80 text-slate-200 hover:border-blue-500/50 hover:bg-slate-800 hover:text-white'
                                                          : 'border-slate-200/90 bg-white text-slate-700 shadow-sm hover:border-[#93C5FD] hover:bg-[#EFF6FF] hover:text-[#2563EB]'
                                                  }`
                                        }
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
                                            className={
                                                showHeroBackdrop
                                                    ? 'flex items-center gap-2 rounded-full border border-white/50 bg-white/85 py-1 pl-1 pr-3 text-sm font-semibold text-[#0F172A] shadow-sm backdrop-blur-md transition hover:bg-white'
                                                    : `flex items-center gap-2 rounded-full border py-1 pl-1 pr-3 text-sm font-semibold shadow-sm transition ${
                                                          isDark
                                                              ? 'border-slate-700/80 bg-slate-900/90 text-slate-100 hover:border-slate-600 hover:bg-slate-800'
                                                              : 'border-slate-200/90 bg-white text-[#0F172A] hover:border-slate-300 hover:bg-slate-50'
                                                      }`
                                            }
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
                                                className={`absolute right-0 mt-2.5 w-56 origin-top-right rounded-2xl border py-2 shadow-xl ${
                                                    isDark
                                                        ? 'border-slate-700 bg-slate-900 text-slate-100'
                                                        : 'border-[#E2E8F0] bg-white text-[#0F172A]'
                                                }`}
                                            >
                                                <div
                                                    className={`border-b px-4 py-2.5 ${
                                                        isDark
                                                            ? 'border-slate-800'
                                                            : 'border-[#E2E8F0]'
                                                    }`}
                                                >
                                                    <p className="truncate text-sm font-bold">
                                                        {user.name}
                                                    </p>
                                                    <p
                                                        className={`truncate text-xs ${
                                                            isDark
                                                                ? 'text-slate-400'
                                                                : 'text-[#64748B]'
                                                        }`}
                                                    >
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
                                                        className={`block px-4 py-2 text-sm font-medium transition ${
                                                            isDark
                                                                ? 'text-slate-200 hover:bg-slate-800 hover:text-blue-300'
                                                                : 'text-[#334155] hover:bg-slate-50 hover:text-[#1D4ED8]'
                                                        }`}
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
                                                        className={`block px-4 py-2 text-sm font-medium transition ${
                                                            isDark
                                                                ? 'text-slate-200 hover:bg-slate-800 hover:text-blue-300'
                                                                : 'text-[#334155] hover:bg-slate-50 hover:text-[#1D4ED8]'
                                                        }`}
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
                                                            className={`block px-4 py-2 text-sm font-medium transition ${
                                                                isDark
                                                                    ? 'text-slate-200 hover:bg-slate-800 hover:text-blue-300'
                                                                    : 'text-[#334155] hover:bg-slate-50 hover:text-[#1D4ED8]'
                                                            }`}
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
                                                        className={`block px-4 py-2 text-sm font-medium transition ${
                                                            isDark
                                                                ? 'text-slate-200 hover:bg-slate-800 hover:text-blue-300'
                                                                : 'text-[#334155] hover:bg-slate-50 hover:text-[#1D4ED8]'
                                                        }`}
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
                                                            className={`block px-4 py-2 text-sm font-medium transition ${
                                                                isDark
                                                                    ? 'text-slate-200 hover:bg-slate-800 hover:text-blue-300'
                                                                    : 'text-[#334155] hover:bg-slate-50 hover:text-[#1D4ED8]'
                                                            }`}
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
                                                            className={`block px-4 py-2 text-sm font-medium transition ${
                                                                isDark
                                                                    ? 'text-slate-200 hover:bg-slate-800 hover:text-blue-300'
                                                                    : 'text-[#334155] hover:bg-slate-50 hover:text-[#1D4ED8]'
                                                            }`}
                                                        >
                                                            Panel Admin
                                                        </Link>
                                                    )}
                                                </div>

                                                <div
                                                    className={`border-t pt-1 ${
                                                        isDark
                                                            ? 'border-slate-800'
                                                            : 'border-[#E2E8F0]'
                                                    }`}
                                                >
                                                    <Link
                                                        href={route('logout')}
                                                        method="post"
                                                        as="button"
                                                        role="menuitem"
                                                        onSuccess={() =>
                                                            router.flushAll()
                                                        }
                                                        className={`block w-full px-4 py-2 text-left text-sm font-semibold transition ${
                                                            isDark
                                                                ? 'text-red-400 hover:bg-red-950/50'
                                                                : 'text-[#B91C1C] hover:bg-red-50'
                                                        }`}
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
                                    <Link
                                        href={route('login')}
                                        prefetch="hover"
                                        cacheFor={CATALOG_SWR}
                                        className={`rounded-full border px-5 py-2 text-[13.5px] font-semibold backdrop-blur-md transition ${
                                            isDark
                                                ? 'border-white/40 bg-white/10 text-white hover:bg-white/20'
                                                : 'border-slate-300/90 bg-white/75 text-[#0F172A] hover:bg-white lg:border-white/65 lg:bg-slate-900/25 lg:text-white lg:hover:bg-slate-900/40'
                                        }`}
                                    >
                                        Masuk
                                    </Link>
                                    <Link
                                        href={route('register')}
                                        prefetch="hover"
                                        cacheFor={CATALOG_SWR}
                                        className={`rounded-full px-5 py-2 text-[13.5px] font-semibold text-white transition ${
                                            isTeal
                                                ? 'bg-[#0F766E] shadow-[0_8px_22px_rgba(15,118,110,0.4)] hover:bg-[#115E59]'
                                                : 'bg-[#2563EB] shadow-[0_8px_22px_rgba(37,99,235,0.4)] hover:bg-[#1D4ED8]'
                                        }`}
                                    >
                                        Daftar
                                    </Link>
                                </>
                            )}
                        </div>

                        {/* Mobile Right Actions */}
                        <div className="flex items-center gap-2 md:hidden">
                            {onToggleTheme && (
                                <button
                                    type="button"
                                    onClick={onToggleTheme}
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
                            )}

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
                {/* HERO CONTENT SLOT                                          */}
                {/* ========================================================== */}
                {heroContent && (
                    <section
                        className={`relative z-20 mx-auto max-w-[1360px] px-4 sm:px-8 lg:px-12 ${
                            compactHero
                                ? 'pb-14 pt-2 sm:pb-16 sm:pt-3 lg:pb-16 lg:pt-3'
                                : 'pb-16 pt-3 sm:pb-20 sm:pt-5 lg:pb-20 lg:pt-5'
                        }`}
                    >
                        {heroContent}
                    </section>
                )}

                {/* Signature Organic S-Curve Wave Divider */}
                {showHeroBackdrop && <HeroWaveMask isDark={isDark} />}
            </div>

            {/* ============================================================== */}
            {/* MAIN CONTENT                                                   */}
            {/* ============================================================== */}
            <main
                id="main-content"
                tabIndex={-1}
                className="flex-1 focus:outline-none"
            >
                {children}
            </main>

            {/* ============================================================== */}
            {/* MINIMAL EDITORIAL FOOTER                                       */}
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
                            href="/"
                            prefetch="hover"
                            cacheFor={CATALOG_SWR}
                            className="font-semibold transition hover:text-[#2563EB]"
                        >
                            Beranda
                        </Link>
                        <Link
                            href={route('facilities.index')}
                            prefetch="hover"
                            cacheFor={CATALOG_SWR}
                            className="font-semibold transition hover:text-[#2563EB]"
                        >
                            Ruangan
                        </Link>
                        <Link
                            href={route('canteens.index')}
                            prefetch="hover"
                            cacheFor={CATALOG_SWR}
                            className="font-semibold transition hover:text-[#0F766E]"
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
