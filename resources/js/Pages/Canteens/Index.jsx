import AppLayout from '@/Layouts/AppLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

export default function CanteenCatalog({ canteens }) {
    const [reloading, setReloading] = useState(false);

    const refresh = () => {
        setReloading(true);
        router.reload({ onFinish: () => setReloading(false) });
    };

    return (
        <AppLayout title="Katalog Kantin">
            <Head title="Katalog Kantin" />

            <section className="rounded-2xl bg-[#0F172A] px-5 py-8 text-white sm:px-8">
                <p className="text-xs font-semibold uppercase tracking-widest text-slate-400">
                    Kantin Kampus
                </p>
                <h1 className="mt-1 text-2xl font-bold sm:text-3xl">
                    Pesan meja kantin tanpa antre
                </h1>
                <p className="mt-2 max-w-2xl text-sm text-slate-300">
                    Pilih kantin, lihat jam operasional, kapasitas meja, dan
                    slot waktu yang tersedia.
                </p>
            </section>

            <div className="mt-5 flex items-center justify-between gap-3">
                <h2 className="text-lg font-bold text-[#0F172A]">
                    Kantin aktif
                </h2>
                <button
                    type="button"
                    onClick={refresh}
                    disabled={reloading}
                    className="rounded-lg border border-[#E2E8F0] bg-white px-3 py-1.5 text-sm font-medium text-[#475569] hover:bg-slate-50 disabled:opacity-60"
                >
                    {reloading ? 'Memuat…' : 'Segarkan'}
                </button>
            </div>

            {reloading ? (
                <ul className="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    {[0, 1, 2].map((item) => (
                        <li
                            key={item}
                            className="animate-pulse rounded-2xl border border-[#E2E8F0] bg-white p-4"
                        >
                            <div className="h-4 w-2/3 rounded bg-slate-200" />
                            <div className="mt-3 h-3 w-1/2 rounded bg-slate-200" />
                            <div className="mt-6 h-3 w-full rounded bg-slate-200" />
                            <div className="mt-2 h-3 w-4/5 rounded bg-slate-200" />
                        </li>
                    ))}
                </ul>
            ) : canteens === undefined ? (
                <div className="mt-4 rounded-2xl border border-red-200 bg-red-50 p-6 text-center">
                    <p className="text-base font-semibold text-[#B91C1C]">
                        Katalog kantin gagal dimuat
                    </p>
                    <p className="mt-1 text-sm text-[#475569]">
                        Periksa koneksi lalu coba lagi.
                    </p>
                    <button
                        type="button"
                        onClick={refresh}
                        className="mt-4 rounded-lg bg-[#B91C1C] px-4 py-2 text-sm font-medium text-white hover:bg-red-700"
                    >
                        Coba lagi
                    </button>
                </div>
            ) : canteens.length === 0 ? (
                <div className="mt-4 rounded-2xl border border-dashed border-[#E2E8F0] bg-white p-8 text-center">
                    <p className="text-base font-semibold text-[#0F172A]">
                        Belum ada kantin aktif
                    </p>
                    <p className="mt-1 text-sm text-[#475569]">
                        Katalog akan muncul setelah admin mengaktifkan kantin.
                    </p>
                    <Link
                        href={route('facilities.index')}
                        className="mt-4 inline-block rounded-lg bg-[#1D4ED8] px-4 py-2 text-sm font-medium text-white hover:bg-[#1E40AF]"
                    >
                        Lihat katalog fasilitas
                    </Link>
                </div>
            ) : (
                <ul className="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    {canteens.map((canteen) => (
                        <li
                            key={canteen.id}
                            className="flex flex-col rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm transition hover:shadow-md"
                        >
                            <p className="text-xs font-semibold uppercase tracking-wide text-[#0D9488]">
                                {canteen.code}
                            </p>
                            <h3 className="mt-1 text-lg font-bold text-[#0F172A]">
                                {canteen.name}
                            </h3>
                            <p className="mt-1 text-sm text-[#475569]">
                                {canteen.location ?? 'Lokasi belum diisi'}
                            </p>

                            <dl className="mt-4 grid grid-cols-2 gap-3 text-sm">
                                <div>
                                    <dt className="text-xs text-[#475569]">
                                        Jam buka
                                    </dt>
                                    <dd className="font-semibold text-[#0F172A]">
                                        {canteen.open_time}–
                                        {canteen.close_time}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs text-[#475569]">
                                        Meja aktif
                                    </dt>
                                    <dd className="font-semibold text-[#0F172A]">
                                        {canteen.tables_count}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs text-[#475569]">
                                        Kursi per meja
                                    </dt>
                                    <dd className="font-semibold text-[#0F172A]">
                                        {canteen.min_seats
                                            ? `${canteen.min_seats}–${canteen.max_seats}`
                                            : '—'}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs text-[#475569]">
                                        Slot waktu
                                    </dt>
                                    <dd className="font-semibold text-[#0F172A]">
                                        {canteen.slots_count}
                                    </dd>
                                </div>
                            </dl>

                            <div className="mt-4 flex gap-2">
                                <Link
                                    href={route('bookings.create', {
                                        resource_type: 'table_slot',
                                        canteen_id: canteen.id,
                                    })}
                                    className="flex-1 rounded-lg bg-[#0F766E] px-4 py-2 text-center text-sm font-semibold text-white transition hover:bg-teal-800"
                                >
                                    Booking Meja
                                </Link>
                                <Link
                                    href={route('canteens.show', canteen.id)}
                                    className="rounded-lg border border-[#E2E8F0] px-3 py-2 text-center text-sm font-medium text-[#0F172A] transition hover:bg-slate-50"
                                >
                                    Detail
                                </Link>
                            </div>
                        </li>
                    ))}
                </ul>
            )}
        </AppLayout>
    );
}
