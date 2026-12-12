import ApplicationLogo from '@/Components/ApplicationLogo';
import {
    DesktopSidebar,
    MobileBottomNav,
    MobileDrawer,
} from '@/Components/ResponsiveNav';
import Toast from '@/Components/UI/Toast';
import {
    BACKOFFICE_SWR,
    CATALOG_SWR,
    USER_SWR,
} from '@/lib/navigationCache';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';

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

export default function AppLayout({ title, children }) {
    const { url, component, props } = usePage();
    const { auth, flash, unreadNotificationsCount = 0 } = props;
    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
    const [userMenuOpen, setUserMenuOpen] = useState(false);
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

            setUserMenuOpen(false);
            setMobileMenuOpen(false);
        });
    }, []);

    const user = auth?.user ?? null;
    const roles = user?.roles ?? [];
    const permissions = user?.permissions ?? [];
    const isAdmin = roles.includes('Admin');
    const canApprove = isAdmin || roles.includes('Manager');
    const canVerifyCanteen = permissions.includes('canteen.verify');

    const isBackofficeRoute =
        url.startsWith('/admin') || url.startsWith('/manager');

    const isHomeActive = url === '/' || url.startsWith('/?');

    const isCanteenActive =
        url.startsWith('/canteens') ||
        (url.startsWith('/bookings/create') &&
            url.includes('resource_type=table_slot'));

    const isFacilitiesActive =
        url.startsWith('/facilities') ||
        (url.startsWith('/bookings/create') && !isCanteenActive);

    const isBookingsActive =
        url === '/bookings' ||
        (url.startsWith('/bookings/') && !url.startsWith('/bookings/create'));

    const isCanteenScannerActive = url.startsWith('/canteen/scanner');

    useEffect(() => {
        if (!userMenuOpen) {
            return undefined;
        }

        const handleClickOutside = (event) => {
            if (
                userMenuRef.current &&
                !userMenuRef.current.contains(event.target)
            ) {
                setUserMenuOpen(false);
            }
        };

        const handleEsc = (event) => {
            if (event.key === 'Escape') {
                setUserMenuOpen(false);
            }
        };

        document.addEventListener('mousedown', handleClickOutside);
        document.addEventListener('keydown', handleEsc);

        return () => {
            document.removeEventListener('mousedown', handleClickOutside);
            document.removeEventListener('keydown', handleEsc);
        };
    }, [userMenuOpen]);

    return (
        <div className="flex min-h-screen flex-col bg-[#F8FAFC] text-[#0F172A]">
            {title && <Head title={title} />}

            <a
                href="#main-content"
                className="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-[#1D4ED8] focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white focus:shadow-md"
            >
                Lewati ke konten utama
            </a>

            <header className="sticky top-0 z-30 transform-gpu border-b border-[#E2E8F0] bg-white/95 backdrop-blur-sm">
                <div className="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                    <div className="flex h-full items-center gap-8">
                        <Link
                            href="/"
                            prefetch={['mount', 'hover']}
                            cacheFor={CATALOG_SWR}
                            className="flex items-center gap-2.5 text-lg font-extrabold tracking-tight text-[#0F172A] transition-opacity hover:opacity-90"
                        >
                            <ApplicationLogo
                                alt=""
                                className="h-9 w-9 shrink-0 object-contain"
                            />
                            <span>
                                Campus
                                <span className="text-[#1D4ED8]">Space</span>
                            </span>
                        </Link>

                        <nav
                            aria-label="Navigasi utama"
                            className="hidden h-full items-center gap-1 md:flex"
                        >
                            <Link
                                href="/"
                                prefetch={['mount', 'hover']}
                                cacheFor={CATALOG_SWR}
                                aria-current={isHomeActive ? 'page' : undefined}
                                className={`relative inline-flex h-full items-center gap-2 px-3.5 text-sm font-semibold transition ${
                                    isHomeActive
                                        ? 'text-[#1D4ED8]'
                                        : 'text-[#475569] hover:text-[#0F172A]'
                                }`}
                            >
                                <svg
                                    aria-hidden="true"
                                    className="h-4 w-4"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                >
                                    <path d="M3 9.5L12 3l9 6.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V9.5z" />
                                </svg>
                                <span>Beranda</span>
                                {isHomeActive && (
                                    <span className="absolute inset-x-2 bottom-0 h-[2.5px] rounded-full bg-[#1D4ED8]" />
                                )}
                            </Link>

                            <Link
                                href={route('facilities.index')}
                                prefetch={['mount', 'hover']}
                                cacheFor={CATALOG_SWR}
                                aria-current={
                                    isFacilitiesActive ? 'page' : undefined
                                }
                                className={`relative inline-flex h-full items-center gap-2 px-3.5 text-sm font-semibold transition ${
                                    isFacilitiesActive
                                        ? 'text-[#1D4ED8]'
                                        : 'text-[#475569] hover:text-[#0F172A]'
                                }`}
                            >
                                <svg
                                    aria-hidden="true"
                                    className="h-4 w-4"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                >
                                    <rect x="3" y="3" width="7" height="7" rx="1.5" />
                                    <rect x="14" y="3" width="7" height="7" rx="1.5" />
                                    <rect x="3" y="14" width="7" height="7" rx="1.5" />
                                    <rect x="14" y="14" width="7" height="7" rx="1.5" />
                                </svg>
                                <span>Ruangan</span>
                                {isFacilitiesActive && (
                                    <span className="absolute inset-x-2 bottom-0 h-[2.5px] rounded-full bg-[#1D4ED8]" />
                                )}
                            </Link>

                            <Link
                                href={route('canteens.index')}
                                prefetch={['mount', 'hover']}
                                cacheFor={CATALOG_SWR}
                                aria-current={
                                    isCanteenActive ? 'page' : undefined
                                }
                                className={`relative inline-flex h-full items-center gap-2 px-3.5 text-sm font-semibold transition ${
                                    isCanteenActive
                                        ? 'text-[#0F766E]'
                                        : 'text-[#475569] hover:text-[#0F172A]'
                                }`}
                            >
                                <svg
                                    aria-hidden="true"
                                    className="h-4 w-4"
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
                                <span>Kantin</span>
                                {isCanteenActive && (
                                    <span className="absolute inset-x-2 bottom-0 h-[2.5px] rounded-full bg-[#0F766E]" />
                                )}
                            </Link>

                            {user && (
                                <Link
                                    href={route('bookings.index')}
                                    prefetch={['mount', 'hover']}
                                    cacheFor={USER_SWR}
                                    aria-current={
                                        isBookingsActive ? 'page' : undefined
                                    }
                                    className={`relative inline-flex h-full items-center gap-2 px-3.5 text-sm font-semibold transition ${
                                        isBookingsActive
                                            ? 'text-[#1D4ED8]'
                                            : 'text-[#475569] hover:text-[#0F172A]'
                                    }`}
                                >
                                    <svg
                                        aria-hidden="true"
                                        className="h-4 w-4"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2"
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
                                        <path d="M16 2v4" />
                                        <path d="M8 2v4" />
                                        <path d="M3 10h18" />
                                        <path d="M9 16l2 2 4-4" />
                                    </svg>
                                    <span>Booking Saya</span>
                                    {isBookingsActive && (
                                        <span className="absolute inset-x-2 bottom-0 h-[2.5px] rounded-full bg-[#1D4ED8]" />
                                    )}
                                </Link>
                            )}

                            {canVerifyCanteen && (
                                <Link
                                    href={route('canteen.scanner.index')}
                                    prefetch="hover"
                                    cacheFor={BACKOFFICE_SWR}
                                    aria-current={
                                        isCanteenScannerActive
                                            ? 'page'
                                            : undefined
                                    }
                                    className={`relative inline-flex h-full items-center gap-2 px-3.5 text-sm font-semibold transition ${
                                        isCanteenScannerActive
                                            ? 'text-[#0F766E]'
                                            : 'text-[#475569] hover:text-[#0F172A]'
                                    }`}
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
                                        <path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2M7 8h4M7 12h10M7 16h4" />
                                    </svg>
                                    <span>Scanner Kantin</span>
                                    {isCanteenScannerActive && (
                                        <span className="absolute inset-x-2 bottom-0 h-[2.5px] rounded-full bg-[#0F766E]" />
                                    )}
                                </Link>
                            )}

                            {canApprove && (
                                <Link
                                    href={route('manager.index')}
                                    prefetch="hover"
                                    cacheFor={BACKOFFICE_SWR}
                                    className={`relative inline-flex h-full items-center px-3 text-sm font-semibold transition ${
                                        url.startsWith('/manager')
                                            ? 'text-[#1D4ED8]'
                                            : 'text-[#475569] hover:text-[#0F172A]'
                                    }`}
                                >
                                    Manager
                                    {url.startsWith('/manager') && (
                                        <span className="absolute inset-x-2 bottom-0 h-[2.5px] rounded-full bg-[#1D4ED8]" />
                                    )}
                                </Link>
                            )}

                            {isAdmin && (
                                <Link
                                    href={route('admin.index')}
                                    prefetch="hover"
                                    cacheFor={BACKOFFICE_SWR}
                                    className={`relative inline-flex h-full items-center px-3 text-sm font-semibold transition ${
                                        url.startsWith('/admin')
                                            ? 'text-[#1D4ED8]'
                                            : 'text-[#475569] hover:text-[#0F172A]'
                                    }`}
                                >
                                    Admin
                                    {url.startsWith('/admin') && (
                                        <span className="absolute inset-x-2 bottom-0 h-[2.5px] rounded-full bg-[#1D4ED8]" />
                                    )}
                                </Link>
                            )}
                        </nav>
                    </div>

                    <div className="hidden items-center gap-3 md:flex">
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
                                    className="relative inline-flex h-10 w-10 items-center justify-center rounded-full text-[#334155] transition hover:bg-slate-100 hover:text-[#0F172A]"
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
                                        <span className="absolute right-2 top-2 h-2.5 w-2.5 rounded-full bg-[#EF4444] ring-2 ring-white" />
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
                                        className="flex items-center gap-2 rounded-full py-1 pl-1 pr-2 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-[#0F766E] focus:ring-offset-2"
                                    >
                                        {user.avatar_url ? (
                                            <img
                                                src={user.avatar_url}
                                                alt=""
                                                decoding="async"
                                                className="h-9 w-9 rounded-full object-cover shadow-sm ring-2 ring-white"
                                            />
                                        ) : (
                                            <span className="inline-flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-br from-[#0F766E] to-[#1D4ED8] text-xs font-bold text-white shadow-sm ring-2 ring-white">
                                                {getInitials(user.name)}
                                            </span>
                                        )}
                                        <svg
                                            aria-hidden="true"
                                            className={`h-4 w-4 text-[#64748B] transition-transform ${
                                                userMenuOpen ? 'rotate-180' : ''
                                            }`}
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            strokeWidth="2"
                                            strokeLinecap="round"
                                            strokeLinejoin="round"
                                        >
                                            <path d="M6 9l6 6 6-6" />
                                        </svg>
                                    </button>

                                    {userMenuOpen && (
                                        <div
                                            role="menu"
                                            className="absolute right-0 mt-2 w-56 origin-top-right rounded-2xl border border-[#E2E8F0] bg-white py-2 shadow-tokenMd"
                                        >
                                            <div className="border-b border-[#E2E8F0] px-4 py-2.5">
                                                <p className="truncate text-sm font-bold text-[#0F172A]">
                                                    {user.name}
                                                </p>
                                                <p className="truncate text-xs text-[#64748B]">
                                                    {user.email}
                                                </p>
                                            </div>

                                            <div className="py-1">
                                                <Link
                                                    href={route('dashboard')}
                                                    prefetch="hover"
                                                    cacheFor={USER_SWR}
                                                    role="menuitem"
                                                    onClick={() =>
                                                        setUserMenuOpen(false)
                                                    }
                                                    className="block px-4 py-2 text-sm font-medium text-[#334155] transition hover:bg-slate-50 hover:text-[#0F172A]"
                                                >
                                                    Dashboard
                                                </Link>
                                                <Link
                                                    href={route('bookings.index')}
                                                    prefetch="hover"
                                                    cacheFor={USER_SWR}
                                                    role="menuitem"
                                                    onClick={() =>
                                                        setUserMenuOpen(false)
                                                    }
                                                    className="block px-4 py-2 text-sm font-medium text-[#334155] transition hover:bg-slate-50 hover:text-[#0F172A]"
                                                >
                                                    Booking Saya
                                                </Link>
                                                {canVerifyCanteen && (
                                                    <Link
                                                        href={route(
                                                            'canteen.scanner.index',
                                                        )}
                                                        prefetch="hover"
                                                        cacheFor={BACKOFFICE_SWR}
                                                        role="menuitem"
                                                        onClick={() =>
                                                            setUserMenuOpen(
                                                                false,
                                                            )
                                                        }
                                                        className="block px-4 py-2 text-sm font-medium text-[#334155] transition hover:bg-slate-50 hover:text-[#0F172A]"
                                                    >
                                                        Scanner Kantin
                                                    </Link>
                                                )}
                                                <Link
                                                    href={route('profile.edit')}
                                                    prefetch="hover"
                                                    cacheFor={USER_SWR}
                                                    role="menuitem"
                                                    onClick={() =>
                                                        setUserMenuOpen(false)
                                                    }
                                                    className="block px-4 py-2 text-sm font-medium text-[#334155] transition hover:bg-slate-50 hover:text-[#0F172A]"
                                                >
                                                    Profil
                                                </Link>
                                                {canApprove && (
                                                    <Link
                                                        href={route(
                                                            'manager.index',
                                                        )}
                                                        prefetch="hover"
                                                        cacheFor={BACKOFFICE_SWR}
                                                        role="menuitem"
                                                        onClick={() =>
                                                            setUserMenuOpen(
                                                                false,
                                                            )
                                                        }
                                                        className="block px-4 py-2 text-sm font-medium text-[#334155] transition hover:bg-slate-50 hover:text-[#0F172A]"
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
                                                        cacheFor={BACKOFFICE_SWR}
                                                        role="menuitem"
                                                        onClick={() =>
                                                            setUserMenuOpen(
                                                                false,
                                                            )
                                                        }
                                                        className="block px-4 py-2 text-sm font-medium text-[#334155] transition hover:bg-slate-50 hover:text-[#0F172A]"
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
                                                    onClick={() =>
                                                        setUserMenuOpen(false)
                                                    }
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
                                <Link
                                    href={route('login')}
                                    prefetch="hover"
                                    cacheFor={CATALOG_SWR}
                                    className="rounded-lg px-3.5 py-2 text-sm font-semibold text-[#475569] transition hover:bg-slate-100 hover:text-[#0F172A]"
                                >
                                    Masuk
                                </Link>
                                <Link
                                    href={route('register')}
                                    prefetch="hover"
                                    cacheFor={CATALOG_SWR}
                                    className="rounded-lg bg-[#1D4ED8] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E40AF]"
                                >
                                    Daftar
                                </Link>
                            </>
                        )}
                    </div>

                    <div className="flex items-center gap-2 md:hidden">
                        {user && (
                            <Link
                                href={route('notifications.index')}
                                prefetch="hover"
                                cacheFor={USER_SWR}
                                aria-label="Notifikasi"
                                className="relative inline-flex h-10 w-10 items-center justify-center rounded-lg text-[#475569] hover:bg-slate-100"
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
                                    <span className="absolute right-2 top-2 h-2 w-2 rounded-full bg-[#EF4444]" />
                                )}
                            </Link>
                        )}

                        <button
                            type="button"
                            onClick={toggleMobileMenu}
                            aria-expanded={mobileMenuOpen}
                            aria-controls="mobile-nav"
                            aria-label="Toggle navigasi"
                            className="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-[#E2E8F0] text-[#475569] hover:bg-slate-100 hover:text-[#0F172A]"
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

            <div className="mx-auto flex w-full max-w-7xl flex-1">
                {isBackofficeRoute && (
                    <DesktopSidebar
                        user={user}
                        isAdmin={isAdmin}
                        canApprove={canApprove}
                        canVerifyCanteen={canVerifyCanteen}
                        unreadNotificationsCount={unreadNotificationsCount}
                    />
                )}

                <div className="flex min-w-0 flex-1 flex-col">
                    {(flash?.success || flash?.error || flash?.warning) && (
                        <div className="w-full space-y-2 px-4 pt-4 sm:px-6 lg:px-8">
                            {flash?.success && (
                                <Toast
                                    variant="success"
                                    message={flash.success}
                                />
                            )}
                            {flash?.warning && (
                                <Toast
                                    variant="warning"
                                    message={flash.warning}
                                />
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

                    <main
                        id="main-content"
                        tabIndex={-1}
                        className="w-full min-w-0 flex-1 px-4 py-6 pb-24 focus:outline-none sm:px-6 md:pb-8 lg:px-8"
                    >
                        <div key={component} className="animate-page-enter">
                            {children}
                        </div>
                    </main>
                </div>
            </div>

            <footer className="border-t border-[#E2E8F0] bg-white pb-16 md:pb-0">
                <div className="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 px-4 py-4 text-xs text-[#475569] sm:flex-row sm:px-6 lg:px-8">
                    <p>
                        &copy; {new Date().getFullYear()} CampusSpace — Sistem
                        Reservasi Ruangan &amp; Kantin Kampus
                    </p>
                    <p>Zona waktu: Asia/Jakarta (WIB)</p>
                </div>
            </footer>

            <MobileBottomNav
                user={user}
                mobileMenuOpen={mobileMenuOpen}
                onOpenMenu={toggleMobileMenu}
            />
        </div>
    );
}

export function renderAppLayout(page) {
    return <AppLayout>{page}</AppLayout>;
}
