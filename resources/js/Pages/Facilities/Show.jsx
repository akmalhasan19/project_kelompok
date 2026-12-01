import AppLayout from '@/Layouts/AppLayout';
import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';

function formatMinutes(minutes) {
    const value = Number(minutes) || 0;

    if (value >= 60) {
        const hours = Math.floor(value / 60);
        const rest = value % 60;

        return rest === 0 ? `${hours} jam` : `${hours} jam ${rest} menit`;
    }

    return `${value} menit`;
}

export default function FacilityShow({ facility }) {
    const coverIndex = facility.images.findIndex((image) => image.is_cover);
    const [activeImage, setActiveImage] = useState(
        coverIndex >= 0 ? coverIndex : 0,
    );
    const cover = facility.images[activeImage] ?? null;
    const rules = facility.rules ?? {};

    return (
        <AppLayout title={facility.name}>
            <Head title={facility.name} />

            <nav className="mb-3 text-sm">
                <Link
                    href={route('facilities.index')}
                    className="font-medium text-[#1D4ED8] hover:text-[#1E40AF]"
                >
                    ← Katalog fasilitas
                </Link>
            </nav>

            <div className="grid gap-6 lg:grid-cols-[1.4fr_1fr]">
                <section className="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-sm">
                    {cover ? (
                        <img
                            src={cover.url}
                            alt={cover.alt_text ?? facility.name}
                            className="h-60 w-full object-cover sm:h-80"
                        />
                    ) : (
                        <div className="flex h-60 w-full items-center justify-center bg-gradient-to-br from-[#1D4ED8] to-[#0EA5E9] text-2xl font-bold text-white sm:h-80">
                            {facility.code}
                        </div>
                    )}

                    {facility.images.length > 1 && (
                        <div className="flex gap-2 overflow-x-auto p-3">
                            {facility.images.map((image, index) => (
                                <button
                                    key={image.id}
                                    type="button"
                                    onClick={() => setActiveImage(index)}
                                    aria-label={`Lihat gambar ${index + 1}`}
                                    className={`h-16 w-24 shrink-0 overflow-hidden rounded-lg border-2 ${
                                        activeImage === index
                                            ? 'border-[#1D4ED8]'
                                            : 'border-transparent'
                                    }`}
                                >
                                    <img
                                        src={image.url}
                                        alt={image.alt_text}
                                        className="h-full w-full object-cover"
                                    />
                                </button>
                            ))}
                        </div>
                    )}

                    <div className="p-5">
                        <p className="text-xs font-semibold uppercase tracking-wide text-[#1D4ED8]">
                            {facility.type?.name ?? 'Fasilitas'} ·{' '}
                            {facility.code}
                        </p>
                        <h1 className="mt-1 text-2xl font-bold text-[#0F172A]">
                            {facility.name}
                        </h1>
                        <p className="mt-1 text-sm text-[#475569]">
                            {facility.building?.name}
                            {facility.building?.address
                                ? ` — ${facility.building.address}`
                                : ''}
                        </p>

                        {facility.description && (
                            <p className="mt-4 text-sm leading-relaxed text-[#475569]">
                                {facility.description}
                            </p>
                        )}

                        <div className="mt-4 flex flex-wrap gap-2 text-xs font-semibold">
                            <span className="rounded-full bg-slate-100 px-3 py-1 text-[#475569]">
                                Kapasitas {facility.capacity} orang
                            </span>
                            <span className="rounded-full bg-slate-100 px-3 py-1 text-[#475569]">
                                {rules.requires_approval
                                    ? 'Perlu persetujuan manager'
                                    : 'Langsung disetujui'}
                            </span>
                            <span className="rounded-full bg-slate-100 px-3 py-1 text-[#475569]">
                                Zona waktu {facility.timezone ?? 'Asia/Jakarta'}
                            </span>
                        </div>

                        <div className="mt-5 flex flex-wrap gap-3">
                            <Link
                                href={route('bookings.create', {
                                    resource_type: 'interval',
                                    facility_id: facility.id,
                                })}
                                className="inline-flex items-center justify-center rounded-lg bg-[#1D4ED8] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E40AF]"
                            >
                                Booking Ruangan Ini
                            </Link>
                        </div>
                    </div>
                </section>

                <div className="space-y-6">
                    <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                        <h2 className="text-base font-bold text-[#0F172A]">
                            Jam operasional
                        </h2>
                        <table className="mt-3 w-full text-sm">
                            <tbody className="divide-y divide-[#E2E8F0]">
                                {facility.hours.map((hour) => (
                                    <tr key={hour.day_of_week}>
                                        <th
                                            scope="row"
                                            className="py-2 text-left font-medium text-[#0F172A]"
                                        >
                                            {hour.day_label}
                                        </th>
                                        <td className="py-2 text-right text-[#475569]">
                                            {hour.is_closed
                                                ? 'Tutup'
                                                : `${hour.opens_at}–${hour.closes_at}${
                                                      hour.is_overnight
                                                          ? ' (overnight)'
                                                          : ''
                                                  }`}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </section>

                    <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                        <h2 className="text-base font-bold text-[#0F172A]">
                            Aturan booking
                        </h2>
                        <dl className="mt-3 grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <dt className="text-xs text-[#475569]">
                                    Buffer
                                </dt>
                                <dd className="font-semibold text-[#0F172A]">
                                    {formatMinutes(rules.buffer_minutes)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-[#475569]">
                                    Notice minimum
                                </dt>
                                <dd className="font-semibold text-[#0F172A]">
                                    {rules.min_notice_hours} jam
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-[#475569]">
                                    Durasi
                                </dt>
                                <dd className="font-semibold text-[#0F172A]">
                                    {formatMinutes(rules.min_duration_minutes)}{' '}
                                    –{' '}
                                    {formatMinutes(rules.max_duration_minutes)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-[#475569]">
                                    Maksimal maju
                                </dt>
                                <dd className="font-semibold text-[#0F172A]">
                                    {rules.max_advance_days} hari
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-[#475569]">
                                    Kuota mingguan
                                </dt>
                                <dd className="font-semibold text-[#0F172A]">
                                    {rules.weekly_quota} reservasi
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-[#475569]">
                                    Persetujuan
                                </dt>
                                <dd className="font-semibold text-[#0F172A]">
                                    {rules.requires_approval
                                        ? 'Manager'
                                        : 'Otomatis'}
                                </dd>
                            </div>
                        </dl>
                    </section>
                </div>
            </div>
        </AppLayout>
    );
}
