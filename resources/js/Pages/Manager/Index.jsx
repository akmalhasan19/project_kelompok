import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head, Link } from '@inertiajs/react';

export default function ManagerIndex() {
    return (
        <>
            <Head title="Panel Manager" />

            <section className="rounded-2xl border border-[#E2E8F0] bg-white p-6 shadow-sm">
                <h1 className="text-xl font-bold text-[#0F172A]">
                    Panel Manager
                </h1>
                <p className="mt-2 text-sm text-[#475569]">
                    Area pengelolaan reservasi fasilitas yang Anda kelola akan
                    tersedia pada fase berikutnya. Halaman ini menandai area
                    yang hanya boleh diakses Manager dan Admin.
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

ManagerIndex.layout = renderAppLayout;
