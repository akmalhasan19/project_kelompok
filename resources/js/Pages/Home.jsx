import AppLayout from '@/Layouts/AppLayout';
import { Link } from '@inertiajs/react';

export default function Home({ canLogin, canRegister }) {
    return (
        <AppLayout title="Beranda">
            <section className="rounded-2xl border border-[#E2E8F0] bg-white p-6 shadow-sm sm:p-10">
                <div className="max-w-3xl space-y-4">
                    <span className="inline-flex items-center rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-[#1D4ED8]">
                        Sistem Reservasi Kampus
                    </span>
                    <h1 className="text-2xl font-bold tracking-tight text-[#0F172A] sm:text-4xl">
                        CampusSpace — Reservasi Ruangan &amp; Meja Kantin Kampus
                    </h1>
                    <p className="text-sm leading-6 text-[#475569] sm:text-base">
                        Pesan ruangan kelas, laboratorium, aula, dan meja kantin
                        secara transparan tanpa bentrok jadwal. Dilengkapi
                        pengecekan ketersediaan otomatis, persetujuan pengelola,
                        serta notifikasi real-time.
                    </p>

                    <div className="flex flex-wrap items-center gap-3 pt-2">
                        {canLogin && (
                            <Link
                                href={route('login')}
                                className="inline-flex items-center justify-center rounded-lg bg-[#1D4ED8] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E40AF]"
                            >
                                Masuk ke CampusSpace
                            </Link>
                        )}
                        {canRegister && (
                            <Link
                                href={route('register')}
                                className="inline-flex items-center justify-center rounded-lg border border-[#E2E8F0] bg-white px-5 py-2.5 text-sm font-semibold text-[#0F172A] transition hover:bg-slate-50"
                            >
                                Buat Akun Baru
                            </Link>
                        )}
                    </div>
                </div>
            </section>

            <section className="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <article className="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                    <h2 className="text-base font-semibold text-[#0F172A]">
                        Reservasi Ruangan
                    </h2>
                    <p className="mt-2 text-sm text-[#475569]">
                        Booking berbasis interval waktu dengan buffer otomatis,
                        validasi jam operasional, dan alur persetujuan pengelola
                        fasilitas.
                    </p>
                </article>

                <article className="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                    <h2 className="text-base font-semibold text-[#0F172A]">
                        Reservasi Kantin
                    </h2>
                    <p className="mt-2 text-sm text-[#475569]">
                        Pilih meja sesuai kapasitas kursi pada slot waktu tetap
                        dengan persetujuan otomatis dan batas check-in yang
                        jelas.
                    </p>
                </article>

                <article className="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:col-span-2 lg:col-span-1">
                    <h2 className="text-base font-semibold text-[#0F172A]">
                        Bebas Bentrok &amp; Terlacak
                    </h2>
                    <p className="mt-2 text-sm text-[#475569]">
                        Dilindungi transaksi database, riwayat perubahan status,
                        dan log audit untuk setiap reservasi yang dibuat.
                    </p>
                </article>
            </section>
        </AppLayout>
    );
}
