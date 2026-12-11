import BadgeStatus from '@/Components/BadgeStatus';
import Modal from '@/Components/Modal';
import { Link, router } from '@inertiajs/react';
import { useState } from 'react';

/**
 * Panel ringkas reservasi aktif yang beririsan dengan sebuah blackout.
 *
 * Menampilkan daftar terdampak dan menyediakan aksi Tolak/Batalkan lewat modal
 * konfirmasi berisi alasan. Hanya dirender bila ada reservasi terdampak.
 */
export default function AffectedReservationsPanel({
    blackout,
    affectedReservations = [],
    resolveRouteBuilder,
}) {
    const [target, setTarget] = useState(null);
    const [reason, setReason] = useState('');
    const [processing, setProcessing] = useState(false);

    if (affectedReservations.length === 0) {
        return null;
    }

    const openConfirm = (reservation) => {
        setTarget(reservation);
        setReason(`Terdampak jadwal blackout: ${blackout.title}`);
    };

    const closeConfirm = () => {
        if (processing) {
            return;
        }

        setTarget(null);
        setReason('');
    };

    const submit = (event) => {
        event.preventDefault();

        if (!target) {
            return;
        }

        router.post(
            resolveRouteBuilder(blackout.id, target.id),
            { reason },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onSuccess: () => {
                    setTarget(null);
                    setReason('');
                },
            },
        );
    };

    return (
        <div className="mt-2 rounded-xl border border-amber-300 bg-amber-50 p-3">
            <div className="flex flex-wrap items-center gap-2">
                <span className="inline-flex items-center rounded-full border border-amber-400 bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-[#92400E]">
                    {affectedReservations.length} reservasi terdampak
                </span>
                <span className="text-xs text-[#92400E]">
                    Tinjau dan tindak lanjuti reservasi yang beririsan dengan
                    blackout ini.
                </span>
            </div>

            <ul className="mt-2 space-y-2">
                {affectedReservations.map((reservation) => (
                    <li
                        key={reservation.id}
                        className="flex flex-wrap items-start justify-between gap-2 rounded-lg border border-amber-200 bg-white px-3 py-2"
                    >
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-2">
                                <Link
                                    href={route('bookings.show', reservation.id)}
                                    className="text-xs font-semibold text-[#0F766E] hover:text-teal-900"
                                >
                                    {reservation.code}
                                </Link>
                                <BadgeStatus
                                    status={reservation.status}
                                    label={reservation.status_label}
                                />
                            </div>
                            <p className="mt-0.5 text-xs font-medium text-[#0F172A]">
                                {reservation.user_name}
                            </p>
                            <p className="text-xs text-[#475569]">
                                {reservation.time_range_label}
                            </p>
                            {reservation.status === 'checked_in' && (
                                <p className="mt-1 text-xs text-[#92400E]">
                                    Sedang berlangsung — gunakan Selesai
                                    Sekarang atau force-cancel Admin.{' '}
                                    <Link
                                        href={route(
                                            'bookings.show',
                                            reservation.id,
                                        )}
                                        className="font-semibold text-[#0F766E] hover:text-teal-900"
                                    >
                                        Lihat detail booking
                                    </Link>
                                </p>
                            )}
                        </div>

                        {reservation.can_resolve &&
                            reservation.resolve_action_label && (
                                <button
                                    type="button"
                                    onClick={() => openConfirm(reservation)}
                                    className="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-[#B91C1C] hover:bg-red-50"
                                >
                                    {reservation.resolve_action_label}
                                </button>
                            )}
                    </li>
                ))}
            </ul>

            <Modal
                show={target !== null}
                maxWidth="md"
                onClose={closeConfirm}
                closeable={!processing}
            >
                <form onSubmit={submit} className="p-5">
                    <h3 className="text-base font-bold text-[#0F172A]">
                        {target?.resolve_action_label === 'Tolak'
                            ? 'Tolak reservasi terdampak?'
                            : 'Batalkan reservasi terdampak?'}
                    </h3>
                    <p className="mt-1 text-sm text-[#475569]">
                        Reservasi {target?.code} milik {target?.user_name} akan{' '}
                        {target?.resolve_action_label === 'Tolak'
                            ? 'ditolak'
                            : 'dibatalkan'}{' '}
                        karena jadwal blackout.
                    </p>

                    <label
                        htmlFor="blackout-resolve-reason"
                        className="mt-4 block text-sm font-medium text-[#0F172A]"
                    >
                        Alasan (dapat diedit)
                    </label>
                    <textarea
                        id="blackout-resolve-reason"
                        rows="3"
                        maxLength={255}
                        value={reason}
                        onChange={(event) => setReason(event.target.value)}
                        className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                    />

                    <div className="mt-4 flex justify-end gap-2">
                        <button
                            type="button"
                            onClick={closeConfirm}
                            disabled={processing}
                            className="rounded-lg border border-[#E2E8F0] px-4 py-2 text-sm font-medium text-[#0F172A] hover:bg-slate-50 disabled:opacity-60"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={processing}
                            className="rounded-lg bg-[#B91C1C] px-4 py-2 text-sm font-semibold text-white hover:bg-red-800 disabled:opacity-60"
                        >
                            {processing
                                ? 'Memproses…'
                                : (target?.resolve_action_label ?? 'Kirim')}
                        </button>
                    </div>
                </form>
            </Modal>
        </div>
    );
}
