import AppLayout from '@/Layouts/AppLayout';
import { Head, Link, usePage } from '@inertiajs/react';

export default function Dashboard() {
    const user = usePage().props.auth.user;
    const roles = user.roles ?? [];
    const isAdmin = roles.includes('Admin');
    const isManager = roles.includes('Manager');

    const cards = [
        {
            title: 'Booking Saya',
            description:
                'Pantau kuota mingguan, check-in jadwal terdekat, dan kelola riwayat reservasi Anda.',
            href: route('bookings.index'),
            cta: 'Buka Booking Saya →',
            tone: 'blue',
            icon: (
                <svg
                    aria-hidden="true"
                    className="h-5 w-5"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                >
                    <rect x="3" y="4" width="18" height="18" rx="2" />
                    <path d="M16 2v4M8 2v4M3 10h18" />
                    <path d="M9 16l2 2 4-4" />
                </svg>
            ),
        },
        {
            title: 'Katalog Ruangan',
            description:
                'Telusuri ruang kelas, ruang seminar, laboratorium, dan auditorium kampus.',
            href: route('facilities.index'),
            cta: 'Jelajahi Ruangan →',
            tone: 'indigo',
            icon: (
                <svg
                    aria-hidden="true"
                    className="h-5 w-5"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                >
                    <path d="M3 21h18" />
                    <path d="M5 21V7l8-4v18" />
                    <path d="M19 21V11l-6-4" />
                </svg>
            ),
        },
        {
            title: 'Kantin Kampus',
            description:
                'Pilih zona & denah meja kantin yang tersedia untuk makan atau diskusi santai.',
            href: route('canteens.index'),
            cta: 'Jelajahi Kantin →',
            tone: 'teal',
            icon: (
                <svg
                    aria-hidden="true"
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
            ),
        },
    ];

    const toneClasses = {
        blue: 'bg-blue-50 text-[#1D4ED8]',
        indigo: 'bg-indigo-50 text-indigo-700',
        teal: 'bg-emerald-50 text-[#0F766E]',
    };

    return (
        <AppLayout title="Dashboard">
            <Head title="Dashboard" />

            <section className="rounded-2xl border border-[#E2E8F0] bg-white p-6 shadow-sm">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p className="text-sm font-medium text-[#64748B]">
                            Selamat datang kembali,
                        </p>
                        <h1 className="mt-1 text-2xl font-bold tracking-tight text-[#0F172A]">
                            {user.name}
                        </h1>
                        <div className="mt-3 flex flex-wrap items-center gap-2">
                            {roles.map((role) => (
                                <span
                                    key={role}
                                    className="inline-flex items-center rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-[#1D4ED8]"
                                >
                                    {role}
                                </span>
                            ))}
                            <span className="text-xs text-[#64748B]">
                                {user.email}
                            </span>
                        </div>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Link
                            href={route('bookings.create', {
                                resource_type: 'interval',
                            })}
                            className="rounded-xl bg-[#1D4ED8] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E40AF]"
                        >
                            + Booking Ruangan
                        </Link>
                        <Link
                            href={route('bookings.create', {
                                resource_type: 'table_slot',
                            })}
                            className="rounded-xl bg-[#0F766E] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800"
                        >
                            + Booking Kantin
                        </Link>
                    </div>
                </div>
            </section>

            <section className="mt-6 grid gap-4 md:grid-cols-3">
                {cards.map((card) => (
                    <article
                        key={card.title}
                        className="flex flex-col justify-between rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm transition hover:border-slate-300"
                    >
                        <div>
                            <div
                                className={`inline-flex h-10 w-10 items-center justify-center rounded-xl ${toneClasses[card.tone]}`}
                            >
                                {card.icon}
                            </div>
                            <h2 className="mt-3 text-base font-bold text-[#0F172A]">
                                {card.title}
                            </h2>
                            <p className="mt-1.5 text-sm text-[#475569]">
                                {card.description}
                            </p>
                        </div>
                        <Link
                            href={card.href}
                            className="mt-4 inline-flex items-center text-sm font-semibold text-[#1D4ED8] hover:text-[#1E40AF]"
                        >
                            {card.cta}
                        </Link>
                    </article>
                ))}
            </section>

            <section className="mt-6 rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                <h2 className="text-base font-bold text-[#0F172A]">
                    Akses cepat
                </h2>
                <div className="mt-3 flex flex-wrap gap-2.5 text-sm">
                    {isAdmin && (
                        <Link
                            href={route('admin.index')}
                            className="rounded-xl bg-[#1D4ED8] px-4 py-2 font-semibold text-white shadow-sm transition hover:bg-[#1E40AF]"
                        >
                            Panel Admin
                        </Link>
                    )}
                    {(isManager || isAdmin) && (
                        <Link
                            href={route('manager.index')}
                            className="rounded-xl bg-[#0F766E] px-4 py-2 font-semibold text-white shadow-sm transition hover:bg-teal-800"
                        >
                            Panel Manager
                        </Link>
                    )}
                    <Link
                        href={route('profile.edit')}
                        className="rounded-xl border border-[#E2E8F0] bg-white px-4 py-2 font-semibold text-[#0F172A] transition hover:bg-slate-50"
                    >
                        Pengaturan Profil
                    </Link>
                </div>
            </section>
        </AppLayout>
    );
}
