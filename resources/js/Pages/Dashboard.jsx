import AppLayout from '@/Layouts/AppLayout';
import { Head, Link, usePage } from '@inertiajs/react';

export default function Dashboard() {
    const user = usePage().props.auth.user;
    const roles = user.roles ?? [];
    const isAdmin = roles.includes('Admin');
    const isManager = roles.includes('Manager');

    const cards = [
        {
            title: 'Reservasi Saya',
            description:
                'Riwayat dan status reservasi ruangan serta meja kantin Anda.',
            href: route('bookings.index'),
            cta: 'Lihat riwayat →',
        },
        {
            title: 'Katalog Fasilitas',
            description:
                'Telusuri ruangan kelas, laboratorium, aula, dan kantin kampus.',
            href: route('facilities.index'),
            cta: 'Jelajahi fasilitas →',
        },
    ];

    return (
        <AppLayout title="Dashboard">
            <Head title="Dashboard" />

            <section className="rounded-2xl border border-[#E2E8F0] bg-white p-6 shadow-sm">
                <p className="text-sm font-medium text-[#475569]">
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
                    <span className="text-xs text-[#475569]">{user.email}</span>
                </div>
            </section>

            <section className="mt-6 grid gap-4 sm:grid-cols-2">
                {cards.map((card) => (
                    <article
                        key={card.title}
                        className="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm"
                    >
                        <h2 className="text-base font-semibold text-[#0F172A]">
                            {card.title}
                        </h2>
                        <p className="mt-2 text-sm text-[#475569]">
                            {card.description}
                        </p>
                        <Link
                            href={card.href}
                            className="mt-3 inline-block text-sm font-semibold text-[#1D4ED8] hover:text-[#1E40AF]"
                        >
                            {card.cta}
                        </Link>
                    </article>
                ))}
            </section>

            <section className="mt-6 rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                <h2 className="text-base font-semibold text-[#0F172A]">
                    Akses cepat
                </h2>
                <div className="mt-3 flex flex-wrap gap-2 text-sm">
                    {isAdmin && (
                        <Link
                            href={route('admin.index')}
                            className="rounded-lg bg-[#1D4ED8] px-4 py-2 font-medium text-white transition hover:bg-[#1E40AF]"
                        >
                            Panel Admin
                        </Link>
                    )}
                    {(isManager || isAdmin) && (
                        <Link
                            href={route('manager.index')}
                            className="rounded-lg bg-[#0F766E] px-4 py-2 font-medium text-white transition hover:bg-teal-800"
                        >
                            Panel Manager
                        </Link>
                    )}
                    <Link
                        href={route('profile.edit')}
                        className="rounded-lg border border-[#E2E8F0] bg-white px-4 py-2 font-medium text-[#0F172A] transition hover:bg-slate-50"
                    >
                        Pengaturan Profil
                    </Link>
                </div>
            </section>
        </AppLayout>
    );
}
