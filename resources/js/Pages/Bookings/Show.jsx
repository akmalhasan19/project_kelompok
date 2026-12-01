import BadgeStatus from '@/Components/BadgeStatus';
import CancelReservationModal from '@/Components/Booking/CancelReservationModal';
import AppLayout from '@/Layouts/AppLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

export default function BookingShow({
    reservation,
    histories = [],
    permissions = {},
}) {
    const [showCancelModal, setShowCancelModal] = useState(false);
    const [checkingIn, setCheckingIn] = useState(false);
    const isRoom = reservation.resource_type === 'interval';

    const handleCheckIn = () => {
        if (checkingIn) {
            return;
        }

        setCheckingIn(true);
        router.post(
            route('bookings.check-in', reservation.id),
            {},
            {
                preserveScroll: true,
                onFinish: () => setCheckingIn(false),
            },
        );
    };

    return (
        <AppLayout title={`Reservasi ${reservation.code}`}>
            <Head title={`Reservasi ${reservation.code}`} />

            <nav className="mb-4 text-sm">
                <Link
                    href={route('bookings.index')}
                    className="font-medium text-[#1D4ED8] hover:text-[#1E40AF]"
                >
                    ← Kembali ke Reservasi Saya
                </Link>
            </nav>

            <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p className="font-mono text-xs font-semibold uppercase tracking-wide text-[#475569]">
                            {reservation.code}
                        </p>
                        <h1 className="mt-1 text-2xl font-bold text-[#0F172A]">
                            {reservation.resource_name}
                        </h1>
                        {reservation.location && (
                            <p className="mt-1 text-sm text-[#475569]">
                                {reservation.location}
                            </p>
                        )}
                    </div>

                    <div className="flex flex-col items-start gap-2 sm:items-end">
                        <BadgeStatus
                            status={reservation.status}
                            label={reservation.status_label}
                            className="text-sm"
                        />
                        {reservation.status === 'pending' &&
                            reservation.expires_at_local && (
                                <p className="text-xs text-[#B45309]">
                                    Batas approval:{' '}
                                    {reservation.expires_at_local}
                                </p>
                            )}
                    </div>
                </div>
            </section>

            <div className="mt-6 grid gap-6 lg:grid-cols-[1.4fr_1fr]">
                <div className="space-y-6">
                    <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                        <h2 className="text-base font-bold text-[#0F172A]">
                            Detail jadwal &amp; peserta
                        </h2>

                        <dl className="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                            <div>
                                <dt className="text-xs text-[#475569]">
                                    Tanggal layanan
                                </dt>
                                <dd className="mt-0.5 font-semibold text-[#0F172A]">
                                    {reservation.service_date_label}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-[#475569]">
                                    Waktu (Asia/Jakarta)
                                </dt>
                                <dd className="mt-0.5 font-semibold text-[#0F172A]">
                                    {reservation.time_range_label}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-[#475569]">
                                    Jumlah peserta
                                </dt>
                                <dd className="mt-0.5 font-semibold text-[#0F172A]">
                                    {reservation.participant_count} orang
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-[#475569]">
                                    Penanggung jawab
                                </dt>
                                <dd className="mt-0.5 font-semibold text-[#0F172A]">
                                    {reservation.contact_name ?? '—'}
                                    {reservation.contact_phone
                                        ? ` (${reservation.contact_phone})`
                                        : ''}
                                </dd>
                            </div>
                            {isRoom && reservation.facility && (
                                <>
                                    <div>
                                        <dt className="text-xs text-[#475569]">
                                            Kode &amp; tipe fasilitas
                                        </dt>
                                        <dd className="mt-0.5 font-semibold text-[#0F172A]">
                                            {reservation.facility.code}
                                            {reservation.facility.type
                                                ? ` · ${reservation.facility.type}`
                                                : ''}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-xs text-[#475569]">
                                            Kapasitas ruangan
                                        </dt>
                                        <dd className="mt-0.5 font-semibold text-[#0F172A]">
                                            Maks {reservation.facility.capacity}{' '}
                                            orang
                                        </dd>
                                    </div>
                                </>
                            )}
                            {!isRoom && reservation.canteen && (
                                <>
                                    <div>
                                        <dt className="text-xs text-[#475569]">
                                            Meja &amp; zona
                                        </dt>
                                        <dd className="mt-0.5 font-semibold text-[#0F172A]">
                                            Meja{' '}
                                            {reservation.canteen.table_code} (
                                            {reservation.canteen.seat_count}{' '}
                                            kursi)
                                            {reservation.canteen.zone
                                                ? ` · ${reservation.canteen.zone}`
                                                : ''}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-xs text-[#475569]">
                                            Grace no-show
                                        </dt>
                                        <dd className="mt-0.5 font-semibold text-[#0F172A]">
                                            {
                                                reservation.canteen
                                                    .no_show_grace_minutes
                                            }{' '}
                                            menit setelah mulai
                                        </dd>
                                    </div>
                                </>
                            )}
                        </dl>

                        {reservation.purpose && (
                            <div className="mt-4 border-t border-[#E2E8F0] pt-4">
                                <p className="text-xs text-[#475569]">
                                    Tujuan / Catatan
                                </p>
                                <p className="mt-1 text-sm text-[#0F172A]">
                                    {reservation.purpose}
                                </p>
                            </div>
                        )}

                        {reservation.cancellation_reason && (
                            <div className="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm">
                                <p className="text-xs font-semibold text-[#475569]">
                                    Alasan pembatalan
                                    {reservation.cancelled_at_local
                                        ? ` (${reservation.cancelled_at_local})`
                                        : ''}
                                </p>
                                <p className="mt-1 text-[#0F172A]">
                                    {reservation.cancellation_reason}
                                </p>
                            </div>
                        )}

                        {reservation.rejection_reason && (
                            <div className="mt-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm">
                                <p className="text-xs font-semibold text-[#B91C1C]">
                                    Alasan penolakan
                                </p>
                                <p className="mt-1 text-[#0F172A]">
                                    {reservation.rejection_reason}
                                </p>
                            </div>
                        )}
                    </section>

                    <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                        <h2 className="text-base font-bold text-[#0F172A]">
                            Riwayat status
                        </h2>

                        {histories.length === 0 ? (
                            <p className="mt-3 text-sm text-[#475569]">
                                Belum ada catatan riwayat status.
                            </p>
                        ) : (
                            <ol className="mt-4 space-y-4 border-l-2 border-[#E2E8F0] pl-4">
                                {histories.map((entry) => (
                                    <li key={entry.id} className="relative">
                                        <span
                                            aria-hidden="true"
                                            className="absolute -left-[21px] top-1.5 h-2.5 w-2.5 rounded-full bg-[#1D4ED8]"
                                        />
                                        <div className="flex flex-wrap items-center gap-2">
                                            <BadgeStatus
                                                status={entry.to_status}
                                                label={entry.to_label}
                                            />
                                            <span className="text-xs text-[#475569]">
                                                {entry.created_at_local}
                                            </span>
                                        </div>
                                        <p className="mt-1 text-xs text-[#475569]">
                                            Oleh:{' '}
                                            <strong className="text-[#0F172A]">
                                                {entry.actor_name}
                                            </strong>
                                        </p>
                                        {entry.reason && (
                                            <p className="mt-1 text-sm text-[#0F172A]">
                                                {entry.reason}
                                            </p>
                                        )}
                                    </li>
                                ))}
                            </ol>
                        )}
                    </section>
                </div>

                <aside className="space-y-5">
                    <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                        <h2 className="text-base font-bold text-[#0F172A]">
                            Tindakan reservasi
                        </h2>

                        <div className="mt-4 space-y-3">
                            {permissions.can_check_in && (
                                <button
                                    type="button"
                                    disabled={checkingIn}
                                    onClick={handleCheckIn}
                                    className="w-full rounded-lg bg-[#15803D] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-green-800 disabled:opacity-60"
                                >
                                    {checkingIn
                                        ? 'Memproses check-in…'
                                        : 'Check-in Sekarang'}
                                </button>
                            )}

                            {!permissions.can_check_in &&
                                permissions.check_in_blocked_reason && (
                                    <div className="rounded-xl border border-blue-200 bg-blue-50/60 p-3 text-xs text-[#1D4ED8]">
                                        <p className="font-semibold">
                                            Status Check-in
                                        </p>
                                        <p className="mt-1 text-[#475569]">
                                            {
                                                permissions.check_in_blocked_reason
                                            }
                                        </p>
                                    </div>
                                )}

                            {reservation.checked_in_at_local && (
                                <div className="rounded-xl border border-indigo-200 bg-indigo-50 p-3 text-xs text-indigo-800">
                                    <p className="font-semibold">
                                        Sudah Check-in
                                    </p>
                                    <p className="mt-0.5">
                                        Dicatat pada{' '}
                                        {reservation.checked_in_at_local}
                                    </p>
                                </div>
                            )}

                            {permissions.can_cancel ? (
                                <button
                                    type="button"
                                    onClick={() => setShowCancelModal(true)}
                                    className="w-full rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-sm font-semibold text-[#B91C1C] transition hover:bg-red-100"
                                >
                                    {permissions.is_force_cancel
                                        ? 'Force-Cancel Reservasi (Admin)'
                                        : 'Batalkan Reservasi'}
                                </button>
                            ) : (
                                permissions.cancel_blocked_reason && (
                                    <div className="rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs text-[#475569]">
                                        <p className="font-semibold text-[#0F172A]">
                                            Pembatalan tidak tersedia
                                        </p>
                                        <p className="mt-1">
                                            {permissions.cancel_blocked_reason}
                                        </p>
                                    </div>
                                )
                            )}

                            <Link
                                href={route('bookings.create', {
                                    resource_type: isRoom
                                        ? 'interval'
                                        : 'table_slot',
                                })}
                                className="block w-full rounded-lg border border-[#E2E8F0] bg-white px-4 py-2.5 text-center text-sm font-semibold text-[#0F172A] transition hover:bg-slate-50"
                            >
                                Buat Reservasi Baru
                            </Link>
                        </div>
                    </section>

                    <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 text-xs text-[#475569] shadow-sm">
                        <h3 className="text-sm font-bold text-[#0F172A]">
                            Informasi penting
                        </h3>
                        <ul className="mt-2.5 space-y-2">
                            <li>
                                • Simpan kode{' '}
                                <strong className="font-mono text-[#0F172A]">
                                    {reservation.code}
                                </strong>{' '}
                                sebagai bukti reservasi saat datang ke lokasi.
                            </li>
                            <li>
                                • Pembatalan oleh pengguna hanya diperbolehkan
                                sebelum check-in dan minimal{' '}
                                {permissions.cutoff_hours ?? 2} jam sebelum
                                waktu mulai.
                            </li>
                        </ul>
                    </section>
                </aside>
            </div>

            <CancelReservationModal
                reservation={reservation}
                show={showCancelModal}
                isForceCancel={Boolean(permissions.is_force_cancel)}
                onClose={() => setShowCancelModal(false)}
            />
        </AppLayout>
    );
}
