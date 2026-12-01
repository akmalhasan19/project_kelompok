import { Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';

export default function AppLayout({ title, children }) {
    const { auth, flash } = usePage().props;
    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);

    const user = auth?.user ?? null;
    const roles = user?.roles ?? [];
    const isAdmin = roles.includes('Admin');
    const canApprove = isAdmin || roles.includes('Manager');

    return (
        <div className="min-h-screen flex flex-col bg-[#F8FAFC] text-[#0F172A]">
            {title && <Head title={title} />}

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
                            className="hidden items-center gap-4 text-sm font-medium text-[#475569] md:flex"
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
                                    Reservasi Saya
                                </Link>
                            )}
                            {user && (
                                <Link
                                    href={route('dashboard')}
                                    className="rounded-md px-2.5 py-1.5 transition hover:bg-slate-100 hover:text-[#0F172A]"
                                >
                                    Dashboard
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
                            {isAdmin && (
                                <Link
                                    href={route('admin.facilities.index')}
                                    className="rounded-md px-2.5 py-1.5 transition hover:bg-slate-100 hover:text-[#0F172A]"
                                >
                                    Master Fasilitas
                                </Link>
                            )}
                            {isAdmin && (
                                <Link
                                    href={route('admin.canteens.index')}
                                    className="rounded-md px-2.5 py-1.5 transition hover:bg-slate-100 hover:text-[#0F172A]"
                                >
                                    Master Kantin
                                </Link>
                            )}
                        </nav>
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
                        className="inline-flex items-center justify-center rounded-lg border border-[#E2E8F0] p-2 text-[#475569] hover:bg-slate-100 hover:text-[#0F172A] md:hidden"
                    >
                        <svg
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

                {mobileMenuOpen && (
                    <div
                        id="mobile-nav"
                        className="border-t border-[#E2E8F0] bg-white px-4 py-3 md:hidden"
                    >
                        <div className="flex flex-col gap-2 text-sm font-medium">
                            <Link
                                href="/"
                                onClick={() => setMobileMenuOpen(false)}
                                className="rounded-md px-3 py-2 text-[#0F172A] hover:bg-slate-100"
                            >
                                Beranda
                            </Link>
                            <Link
                                href={route('facilities.index')}
                                onClick={() => setMobileMenuOpen(false)}
                                className="rounded-md px-3 py-2 text-[#0F172A] hover:bg-slate-100"
                            >
                                Katalog Fasilitas
                            </Link>
                            <Link
                                href={route('canteens.index')}
                                onClick={() => setMobileMenuOpen(false)}
                                className="rounded-md px-3 py-2 text-[#0F172A] hover:bg-slate-100"
                            >
                                Katalog Kantin
                            </Link>
                            {user ? (
                                <>
                                    <Link
                                        href={route('bookings.index')}
                                        onClick={() => setMobileMenuOpen(false)}
                                        className="rounded-md px-3 py-2 text-[#0F172A] hover:bg-slate-100"
                                    >
                                        Reservasi Saya
                                    </Link>
                                    <Link
                                        href={route('dashboard')}
                                        onClick={() => setMobileMenuOpen(false)}
                                        className="rounded-md px-3 py-2 text-[#0F172A] hover:bg-slate-100"
                                    >
                                        Dashboard
                                    </Link>
                                    <Link
                                        href={route('profile.edit')}
                                        onClick={() => setMobileMenuOpen(false)}
                                        className="rounded-md px-3 py-2 text-[#0F172A] hover:bg-slate-100"
                                    >
                                        Profil
                                    </Link>
                                    {canApprove && (
                                        <Link
                                            href={route('manager.index')}
                                            onClick={() =>
                                                setMobileMenuOpen(false)
                                            }
                                            className="rounded-md px-3 py-2 text-[#0F172A] hover:bg-slate-100"
                                        >
                                            Panel Manager
                                        </Link>
                                    )}
                                    {isAdmin && (
                                        <>
                                            <Link
                                                href={route('admin.index')}
                                                onClick={() =>
                                                    setMobileMenuOpen(false)
                                                }
                                                className="rounded-md px-3 py-2 text-[#0F172A] hover:bg-slate-100"
                                            >
                                                Panel Admin
                                            </Link>
                                            <Link
                                                href={route(
                                                    'admin.facilities.index',
                                                )}
                                                onClick={() =>
                                                    setMobileMenuOpen(false)
                                                }
                                                className="rounded-md px-3 py-2 text-[#0F172A] hover:bg-slate-100"
                                            >
                                                Master Fasilitas
                                            </Link>
                                            <Link
                                                href={route(
                                                    'admin.canteens.index',
                                                )}
                                                onClick={() =>
                                                    setMobileMenuOpen(false)
                                                }
                                                className="rounded-md px-3 py-2 text-[#0F172A] hover:bg-slate-100"
                                            >
                                                Master Kantin
                                            </Link>
                                        </>
                                    )}
                                    <Link
                                        href={route('logout')}
                                        method="post"
                                        as="button"
                                        className="rounded-md px-3 py-2 text-left text-[#B91C1C] hover:bg-red-50"
                                    >
                                        Keluar ({user.name})
                                    </Link>
                                </>
                            ) : (
                                <>
                                    <Link
                                        href={route('login')}
                                        onClick={() => setMobileMenuOpen(false)}
                                        className="rounded-md px-3 py-2 text-[#0F172A] hover:bg-slate-100"
                                    >
                                        Masuk
                                    </Link>
                                    <Link
                                        href={route('register')}
                                        onClick={() => setMobileMenuOpen(false)}
                                        className="rounded-md bg-[#1D4ED8] px-3 py-2 text-center text-white hover:bg-[#1E40AF]"
                                    >
                                        Daftar
                                    </Link>
                                </>
                            )}
                        </div>
                    </div>
                )}
            </header>

            {(flash?.success || flash?.error || flash?.warning) && (
                <div className="mx-auto w-full max-w-7xl px-4 pt-4 sm:px-6 lg:px-8">
                    {flash?.success && (
                        <div
                            role="status"
                            className="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-[#15803D]"
                        >
                            {flash.success}
                        </div>
                    )}
                    {flash?.warning && (
                        <div
                            role="status"
                            className="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-[#B45309]"
                        >
                            {flash.warning}
                        </div>
                    )}
                    {flash?.error && (
                        <div
                            role="alert"
                            className="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-[#B91C1C]"
                        >
                            {flash.error}
                        </div>
                    )}
                </div>
            )}

            <main className="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8">
                {children}
            </main>

            <footer className="border-t border-[#E2E8F0] bg-white">
                <div className="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 px-4 py-4 text-xs text-[#475569] sm:flex-row sm:px-6 lg:px-8">
                    <p>&copy; {new Date().getFullYear()} CampusSpace — Sistem Reservasi Ruangan &amp; Kantin Kampus</p>
                    <p>Zona waktu: Asia/Jakarta (WIB)</p>
                </div>
            </footer>
        </div>
    );
}
