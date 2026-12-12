import ApplicationLogo from '@/Components/ApplicationLogo';
import {
    BACKOFFICE_SWR,
    CATALOG_SWR,
    USER_SWR,
} from '@/lib/navigationCache';
import { Link, router, usePage } from '@inertiajs/react';
import { memo, useEffect, useRef } from 'react';

function NavIcon({ path, className = 'h-5 w-5' }) {
    return (
        <svg
            aria-hidden="true"
            className={className}
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.9"
            strokeLinecap="round"
            strokeLinejoin="round"
        >
            <path d={path} />
        </svg>
    );
}

/**
 * Navigasi responsif CampusSpace:
 * - Sidebar ringkas pada desktop (>= 1024 px) untuk pengguna terautentikasi.
 * - Bottom navigation bar satu tangan pada mobile (< 768 px).
 * - Drawer menu sekunder mobile dengan dukungan ESC dan focus return.
 */
export const DesktopSidebar = memo(function DesktopSidebar({
    user,
    isAdmin,
    canApprove,
    canVerifyCanteen = false,
    unreadNotificationsCount = 0,
}) {
    const { url } = usePage();

    if (!user) {
        return null;
    }

    const isActive = (href) => {
        try {
            const path = new URL(href, 'http://localhost').pathname;
            if (path === '/') {
                return url === '/';
            }
            return url === path || url.startsWith(`${path}/`);
        } catch {
            return false;
        }
    };

    const primaryLinks = [
        {
            label: 'Dashboard',
            href: route('dashboard'),
            cacheFor: USER_SWR,
            icon: 'M3 9.5L12 3l9 6.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V9.5z',
        },
        {
            label: 'Katalog Fasilitas',
            href: route('facilities.index'),
            cacheFor: CATALOG_SWR,
            icon: 'M3 21h18M5 21V7l8-4v18M19 21V11l-6-4',
        },
        {
            label: 'Katalog Kantin',
            href: route('canteens.index'),
            cacheFor: CATALOG_SWR,
            icon: 'M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2M7 2v20M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7',
        },
        {
            label: 'Reservasi Saya',
            href: route('bookings.index'),
            cacheFor: USER_SWR,
            icon: 'M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z',
        },
        ...(canVerifyCanteen
            ? [
                  {
                      label: 'Scanner Kantin',
                      href: route('canteen.scanner.index'),
                      cacheFor: BACKOFFICE_SWR,
                      icon: 'M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2M7 8h4M7 12h10M7 16h4',
                  },
              ]
            : []),
        {
            label: 'Notifikasi',
            href: route('notifications.index'),
            badge: unreadNotificationsCount,
            cacheFor: USER_SWR,
            icon: 'M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 0 1-3.46 0',
        },
    ];

    const managerLinks = canApprove
        ? [
              {
                  label: 'Dashboard Manager',
                  href: route('manager.index'),
                  cacheFor: BACKOFFICE_SWR,
                  icon: 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
              },
              {
                  label: 'Antrean Approval',
                  href: route('manager.reservations.index'),
                  cacheFor: BACKOFFICE_SWR,
                  icon: 'M9 11l3 3L22 4M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11',
              },
              {
                  label: 'Kalender',
                  href: route('manager.calendar.index'),
                  cacheFor: BACKOFFICE_SWR,
                  icon: 'M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z',
              },
              {
                  label: 'Laporan',
                  href: route('manager.reports.index'),
                  cacheFor: BACKOFFICE_SWR,
                  icon: 'M18 20V10M12 20V4M6 20v-6',
              },
              {
                  label: 'Blackout',
                  href: route('manager.blackouts.index'),
                  cacheFor: BACKOFFICE_SWR,
                  icon: 'M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728L5.636 5.636',
              },
          ]
        : [];

    const adminLinks = isAdmin
        ? [
              {
                  label: 'Overview',
                  href: route('admin.index'),
                  cacheFor: BACKOFFICE_SWR,
                  icon: 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
              },
              {
                  label: 'Kelola Ruangan',
                  href: route('admin.facilities.index'),
                  cacheFor: BACKOFFICE_SWR,
                  icon: 'M3 21h18M5 21V7l8-4v18M19 21V11l-6-4',
              },
              {
                  label: 'Kelola Kantin',
                  href: route('admin.canteens.index'),
                  cacheFor: BACKOFFICE_SWR,
                  icon: 'M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2M7 2v20M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7',
              },
              {
                  label: 'Gedung',
                  href: route('admin.buildings.index'),
                  cacheFor: BACKOFFICE_SWR,
                  icon: 'M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16M14 9h4a2 2 0 0 1 2 2v10M2 21h20M8 7h2M8 11h2M8 15h2',
              },
              {
                  label: 'Tipe Fasilitas',
                  href: route('admin.facility-types.index'),
                  cacheFor: BACKOFFICE_SWR,
                  icon: 'M12 2 2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5',
              },
              {
                  label: 'Pengguna',
                  href: route('admin.users.index'),
                  cacheFor: BACKOFFICE_SWR,
                  icon: 'M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75',
              },
              {
                  label: 'Laporan & CSV',
                  href: route('admin.reports.index'),
                  cacheFor: BACKOFFICE_SWR,
                  icon: 'M18 20V10M12 20V4M6 20v-6',
              },
              {
                  label: 'Audit Log',
                  href: route('admin.audit-logs.index'),
                  cacheFor: BACKOFFICE_SWR,
                  icon: 'M12 8v4l3 2M3.05 11a9 9 0 1 1 .5 4M3 4v5h5',
              },
          ]
        : [];

    const renderGroup = (heading, items) => (
        <div className="space-y-1">
            <p className="px-3 text-[11px] font-bold uppercase tracking-wider text-[#64748B]">
                {heading}
            </p>
            {items.map((item) => {
                const active = isActive(item.href);

                return (
                    <Link
                        key={item.href}
                        href={item.href}
                        prefetch="hover"
                        cacheFor={item.cacheFor}
                        aria-current={active ? 'page' : undefined}
                        className={`flex items-center justify-between gap-2 rounded-xl px-3 py-2 text-sm font-medium transition ${
                            active
                                ? 'bg-[#EFF6FF] font-semibold text-[#1D4ED8]'
                                : 'text-[#475569] hover:bg-slate-100 hover:text-[#0F172A]'
                        }`}
                    >
                        <span className="flex min-w-0 items-center gap-2.5">
                            {item.icon && (
                                <NavIcon
                                    path={item.icon}
                                    className={`h-4 w-4 shrink-0 ${
                                        active
                                            ? 'text-[#1D4ED8]'
                                            : 'text-[#64748B]'
                                    }`}
                                />
                            )}
                            <span className="truncate">{item.label}</span>
                        </span>
                        {item.badge > 0 && (
                            <span className="inline-flex h-5 min-w-[20px] items-center justify-center rounded-full bg-[#1D4ED8] px-1.5 text-[11px] font-bold text-white">
                                {item.badge}
                            </span>
                        )}
                    </Link>
                );
            })}
        </div>
    );

    return (
        <aside
            aria-label="Navigasi samping"
            className="hidden w-60 shrink-0 border-r border-[#E2E8F0] bg-white lg:flex lg:flex-col lg:justify-between"
        >
            <nav className="sticky top-[61px] flex max-h-[calc(100vh-61px)] flex-1 flex-col justify-between overflow-y-auto p-4">
                <div className="space-y-6">
                    {adminLinks.length > 0 && renderGroup('Admin', adminLinks)}
                    {managerLinks.length > 0 &&
                        renderGroup('Pengelola', managerLinks)}
                    {renderGroup('Menu Utama', primaryLinks)}
                </div>

                <div className="mt-6 rounded-2xl border border-[#E2E8F0]/80 bg-[#F8FAFC] p-4 text-center">
                    <ApplicationLogo
                        alt=""
                        className="mx-auto h-10 w-10 object-contain"
                    />
                    <p className="mt-2 text-xs font-bold text-[#0F172A]">
                        CampusSpace
                    </p>
                    <p className="mt-0.5 text-[11px] leading-tight text-[#64748B]">
                        Smart Booking, Better Campus Life
                    </p>
                </div>
            </nav>
        </aside>
    );
});

export const MobileBottomNav = memo(function MobileBottomNav({
    user,
    onOpenMenu,
    mobileMenuOpen,
}) {
    const items = [
        {
            label: 'Beranda',
            href: '/',
            cacheFor: CATALOG_SWR,
            icon: 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0h6',
        },
        {
            label: 'Fasilitas',
            href: route('facilities.index'),
            cacheFor: CATALOG_SWR,
            icon: 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5',
        },
        {
            label: 'Kantin',
            href: route('canteens.index'),
            cacheFor: CATALOG_SWR,
            icon: 'M3 3h18M5 7h14l-1 12H6L5 7zm5 4v4m4-4v4',
        },
        user
            ? {
                  label: 'Reservasi',
                  href: route('bookings.index'),
                  cacheFor: USER_SWR,
                  icon: 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
              }
            : {
                  label: 'Masuk',
                  href: route('login'),
                  cacheFor: CATALOG_SWR,
                  icon: 'M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1',
              },
    ];

    return (
        <nav
            aria-label="Navigasi bawah mobile"
            className="fixed inset-x-0 bottom-0 z-30 transform-gpu border-t border-[#E2E8F0] bg-white/95 backdrop-blur-sm [padding-bottom:env(safe-area-inset-bottom)] md:hidden"
        >
            <div className="grid w-full grid-cols-5">
                {items.map((item) => (
                    <Link
                        key={item.label}
                        href={item.href}
                        prefetch={['mount', 'click']}
                        cacheFor={item.cacheFor}
                        className="flex min-h-[56px] min-w-0 flex-col items-center justify-center gap-0.5 px-1 text-[11px] font-medium text-[#475569] transition-colors hover:text-[#1D4ED8]"
                    >
                        <NavIcon path={item.icon} className="h-5 w-5 shrink-0" />
                        <span className="max-w-full truncate">{item.label}</span>
                    </Link>
                ))}
                <button
                    type="button"
                    onClick={onOpenMenu}
                    aria-expanded={mobileMenuOpen}
                    aria-controls="mobile-nav"
                    className="flex min-h-[56px] min-w-0 flex-col items-center justify-center gap-0.5 px-1 text-[11px] font-medium text-[#475569] transition hover:text-[#1D4ED8]"
                >
                    <NavIcon
                        path={
                            mobileMenuOpen
                                ? 'M6 18L18 6M6 6l12 12'
                                : 'M4 6h16M4 12h16M4 18h16'
                        }
                        className="h-5 w-5 shrink-0"
                    />
                    <span className="max-w-full truncate">Menu</span>
                </button>
            </div>
        </nav>
    );
});

export const MobileDrawer = memo(function MobileDrawer({
    open,
    onClose,
    user,
    isAdmin,
    canApprove,
    canVerifyCanteen = false,
    unreadNotificationsCount = 0,
    isDark = false,
    onToggleTheme = null,
}) {
    const drawerRef = useRef(null);
    const onCloseRef = useRef(onClose);

    useEffect(() => {
        onCloseRef.current = onClose;
    }, [onClose]);

    useEffect(() => {
        if (!open) {
            return undefined;
        }

        const handleEsc = (event) => {
            if (event.key === 'Escape') {
                onCloseRef.current?.();
            }
        };

        document.addEventListener('keydown', handleEsc);
        return () => document.removeEventListener('keydown', handleEsc);
    }, [open]);

    if (!open) {
        return null;
    }

    const itemClass = isDark
        ? 'rounded-xl px-3 py-2 text-slate-100 transition hover:bg-slate-800/90'
        : 'rounded-xl px-3 py-2 text-[#0F172A] transition hover:bg-slate-100';

    return (
        <div
            ref={drawerRef}
            id="mobile-nav"
            className={`border-t px-4 py-3.5 shadow-xl backdrop-blur-md md:hidden ${
                isDark
                    ? 'border-slate-800 bg-[#0B1220]/95 text-slate-100'
                    : 'border-[#E2E8F0] bg-white/95 text-[#0F172A]'
            }`}
        >
            {onToggleTheme && (
                <div
                    className={`mb-3 flex items-center justify-between rounded-2xl border px-3.5 py-2.5 ${
                        isDark
                            ? 'border-slate-800 bg-slate-900/90'
                            : 'border-slate-200/80 bg-[#FAFBFD]'
                    }`}
                >
                    <span
                        className={`text-xs font-bold ${
                            isDark ? 'text-slate-300' : 'text-[#475569]'
                        }`}
                    >
                        Tampilan
                    </span>
                    <div
                        role="group"
                        aria-label="Pilih mode tampilan"
                        className={`inline-flex items-center rounded-full p-0.5 ${
                            isDark ? 'bg-slate-800' : 'bg-slate-200/80'
                        }`}
                    >
                        <button
                            type="button"
                            onClick={() => {
                                if (isDark) {
                                    onToggleTheme();
                                }
                            }}
                            aria-pressed={!isDark}
                            className={`inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold transition ${
                                !isDark
                                    ? 'bg-white text-[#0F172A] shadow-sm'
                                    : 'text-slate-400 hover:text-slate-200'
                            }`}
                        >
                            <svg
                                aria-hidden="true"
                                className="h-3.5 w-3.5"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                            >
                                <circle cx="12" cy="12" r="4" />
                                <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
                            </svg>
                            <span>Terang</span>
                        </button>
                        <button
                            type="button"
                            onClick={() => {
                                if (!isDark) {
                                    onToggleTheme();
                                }
                            }}
                            aria-pressed={isDark}
                            className={`inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold transition ${
                                isDark
                                    ? 'bg-[#2563EB] text-white shadow-sm'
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
                                strokeLinecap="round"
                                strokeLinejoin="round"
                            >
                                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z" />
                            </svg>
                            <span>Gelap</span>
                        </button>
                    </div>
                </div>
            )}

            <div className="flex flex-col gap-1 text-sm font-medium">
                <Link
                    href="/"
                    prefetch="hover"
                    cacheFor={CATALOG_SWR}
                    onClick={onClose}
                    className={itemClass}
                >
                    Beranda
                </Link>
                <Link
                    href={route('facilities.index')}
                    prefetch="hover"
                    cacheFor={CATALOG_SWR}
                    onClick={onClose}
                    className={itemClass}
                >
                    Katalog Fasilitas
                </Link>
                <Link
                    href={route('canteens.index')}
                    prefetch="hover"
                    cacheFor={CATALOG_SWR}
                    onClick={onClose}
                    className={itemClass}
                >
                    Katalog Kantin
                </Link>
                {user ? (
                    <>
                        <Link
                            href={route('bookings.index')}
                            prefetch="hover"
                            cacheFor={USER_SWR}
                            onClick={onClose}
                            className={itemClass}
                        >
                            Reservasi Saya
                        </Link>
                        {canVerifyCanteen && (
                            <Link
                                href={route('canteen.scanner.index')}
                                prefetch="hover"
                                cacheFor={BACKOFFICE_SWR}
                                onClick={onClose}
                                className={itemClass}
                            >
                                Scanner Kantin
                            </Link>
                        )}
                        <Link
                            href={route('notifications.index')}
                            prefetch="hover"
                            cacheFor={USER_SWR}
                            onClick={onClose}
                            className={`flex items-center justify-between ${itemClass}`}
                        >
                            <span>Notifikasi</span>
                            {unreadNotificationsCount > 0 && (
                                <span className="inline-flex h-5 min-w-[20px] items-center justify-center rounded-full bg-[#2563EB] px-1.5 text-[11px] font-bold text-white">
                                    {unreadNotificationsCount}
                                </span>
                            )}
                        </Link>
                        <Link
                            href={route('dashboard')}
                            prefetch="hover"
                            cacheFor={USER_SWR}
                            onClick={onClose}
                            className={itemClass}
                        >
                            Dashboard
                        </Link>
                        <Link
                            href={route('profile.edit')}
                            prefetch="hover"
                            cacheFor={USER_SWR}
                            onClick={onClose}
                            className={itemClass}
                        >
                            Profil
                        </Link>
                        {canApprove && (
                            <>
                                <Link
                                    href={route('manager.index')}
                                    prefetch="hover"
                                    cacheFor={BACKOFFICE_SWR}
                                    onClick={onClose}
                                    className={itemClass}
                                >
                                    Panel Manager
                                </Link>
                                <Link
                                    href={route('manager.reports.index')}
                                    prefetch="hover"
                                    cacheFor={BACKOFFICE_SWR}
                                    onClick={onClose}
                                    className={itemClass}
                                >
                                    Laporan Manager
                                </Link>
                            </>
                        )}
                        {isAdmin && (
                            <>
                                <Link
                                    href={route('admin.index')}
                                    prefetch="hover"
                                    cacheFor={BACKOFFICE_SWR}
                                    onClick={onClose}
                                    className={itemClass}
                                >
                                    Dashboard Admin
                                </Link>
                                <Link
                                    href={route('admin.facilities.index')}
                                    prefetch="hover"
                                    cacheFor={BACKOFFICE_SWR}
                                    onClick={onClose}
                                    className={itemClass}
                                >
                                    Master Fasilitas
                                </Link>
                                <Link
                                    href={route('admin.canteens.index')}
                                    prefetch="hover"
                                    cacheFor={BACKOFFICE_SWR}
                                    onClick={onClose}
                                    className={itemClass}
                                >
                                    Master Kantin
                                </Link>
                                <Link
                                    href={route('admin.buildings.index')}
                                    prefetch="hover"
                                    cacheFor={BACKOFFICE_SWR}
                                    onClick={onClose}
                                    className={itemClass}
                                >
                                    Gedung
                                </Link>
                                <Link
                                    href={route('admin.facility-types.index')}
                                    prefetch="hover"
                                    cacheFor={BACKOFFICE_SWR}
                                    onClick={onClose}
                                    className={itemClass}
                                >
                                    Tipe Fasilitas
                                </Link>
                                <Link
                                    href={route('admin.users.index')}
                                    prefetch="hover"
                                    cacheFor={BACKOFFICE_SWR}
                                    onClick={onClose}
                                    className={itemClass}
                                >
                                    Pengguna
                                </Link>
                                <Link
                                    href={route('admin.reports.index')}
                                    prefetch="hover"
                                    cacheFor={BACKOFFICE_SWR}
                                    onClick={onClose}
                                    className={itemClass}
                                >
                                    Laporan
                                </Link>
                                <Link
                                    href={route('admin.audit-logs.index')}
                                    prefetch="hover"
                                    cacheFor={BACKOFFICE_SWR}
                                    onClick={onClose}
                                    className={itemClass}
                                >
                                    Audit Log
                                </Link>
                            </>
                        )}
                        <Link
                            href={route('logout')}
                            method="post"
                            as="button"
                            onSuccess={() => router.flushAll()}
                            className={`rounded-xl px-3 py-2 text-left font-semibold transition ${
                                isDark
                                    ? 'text-red-400 hover:bg-red-950/50'
                                    : 'text-[#B91C1C] hover:bg-red-50'
                            }`}
                        >
                            Keluar ({user.name})
                        </Link>
                    </>
                ) : (
                    <>
                        <Link
                            href={route('login')}
                            prefetch="hover"
                            cacheFor={CATALOG_SWR}
                            onClick={onClose}
                            className={itemClass}
                        >
                            Masuk
                        </Link>
                        <Link
                            href={route('register')}
                            prefetch="hover"
                            cacheFor={CATALOG_SWR}
                            onClick={onClose}
                            className="mt-1 rounded-full bg-[#2563EB] px-4 py-2.5 text-center font-bold text-white shadow-sm transition hover:bg-[#1D4ED8]"
                        >
                            Daftar
                        </Link>
                    </>
                )}
            </div>
        </div>
    );
});
