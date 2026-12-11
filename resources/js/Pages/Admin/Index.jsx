import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head, Link } from '@inertiajs/react';

export default function AdminIndex() {
    return (
        <>
            <Head title="Panel Admin" />

            <section className="rounded-2xl border border-[#E2E8F0] bg-white p-6 shadow-sm">
                <h1 className="text-xl font-bold text-[#0F172A]">Panel Admin</h1>
                <p className="mt-2 text-sm text-[#475569]">
                    Area pengelolaan master fasilitas, kantin, pengguna, dan
                    audit akan tersedia pada fase berikutnya. Halaman ini
                    menandai area yang hanya boleh diakses Admin.
                </p>
                <div className="mt-4">
                    <Link
                        href={route('dashboard')}
                        className="rounded-lg border border-[#E2E8F0] bg-white px-4 py-2 text-sm font-medium text-[#0F172A] transition hover:bg-slate-50"
                    >
                        Kembali ke Dashboard
                    </Link>
                </div>
            </section>
        </>
    );
}

AdminIndex.layout = renderAppLayout;
