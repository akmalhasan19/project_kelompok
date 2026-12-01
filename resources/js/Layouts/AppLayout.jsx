import {
    DesktopSidebar,
    MobileBottomNav,
    MobileDrawer,
} from '@/Components/ResponsiveNav';
import Toast from '@/Components/UI/Toast';
import { Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';

export default function AppLayout({ title, children }) {
    const { auth, flash, unreadNotificationsCount = 0 } = usePage().props;
    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);

    const user = auth?.user ?? null;
    const roles = user?.roles ?? [];
    const isAdmin = roles.includes('Admin');
    const canApprove = isAdmin || roles.includes('Manager');

    return (
        <div className="flex min-h-screen flex-col bg-[#F8FAFC] text-[#0F172A]">
            {title && <Head title={title} />}

            <a
                href="#main-content"
                className="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-[#1D4ED8] focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white focus:shadow-md"
            >
                Lewati ke konten utama
            </a>

            <header className="sticky top-0 z-30 border-b border-[#E2E8F0] bg-white/95 backdrop-blur">
                <div className="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 sm:px-6 lg:px-8">
                    <div className="flex items-center gap-6">
                        <Link
                            href="/"
                            className="flex items-center gap-2 text-lg font-bold tracking-tight text-[#1D4ED8] hover:text-[#1E40AF]"
                        >
                            <span
                                aria-hidden="true"
                                className="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-[#1D4ED8] text-sm font-bold text-white"
                            >
                                CS
                            </span>
                            <span>CampusSpace</span>
                        </Link>

                        <nav
                            aria-label="Navigasi utama"
                            className="hidden items-center gap-2 text-sm font-medium text-[#475569] md:flex lg:hidden"
                        >
                            <Link
                                href="/"
                                className="rounded-md px-2.5 py-1.5 transition hover:bg-slate-100 hover:text-[#0F172A]"
                            >
                                Beranda
                            </Link>
                            <Link
                                href={route('facilities.index')}
                                className="rounded-md px-2.5 py-1.5 transition hover:bg-slate-100 hover:text-[#0F172A]"
                            >
                                Fasilitas
                            </Link>
                            <Link
                                href={route('canteens.index')}
                                className="rounded-md px-2.5 py-1.5 transition hover:bg-slate-100 hover:text-[#0F172A]"
                            >
                                Kantin
                            </Link>
                            {user && (
                                <Link
                                    href={route('bookings.index')}
                                    className="rounded-md px-2.5 py-1.5 transition hover:bg-slate-100 hover:text-[#0F172A]"
                                >
                                    Reservasi
                                </Link>
                            )}
                            {canApprove && (
                                <Link
                                    href={route('manager.index')}
                                    className="rounded-md px-2.5 py-1.5 transition hover:bg-slate-100 hover:text-[#0F172A]"
                                >
                                    Manager
                                </Link>
                            )}
                            {isAdmin && (
                                <Link
                                    href={route('admin.index')}
                                    className="rounded-md px-2.5 py-1.5 transition hover:bg-slate-100 hover:text-[#0F172A]"
                                >
                                    Admin
                                </Link>
                            )}
                        </nav>

                        {!user && (
                            <nav
                                aria-label="Navigasi publik"
                                className="hidden items-center gap-3 text-sm font-medium text-[#475569] lg:flex"
                            >
                                <Link
                                    href="/"
                                    className="rounded-md px-2.5 py-1.5 transition hover:bg-slate-100 hover:text-[#0F172A]"
                                >
                                    Beranda
                                </Link>
                                <Link
                                    href={route('facilities.index')}
                                    className="rounded-md px-2.5 py-1.5 transition hover:bg-slate-100 hover:text-[#0F172A]"
                                >
                                    Fasilitas
                                </Link>
                                <Link
                                    href={route('canteens.index')}
                                    className="rounded-md px-2.5 py-1.5 transition hover:bg-slate-100 hover:text-[#0F172A]"
                                >
                                    Kantin
                                </Link>
                            </nav>
                        )}
                    </div>

                    <div className="hidden items-center gap-3 md:flex">
                        {user ? (
                            <div className="flex items-center gap-3">
                                <span className="text-sm font-medium text-[#475569]">
                                    {user.name}
                                </span>
                                <Link
                                    href={route('profile.edit')}
                                    className="rounded-lg px-3 py-1.5 text-sm font-medium text-[#475569] transition hover:bg-slate-100 hover:text-[#0F172A]"
                                >
                                    Profil
                                </Link>
                                <Link
                                    href={route('logout')}
                                    method="post"
                                    as="button"
                                    className="rounded-lg border border-[#E2E8F0] bg-white px-3 py-1.5 text-sm font-medium text-[#0F172A] transition hover:bg-slate-50"
                                >
                                    Keluar
                                </Link>
                            </div>
                        ) : (
                            <>
                                <Link
                                    href={route('login')}
                                    className="rounded-lg px-3 py-1.5 text-sm font-medium text-[#475569] transition hover:bg-slate-100 hover:text-[#0F172A]"
                                >
                                    Masuk
                                </Link>
                                <Link
                                    href={route('register')}
                                    className="rounded-lg bg-[#1D4ED8] px-3.5 py-1.5 text-sm font-medium text-white shadow-sm transition hover:bg-[#1E40AF]"
                                >
                                    Daftar
                                </Link>
                            </>
                        )}
                    </div>

                    <button
                        type="button"
                        onClick={() => setMobileMenuOpen((open) => !open)}
                        aria-expanded={mobileMenuOpen}
                        aria-controls="mobile-nav"
                        aria-label="Toggle navigasi"
                        className="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-[#E2E8F0] text-[#475569] hover:bg-slate-100 hover:text-[#0F172A] md:hidden"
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

                <MobileDrawer
                    open={mobileMenuOpen}
                    onClose={() => setMobileMenuOpen(false)}
                    user={user}
                    isAdmin={isAdmin}
                    canApprove={canApprove}
                    unreadNotificationsCount={unreadNotificationsCount}
                />
            </header>

            <div className="mx-auto flex w-full max-w-7xl flex-1">
                <DesktopSidebar
                    user={user}
                    isAdmin={isAdmin}
                    canApprove={canApprove}
                    unreadNotificationsCount={unreadNotificationsCount}
                />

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
                        {children}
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
                onOpenMenu={() => setMobileMenuOpen((open) => !open)}
            />
        </div>
    );
}
